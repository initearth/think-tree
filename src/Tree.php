<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree;

use Initearth\ThinkResponse\http\JsonResponse;
use Initearth\ThinkResponse\Response as ThinkResponseService;
use InitEarth\ThinkTree\Config\TreeConfig;
use InitEarth\ThinkTree\Layui\LayuiDropdown;
use InitEarth\ThinkTree\Layui\LayuiMenu;
use InitEarth\ThinkTree\Layui\LayuiNav;
use InitEarth\ThinkTree\Layui\LayuiSelect;
use InitEarth\ThinkTree\Layui\OutputMode;
use InitEarth\ThinkTree\Layui\LayuiTree;
use InitEarth\ThinkTree\Layui\LayuiTreeTable;
use InitEarth\ThinkTree\Response\TreeResponse;
use InitEarth\ThinkTree\Support\Ids;
use InitEarth\ThinkTree\Support\Template;
use InitEarth\ThinkTree\Support\Url;
use think\Container;
use think\facade\Config;
use think\facade\Request;
use LogicException;
use Throwable;

/**
 * 通用树型结构生成类。
 *
 * 初始化时一次性构建按父级分组的索引，所有查询与渲染均基于 O(1) 子节点定位。
 */
class Tree
{
    protected static ?Tree $instance = null;

    private TreeConfig $config;

    /** @var array<int|string, array<string, mixed>> 原始二维数据 */
    private array $arr = [];

    /** @var array<int|string, array<string, mixed>> 节点键 => 节点数据 */
    private array $nodes = [];

    /** @var array<int|string, list<int|string>> 父级键 => 子级键列表 */
    private array $childrenIndex = [];

    /** @var array<int|string, int|string> 子级键 => 父级键 */
    private array $parentIndex = [];

    /**
     * @param TreeConfig|array<string, mixed> $config
     */
    public function __construct(TreeConfig|array $config = [])
    {
        $this->config = $config instanceof TreeConfig ? $config : $this->resolveConfig($config);
    }

    /**
     * 获取单例实例，仅在首次调用时应用传入的配置。
     *
     * @param TreeConfig|array<string, mixed> $config
     */
    public static function instance(TreeConfig|array $config = []): static
    {
        if (!self::$instance instanceof static) {
            self::$instance = new static($config);
        }

        return self::$instance;
    }

    /**
     * 获取当前生效的不可变配置对象。
     */
    public function getConfig(): TreeConfig
    {
        return $this->config;
    }

    /**
     * 获取复用当前树数据与配置的统一响应封装。
     *
     * 需要宿主应用已安装并注册 initearth/think-response 服务。
     *
     * @throws LogicException 容器中未注册 think-response 服务时抛出
     */
    public function toResponse(): TreeResponse
    {
        try {
            $service = Container::getInstance()->make(ThinkResponseService::class);
        } catch (Throwable) {
            $service = null;
        }

        if (!$service instanceof ThinkResponseService) {
            throw new LogicException('Initearth\ThinkResponse\Response 未注册，请确认已安装并启用 initearth/think-response 服务。');
        }

        return new TreeResponse($this, $service);
    }

    /**
     * 获取 layui 模块配置。
     */
    public function getLayuiConfig(string $module, ?string $key = null, mixed $default = null): mixed
    {
        return $this->config->getLayuiConfig($module, $key, $default);
    }

    /**
     * 初始化树型数据并重建索引，可同时覆盖字段配置。
     *
     * @param array<int|string, array<string, mixed>> $arr
     * @param list<string>|null                       $icon
     */
    public function init(
        array $arr = [],
        ?string $idname = null,
        ?string $pidname = null,
        ?string $title = null,
        ?string $leaf_field = null,
        ?bool $onlyleaf = null,
        ?string $nbsp = null,
        ?array $icon = null
    ): static {
        $overrides = array_filter([
            'idname'     => $idname,
            'pidname'    => $pidname,
            'title'      => $title,
            'leaf_field' => $leaf_field,
            'onlyleaf'   => $onlyleaf,
            'nbsp'       => $nbsp,
            'icon'       => $icon,
        ], static fn (mixed $value): bool => $value !== null);

        if ($overrides !== []) {
            $this->config = $this->config->with($overrides);
        }

        $this->arr = $arr;
        $this->rebuildIndex();

        return $this;
    }

    /**
     * 获取指定节点的直属子级，返回数组的键为子级主键值。
     *
     * @return array<int|string, array<string, mixed>>
     */
    public function getChild(int|string $myid): array
    {
        $children = [];
        $idField  = $this->config->idname;

        foreach ($this->childrenIndex[Ids::key($myid)] ?? [] as $key) {
            $item = $this->nodes[$key] ?? null;
            if ($item !== null) {
                $children[$item[$idField]] = $item;
            }
        }

        return $children;
    }

    /**
     * 获取指定节点的所有子孙节点（按深度优先、输入顺序）。
     *
     * @return list<array<string, mixed>>
     */
    public function getChildren(int|string $myid, bool $withself = false): array
    {
        $rootKey = Ids::key($myid);
        $result  = [];
        $visited = [];

        if ($withself && isset($this->nodes[$rootKey])) {
            $visited[$rootKey] = true;
            $result[]          = $this->nodes[$rootKey];
        }

        $stack = array_reverse($this->childrenIndex[$rootKey] ?? []);
        while ($stack !== []) {
            $key = array_pop($stack);
            if (isset($visited[$key]) || !isset($this->nodes[$key])) {
                continue;
            }

            $visited[$key] = true;
            $result[]      = $this->nodes[$key];

            $subChildren = $this->childrenIndex[$key] ?? [];
            for ($i = count($subChildren) - 1; $i >= 0; $i--) {
                $stack[] = $subChildren[$i];
            }
        }

        return $result;
    }

    /**
     * 获取指定节点的所有子孙节点 ID。
     *
     * @return list<int|string>
     */
    public function getChildrenIds(int|string $myid, bool $withself = false): array
    {
        $idField = $this->config->idname;
        $ids     = [];
        foreach ($this->getChildren($myid, $withself) as $item) {
            $ids[] = $item[$idField];
        }

        return $ids;
    }

    /**
     * 获取指定节点的直属父级，顶级节点返回空数组。
     *
     * @return array<int|string, array<string, mixed>>
     */
    public function getParent(int|string $myid): array
    {
        $parentKey = $this->parentIndex[Ids::key($myid)] ?? null;
        if ($parentKey === null || $parentKey === '0' || !isset($this->nodes[$parentKey])) {
            return [];
        }

        $item = $this->nodes[$parentKey];

        return [$item[$this->config->idname] => $item];
    }

    /**
     * 获取指定节点的所有父级，按从根节点到直属父级的顺序返回。
     *
     * @return list<array<string, mixed>>
     */
    public function getParents(int|string $myid, bool $withself = false): array
    {
        $key     = Ids::key($myid);
        $parents = [];
        $visited = [$key => true];

        if ($withself && isset($this->nodes[$key])) {
            $parents[] = $this->nodes[$key];
        }

        while (isset($this->parentIndex[$key])) {
            $parentKey = $this->parentIndex[$key];
            if ($parentKey === '0' || isset($visited[$parentKey]) || !isset($this->nodes[$parentKey])) {
                break;
            }

            $visited[$parentKey] = true;
            array_unshift($parents, $this->nodes[$parentKey]);
            $key = $parentKey;
        }

        return $parents;
    }

    /**
     * 获取指定节点的所有父级 ID。
     *
     * @return list<int|string>
     */
    public function getParentsIds(int|string $myid, bool $withself = false): array
    {
        $idField = $this->config->idname;
        $ids     = [];
        foreach ($this->getParents($myid, $withself) as $item) {
            $ids[] = $item[$idField];
        }

        return $ids;
    }

    /**
     * 从当前请求 URL 中读取栏目 ID（字段名取自 idname 配置），非数值返回 null。
     */
    public function getCurrentId(): ?int
    {
        try {
            $id = Request::param($this->config->idname);
        } catch (Throwable) {
            return null;
        }

        return is_numeric($id) ? (int) $id : null;
    }

    /**
     * 生成树形下拉框 HTML。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     */
    public function getTree(
        int|string $myid,
        string $itemtpl = '<option value=@id @selected @disabled>@spacer@name</option>',
        mixed $selectedids = '',
        mixed $disabledids = '',
        string $itemprefix = '',
        string $toptpl = ''
    ): string {
        return $this->renderTree(
            $myid,
            $itemtpl,
            $this->selection($selectedids),
            Ids::normalize($disabledids),
            $itemprefix,
            $toptpl
        );
    }

    /**
     * 生成树形 UL 列表 HTML，模板中通过 @childlist 输出子级。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     */
    public function getTreeUl(
        int|string $myid,
        string $itemtpl,
        mixed $selectedids = '',
        mixed $disabledids = '',
        string $wraptag = 'ul',
        string $wrapattr = ''
    ): string {
        return $this->renderTreeUl(
            $myid,
            $itemtpl,
            $this->selection($selectedids),
            Ids::normalize($disabledids),
            $wraptag,
            $wrapattr
        );
    }

    /**
     * 生成 layui 导航菜单输出（JSON 数据 / 完整 HTML / think-response 统一响应）。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     * @return array<int|string, mixed>|string|JsonResponse
     */
    public function getLayuiNav(
        int|string $myid,
        mixed $selectedids = '',
        mixed $disabledids = '',
        string $itemtpl = '',
        int $deeplevel = 0,
        OutputMode|string $mode = OutputMode::Html
    ): array|string|JsonResponse {
        return (new LayuiNav($this))->render($myid, $selectedids, $disabledids, $itemtpl, $deeplevel, $mode);
    }

    /**
     * 生成 layui 基础菜单输出（JSON 数据 / 完整 HTML / think-response 统一响应）。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     * @return array<int|string, mixed>|string|JsonResponse
     */
    public function getLayuiMenu(
        int|string $myid,
        mixed $selectedids = '',
        mixed $disabledids = '',
        string $itemtpl = '',
        int $deeplevel = 0,
        OutputMode|string $mode = OutputMode::Html
    ): array|string|JsonResponse {
        return (new LayuiMenu($this))->render($myid, $selectedids, $disabledids, $itemtpl, $deeplevel, $mode);
    }

    /**
     * 生成 layui 树组件输出（JSON 数据 / 完整 HTML / think-response 统一响应）。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     * @return array<int|string, mixed>|string|JsonResponse
     */
    public function getLayuiTree(
        int|string $myid,
        mixed $selectedids = '',
        mixed $disabledids = '',
        OutputMode|string $mode = OutputMode::Json
    ): array|string|JsonResponse {
        return (new LayuiTree($this))->render($myid, $selectedids, $disabledids, $mode);
    }

    /**
     * 生成带场景选中规则的树形下拉输出（JSON 选项 / 完整 select HTML / think-response 统一响应）。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     * @return array<int|string, mixed>|string|JsonResponse
     */
    public function getLayuiSelect(
        int|string $myid,
        mixed $selectedids = '',
        mixed $disabledids = '',
        ?string $scene = null,
        OutputMode|string $mode = OutputMode::Html
    ): array|string|JsonResponse {
        return (new LayuiSelect($this))->render($myid, $selectedids, $disabledids, $scene, $mode);
    }

    /**
     * 生成 layui 树表组件输出（JSON 数据 / 完整 HTML / think-response 统一响应）。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     * @return array<int|string, mixed>|string|JsonResponse
     */
    public function getLayuiTreeTable(
        int|string $myid,
        mixed $selectedids = '',
        mixed $disabledids = '',
        OutputMode|string $mode = OutputMode::Json
    ): array|string|JsonResponse {
        return (new LayuiTreeTable($this))->render($myid, $selectedids, $disabledids, $mode);
    }

    /**
     * 生成 layui 下拉菜单输出（JSON 数据 / 触发按钮+脚本 HTML / think-response 统一响应）。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     * @return array<int|string, mixed>|string|JsonResponse
     */
    public function getLayuiDropdown(
        int|string $myid,
        mixed $selectedids = '',
        mixed $disabledids = '',
        OutputMode|string $mode = OutputMode::Json
    ): array|string|JsonResponse {
        return (new LayuiDropdown($this))->render($myid, $selectedids, $disabledids, $mode);
    }

    /**
     * 生成后台菜单 HTML。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     */
    public function getTreeMenu(
        int|string $myid,
        string $itemtpl,
        mixed $selectedids = '',
        mixed $disabledids = '',
        string $wraptag = 'ul',
        string $wrapattr = '',
        int $deeplevel = 0
    ): string {
        return $this->renderTreeMenu(
            $myid,
            $itemtpl,
            $this->selection($selectedids),
            Ids::normalize($disabledids),
            $wraptag,
            $wrapattr,
            $deeplevel
        );
    }

    /**
     * 按禁用状态使用不同模板生成 HTML。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     */
    public function getTreeSpecial(
        int|string $myid,
        string $itemtpl1,
        string $itemtpl2,
        mixed $selectedids = '',
        mixed $disabledids = '',
        string $itemprefix = ''
    ): string {
        return $this->renderTreeSpecial(
            $myid,
            $itemtpl1,
            $itemtpl2,
            $this->selection($selectedids),
            Ids::normalize($disabledids),
            $itemprefix
        );
    }

    /**
     * 生成树形数组，每个节点附加 spacer 缩进前缀和 childlist 子级数组。
     *
     * @return list<array<string, mixed>>
     */
    public function getTreeArray(int|string $myid, string $itemprefix = ''): array
    {
        return $this->buildTreeArray($myid, $itemprefix);
    }

    /**
     * 将 getTreeArray() 的嵌套结果展开为二维数组。
     *
     * @param list<array<string, mixed>> $data
     * @return list<array<string, mixed>>
     */
    public function getTreeList(array $data = [], ?string $field = null): array
    {
        $list  = [];
        $field ??= $this->config->title;
        $this->flattenTreeList($data, $field, $list);

        return $list;
    }

    /**
     * 从容器或配置中解析基础配置，并叠加构造参数覆盖。
     *
     * @param array<string, mixed> $overrides
     */
    private function resolveConfig(array $overrides): TreeConfig
    {
        $base = null;
        try {
            $container = Container::getInstance();
            if ($container->bound(TreeConfig::class)) {
                $candidate = $container->make(TreeConfig::class);
                if ($candidate instanceof TreeConfig) {
                    $base = $candidate;
                }
            }
        } catch (Throwable) {
            // 未初始化容器时退回默认配置
        }

        if ($base === null) {
            try {
                $raw = Config::get(TreeConfig::KEY, []);
                if (is_array($raw)) {
                    $base = TreeConfig::fromArray($raw);
                }
            } catch (Throwable) {
                // 未初始化 ThinkPHP 应用时退回默认配置
            }
        }

        return ($base ?? new TreeConfig())->with($overrides);
    }

    /**
     * 根据当前二维数据构建 O(1) 查询索引。
     */
    private function rebuildIndex(): void
    {
        $this->nodes         = [];
        $this->childrenIndex = [];
        $this->parentIndex   = [];

        $idField  = $this->config->idname;
        $pidField = $this->config->pidname;

        foreach ($this->arr as $item) {
            if (!is_array($item) || !array_key_exists($idField, $item)) {
                continue;
            }

            $id = $item[$idField];
            if (!is_scalar($id) || (string) $id === '') {
                continue;
            }

            $key = Ids::key($id);
            $pid = $item[$pidField] ?? null;
            $parentKey = ($pid === null || $pid === '') ? '0' : (is_scalar($pid) ? Ids::key($pid) : '0');

            $this->nodes[$key]     = $item;
            $this->parentIndex[$key] = $parentKey;

            if ($parentKey !== $key) {
                $this->childrenIndex[$parentKey][] = $key;
            }
        }
    }

    /**
     * 将用户传入的选中 ID 与当前请求 ID 合并为集合。
     *
     * @return array<int|string, true>
     */
    private function selection(mixed $ids): array
    {
        $set     = Ids::normalize($ids);
        $current = $this->getCurrentId();
        if ($current !== null) {
            $set[Ids::key($current)] = true;
        }

        return $set;
    }

    /**
     * @param array<int|string, true> $selectedSet
     * @param array<int|string, true> $disabledSet
     */
    private function renderTree(
        int|string $myid,
        string $itemtpl,
        array $selectedSet,
        array $disabledSet,
        string $itemprefix,
        string $toptpl,
        array $visited = []
    ): string {
        $html   = '';
        $number = 1;
        $keys   = $this->childrenIndex[Ids::key($myid)] ?? [];
        $total  = count($keys);
        $idField = $this->config->idname;
        $pidField = $this->config->pidname;
        $icon   = $this->config->icon;
        $nbsp   = $this->config->nbsp;

        foreach ($keys as $key) {
            if (isset($visited[$key])) {
                continue;
            }
            $item = $this->nodes[$key];
            $id   = $item[$idField];
            $subChildren = $this->childrenIndex[$key] ?? [];
            $hasChildren = $subChildren !== [];

            $isLast = !$hasChildren;
            $leafField = $this->config->leafField;
            if ($leafField !== '' && array_key_exists($leafField, $item)) {
                $isLast = !empty($item[$leafField]);
            }

            $isLastInRow = $number === $total;
            $j = $isLastInRow ? $icon[2] : $icon[1];
            $k = $isLastInRow ? ($itemprefix !== '' ? $nbsp : '') : ($itemprefix !== '' ? $icon[0] : '');
            $spacer = $itemprefix !== '' ? $itemprefix . $j : '';

            $selected = Ids::contains($id, $selectedSet) ? 'selected' : '';
            $disabled = Ids::contains($id, $disabledSet) || ($this->config->onlyleaf && !$isLast) ? 'disabled' : '';

            $placeholders = Template::placeholders(
                array_merge($item, ['selected' => $selected, 'disabled' => $disabled, 'spacer' => $spacer]),
                $this->config->title
            );

            $isTopOrParent = ($item[$pidField] ?? 0) == 0 || $hasChildren;
            $html .= strtr($isTopOrParent && $toptpl !== '' ? $toptpl : $itemtpl, $placeholders);
            $html .= $this->renderTree(
                $id,
                $itemtpl,
                $selectedSet,
                $disabledSet,
                $itemprefix . $k . $nbsp,
                $toptpl,
                $visited + [$key => true]
            );
            $number++;
        }

        return $html;
    }

    /**
     * @param array<int|string, true> $selectedSet
     * @param array<int|string, true> $disabledSet
     */
    private function renderTreeUl(
        int|string $myid,
        string $itemtpl,
        array $selectedSet,
        array $disabledSet,
        string $wraptag,
        string $wrapattr,
        array $visited = []
    ): string {
        $html    = '';
        $idField = $this->config->idname;

        foreach ($this->childrenIndex[Ids::key($myid)] ?? [] as $key) {
            if (isset($visited[$key])) {
                continue;
            }
            $item = $this->nodes[$key];
            unset($item['child']);

            $id = $item[$idField];
            $selected = Ids::contains($id, $selectedSet) ? 'selected' : '';
            $disabled = Ids::contains($id, $disabledSet) ? 'disabled' : '';

            $placeholders = Template::placeholders(
                array_merge($item, ['selected' => $selected, 'disabled' => $disabled]),
                $this->config->title
            );
            $placeholders = array_diff_key($placeholders, ['@childlist' => true]);

            $childHtml = $this->renderTreeUl(
                $id,
                $itemtpl,
                $selectedSet,
                $disabledSet,
                $wraptag,
                $wrapattr,
                $visited + [$key => true]
            );
            $childlist = '';
            if ($childHtml !== '') {
                $attrs     = $wrapattr !== '' ? ' ' . $wrapattr : '';
                $childlist = "<{$wraptag}{$attrs}>{$childHtml}</{$wraptag}>";
            }

            $html .= strtr(strtr($itemtpl, $placeholders), ['@childlist' => $childlist]);
        }

        return $html;
    }

    /**
     * @param array<int|string, true> $selectedSet
     * @param array<int|string, true> $disabledSet
     */
    private function renderTreeMenu(
        int|string $myid,
        string $itemtpl,
        array $selectedSet,
        array $disabledSet,
        string $wraptag,
        string $wrapattr,
        int $deeplevel,
        array $visited = []
    ): string {
        $html    = '';
        $idField = $this->config->idname;
        $deferred = ['@url', '@caret', '@class'];

        foreach ($this->childrenIndex[Ids::key($myid)] ?? [] as $key) {
            if (isset($visited[$key])) {
                continue;
            }
            $item = $this->nodes[$key];
            unset($item['child']);

            $id       = $item[$idField];
            $selected = Ids::contains($id, $selectedSet) ? 'selected' : '';
            $disabled = Ids::contains($id, $disabledSet) ? 'disabled' : '';

            $placeholders = Template::placeholders(
                array_merge($item, ['selected' => $selected, 'disabled' => $disabled]),
                $this->config->title
            );

            // 与子级相关的占位符延后替换，避免父级模板提前消耗 @url/@caret/@class
            $itemPlaceholders = array_diff_key($placeholders, array_flip($deferred));
            $itemhtml         = strtr($itemtpl, $itemPlaceholders);

            $childHtml = $this->renderTreeMenu(
                $id,
                $itemtpl,
                $selectedSet,
                $disabledSet,
                $wraptag,
                $wrapattr,
                $deeplevel + 1,
                $visited + [$key => true]
            );
            $childlist = '';
            if ($childHtml !== '') {
                $attrs     = $wrapattr !== '' ? ' ' . $wrapattr : '';
                $childlist = "<{$wraptag}{$attrs}>{$childHtml}</{$wraptag}>";
            }

            $rawUrl   = trim((string) ($item['url'] ?? ''));
            $hasChild = $childHtml !== '';
            $url      = Url::resolve($rawUrl, $hasChild || $rawUrl === '');
            $addtabs  = $url === 'javascript:;' ? '' : (str_contains($url, '?') ? '&' : '?') . 'ref=addtabs';
            $badge    = (string) ($placeholders['@badge'] ?? '');
            $caret    = $hasChild && $badge === '' ? '<i class="fa fa-angle-left"></i>' : '';
            $class    = ($selected !== '' ? ' active' : '')
                . ($disabled !== '' ? ' disabled' : '')
                . ($hasChild ? ' treeview' : '');

            $html .= strtr($itemhtml, [
                '@childlist' => $childlist,
                '@url'       => $url,
                '@addtabs'   => $addtabs,
                '@caret'     => $caret,
                '@badge'     => $badge,
                '@class'     => $class,
            ]);
        }

        return $html;
    }

    /**
     * @param array<int|string, true> $selectedSet
     * @param array<int|string, true> $disabledSet
     */
    private function renderTreeSpecial(
        int|string $myid,
        string $itemtpl1,
        string $itemtpl2,
        array $selectedSet,
        array $disabledSet,
        string $itemprefix,
        array $visited = []
    ): string {
        $html    = '';
        $number  = 1;
        $keys    = $this->childrenIndex[Ids::key($myid)] ?? [];
        $total   = count($keys);
        $idField = $this->config->idname;
        $icon    = $this->config->icon;
        $nbsp    = $this->config->nbsp;

        foreach ($keys as $key) {
            if (isset($visited[$key])) {
                continue;
            }
            $item = $this->nodes[$key];
            $id   = $item[$idField];

            $isLastInRow = $number === $total;
            $j = $isLastInRow ? $icon[2] : $icon[1];
            $k = $isLastInRow ? ($itemprefix !== '' ? $nbsp : '') : ($itemprefix !== '' ? $icon[0] : '');
            $spacer = $itemprefix !== '' ? $itemprefix . $j : '';

            $selected = Ids::contains($id, $selectedSet) ? 'selected' : '';
            $disabled = Ids::contains($id, $disabledSet) ? 'disabled' : '';

            $placeholders = Template::placeholders(
                array_merge($item, ['selected' => $selected, 'disabled' => $disabled, 'spacer' => $spacer]),
                $this->config->title
            );
            $tpl  = $disabled === '' ? $itemtpl1 : $itemtpl2;
            $html .= strtr($tpl, $placeholders);
            $html .= $this->renderTreeSpecial(
                $id,
                $itemtpl1,
                $itemtpl2,
                $selectedSet,
                $disabledSet,
                $itemprefix . $k . $nbsp,
                $visited + [$key => true]
            );
            $number++;
        }

        return $html;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildTreeArray(int|string $myid, string $itemprefix, array $visited = []): array
    {
        $data    = [];
        $number  = 1;
        $keys    = $this->childrenIndex[Ids::key($myid)] ?? [];
        $total   = count($keys);
        $idField = $this->config->idname;
        $icon    = $this->config->icon;
        $nbsp    = $this->config->nbsp;

        foreach ($keys as $key) {
            if (isset($visited[$key])) {
                continue;
            }
            $item = $this->nodes[$key];
            $id   = $item[$idField];

            $isLastInRow = $number === $total;
            $j = $isLastInRow ? $icon[2] : $icon[1];
            $k = $isLastInRow ? ($itemprefix !== '' ? $nbsp : '') : ($itemprefix !== '' ? $icon[0] : '');

            $item['spacer']   = $itemprefix !== '' ? $itemprefix . $j : '';
            $item['childlist'] = $this->buildTreeArray(
                $id,
                $itemprefix . $k . $nbsp,
                $visited + [$key => true]
            );
            $data[]           = $item;
            $number++;
        }

        return $data;
    }

    /**
     * @param list<array<string, mixed>> $data
     * @param list<array<string, mixed>> $list
     */
    private function flattenTreeList(array $data, string $field, array &$list): void
    {
        foreach ($data as $item) {
            if (!is_array($item)) {
                continue;
            }

            $childlist = is_array($item['childlist'] ?? null) ? $item['childlist'] : [];
            unset($item['childlist']);

            $spacer       = (string) ($item['spacer'] ?? '');
            $item[$field] = $spacer . ' ' . (string) ($item[$field] ?? '');
            $item['haschild'] = $childlist !== [] ? 1 : 0;

            if (isset($item[$this->config->idname])) {
                $list[] = $item;
            }

            if ($childlist !== []) {
                $this->flattenTreeList($childlist, $field, $list);
            }
        }
    }
}
