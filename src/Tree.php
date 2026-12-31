<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree;

use Initearth\ThinkResponse\Response as ThinkResponseService;
use InitEarth\ThinkTree\Config\TreeConfig;
use InitEarth\ThinkTree\Response\TreeResponse;
use InitEarth\ThinkTree\Support\Ids;
use InitEarth\ThinkTree\Support\Template;
use InitEarth\ThinkTree\Support\Url;
use think\Container;
use think\facade\Config;
use think\facade\Request;
use JsonException;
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

    /** @var array<int|string, array<string, mixed>> 节点键 => 节点数据 */
    private array $nodes = [];

    /** @var array<int|string, list<int|string>> 父级键 => 子级键列表 */
    private array $childrenIndex = [];

    /** @var array<int|string, int|string> 子级键 => 父级键 */
    private array $parentIndex = [];

    private const string DEFAULT_ITEM_TPL = '<option value=@id @selected @disabled>@spacer@name</option>';

    private const array MENU_DEFERRED = ['url' => true, 'caret' => true, 'class' => true];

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
     * 按指定模式输出树形结构：HTML、JSON 数据（数组）或 JSON 字符串。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     * @param array<string, mixed>            $options HTML 选项：itemtpl、itemprefix、toptpl；
     *                                                 JSON 选项：itemprefix、json_flags
     */
    public function render(
        OutputMode|string $mode = OutputMode::Html,
        int|string $myid = 0,
        mixed $selectedids = '',
        mixed $disabledids = '',
        array $options = []
    ): array|string {
        $mode = OutputMode::fromInput($mode);
        if ($mode === OutputMode::Html) {
            return $this->getTree(
                $myid,
                (string) ($options['itemtpl'] ?? self::DEFAULT_ITEM_TPL),
                $selectedids,
                $disabledids,
                (string) ($options['itemprefix'] ?? ''),
                (string) ($options['toptpl'] ?? '')
            );
        }

        $data = $this->getTreeArray($myid, $selectedids, $disabledids, (string) ($options['itemprefix'] ?? ''));
        if ($mode === OutputMode::Json) {
            return $data;
        }

        $flags   = (int) ($options['json_flags'] ?? JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $encoded = json_encode($data, $flags);
        if ($encoded === false) {
            throw new JsonException(json_last_error_msg(), json_last_error());
        }

        return $encoded;
    }

    /**
     * 初始化树型数据并重建索引，可同时替换或覆盖配置。
     *
     * @param array<int|string, array<string, mixed>> $arr
     * @param TreeConfig|array<string, mixed>         $config
     */
    public function init(array $arr = [], TreeConfig|array $config = []): static
    {
        if ($config !== []) {
            $this->config = $config instanceof TreeConfig ? $config : $this->config->with($config);
        }

        $this->rebuildIndex($arr);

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
            $parents[]           = $this->nodes[$parentKey];
            $key                 = $parentKey;
        }

        return array_reverse($parents);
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
     * 从当前请求 URL 中读取栏目 ID（字段名取自 fields.id 配置），非数值返回 null。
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
        string $itemtpl = self::DEFAULT_ITEM_TPL,
        mixed $selectedids = '',
        mixed $disabledids = '',
        string $itemprefix = '',
        string $toptpl = ''
    ): string {
        $selectedSet = $this->selection($selectedids);
        $disabledSet = Ids::normalize($disabledids);
        $onlyleaf    = $this->config->onlyleaf;
        $leafField   = $this->config->leafField;
        $pidField    = $this->config->pidname;

        return implode('', $this->traverse(
            $myid,
            $itemprefix,
            function (
                array $item,
                int|string $key,
                string $spacer,
                bool $isLastInRow,
                bool $hasChildren,
                array $children
            ) use ($selectedSet, $disabledSet, $onlyleaf, $leafField, $pidField, $itemtpl, $toptpl): string {
                $isLast = $this->isLeaf($item, $hasChildren, $leafField);
                $placeholders = $this->placeholders(
                    $item,
                    $selectedSet,
                    $disabledSet,
                    $spacer,
                    $onlyleaf && !$isLast
                );

                $isTopOrParent = ($item[$pidField] ?? 0) == 0 || $hasChildren;
                $tpl           = $isTopOrParent && $toptpl !== '' ? $toptpl : $itemtpl;

                return strtr($tpl, $placeholders) . implode('', $children);
            }
        ));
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
        $selectedSet = $this->selection($selectedids);
        $disabledSet = Ids::normalize($disabledids);
        $attrs       = $wrapattr !== '' ? ' ' . $wrapattr : '';

        return implode('', $this->traverse(
            $myid,
            '',
            function (
                array $item,
                int|string $key,
                string $spacer,
                bool $isLastInRow,
                bool $hasChildren,
                array $children
            ) use ($selectedSet, $disabledSet, $itemtpl, $wraptag, $attrs): string {
                $placeholders = $this->placeholders(
                    $item,
                    $selectedSet,
                    $disabledSet,
                    null,
                    false,
                    ['childlist' => true]
                );

                $childlist = $children === [] ? '' : "<{$wraptag}{$attrs}>" . implode('', $children) . "</{$wraptag}>";

                return strtr(strtr($itemtpl, $placeholders), ['@childlist' => $childlist]);
            }
        ));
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
        string $wrapattr = ''
    ): string {
        $selectedSet = $this->selection($selectedids);
        $disabledSet = Ids::normalize($disabledids);
        $attrs       = $wrapattr !== '' ? ' ' . $wrapattr : '';
        $deferred    = self::MENU_DEFERRED + ['childlist' => true];

        return implode('', $this->traverse(
            $myid,
            '',
            function (
                array $item,
                int|string $key,
                string $spacer,
                bool $isLastInRow,
                bool $hasChildren,
                array $children
            ) use ($selectedSet, $disabledSet, $itemtpl, $wraptag, $attrs, $deferred): string {
                $id       = $item[$this->config->idname];
                $selected = Ids::contains($id, $selectedSet) ? 'selected' : '';
                $disabled = Ids::contains($id, $disabledSet) ? 'disabled' : '';

                // 与子级相关的占位符延后替换，避免父级模板提前消耗 @url/@caret/@class
                $placeholders = $this->placeholders($item, $selectedSet, $disabledSet, null, false, $deferred);
                $itemhtml     = strtr($itemtpl, $placeholders);
                $childlist    = $children === [] ? '' : "<{$wraptag}{$attrs}>" . implode('', $children) . "</{$wraptag}>";

                $rawUrl   = trim((string) ($item['url'] ?? ''));
                $hasChild = $children !== [];
                $url      = Url::resolve($rawUrl, $hasChild || $rawUrl === '');
                $addtabs  = $url === 'javascript:;' ? '' : (str_contains($url, '?') ? '&' : '?') . 'ref=addtabs';
                $badge    = isset($item['badge']) ? (string) $item['badge'] : '';
                $caret    = $hasChild && $badge === '' ? '<i class="fa fa-angle-left"></i>' : '';
                $class    = ($selected !== '' ? ' active' : '')
                    . ($disabled !== '' ? ' disabled' : '')
                    . ($hasChild ? ' treeview' : '');

                return strtr($itemhtml, [
                    '@childlist' => $childlist,
                    '@url'       => $url,
                    '@addtabs'   => $addtabs,
                    '@caret'     => $caret,
                    '@badge'     => $badge,
                    '@class'     => $class,
                ]);
            }
        ));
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
        $selectedSet = $this->selection($selectedids);
        $disabledSet = Ids::normalize($disabledids);

        return implode('', $this->traverse(
            $myid,
            $itemprefix,
            function (
                array $item,
                int|string $key,
                string $spacer,
                bool $isLastInRow,
                bool $hasChildren,
                array $children
            ) use ($selectedSet, $disabledSet, $itemtpl1, $itemtpl2): string {
                $placeholders = $this->placeholders($item, $selectedSet, $disabledSet, $spacer);

                $tpl = $placeholders['@disabled'] === '' ? $itemtpl1 : $itemtpl2;

                return strtr($tpl, $placeholders) . implode('', $children);
            }
        ));
    }

    /**
     * 生成树形数组，每个节点附加 spacer 缩进前缀、childlist 子级数组及 selected/disabled 标记。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     * @return list<array<string, mixed>>
     */
    public function getTreeArray(
        int|string $myid,
        mixed $selectedids = '',
        mixed $disabledids = '',
        string $itemprefix = ''
    ): array {
        $selectedSet = $this->selection($selectedids);
        $disabledSet = Ids::normalize($disabledids);
        $onlyleaf    = $this->config->onlyleaf;
        $leafField   = $this->config->leafField;
        $idField     = $this->config->idname;

        return $this->traverse(
            $myid,
            $itemprefix,
            function (
                array $item,
                int|string $key,
                string $spacer,
                bool $isLastInRow,
                bool $hasChildren,
                array $children
            ) use ($selectedSet, $disabledSet, $onlyleaf, $leafField, $idField): array {
                $id     = $item[$idField];
                $isLast = $this->isLeaf($item, $hasChildren, $leafField);

                $item['selected']  = Ids::contains($id, $selectedSet);
                $item['disabled']  = Ids::contains($id, $disabledSet) || ($onlyleaf && !$isLast);
                $item['spacer']    = $spacer;
                $item['childlist'] = $children;

                return $item;
            }
        );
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
        try {
            $container = Container::getInstance();
            if ($container->bound(TreeConfig::class)) {
                $candidate = $container->make(TreeConfig::class);
                if ($candidate instanceof TreeConfig) {
                    return $candidate->with($overrides);
                }
            }
        } catch (Throwable) {
            // 未初始化容器时退回默认配置
        }

        try {
            $raw = Config::get(TreeConfig::KEY, []);
            if (is_array($raw)) {
                return TreeConfig::fromArray($raw)->with($overrides);
            }
        } catch (Throwable) {
            // 未初始化 ThinkPHP 应用时退回默认配置
        }

        return (new TreeConfig())->with($overrides);
    }

    /**
     * 根据当前二维数据构建 O(1) 查询索引。
     *
     * @param array<int|string, array<string, mixed>> $arr
     */
    private function rebuildIndex(array $arr): void
    {
        $this->nodes         = [];
        $this->childrenIndex = [];
        $this->parentIndex   = [];

        $idField  = $this->config->idname;
        $pidField = $this->config->pidname;

        foreach ($arr as $item) {
            if (!is_array($item) || !array_key_exists($idField, $item)) {
                continue;
            }

            $id = $item[$idField];
            if (!is_scalar($id) || (string) $id === '') {
                continue;
            }

            $key       = Ids::key($id);
            $pid       = $item[$pidField] ?? null;
            $parentKey = ($pid === null || $pid === '') ? '0' : (is_scalar($pid) ? Ids::key($pid) : '0');

            $this->nodes[$key]      = $item;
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
     * 构建节点模板占位符，统一注入 selected / disabled / spacer。
     *
     * @param array<int|string, true> $selectedSet
     * @param array<int|string, true> $disabledSet
     * @param array<string, true>     $skip
     * @return array<string, string>
     */
    private function placeholders(
        array $item,
        array $selectedSet,
        array $disabledSet,
        ?string $spacer = null,
        bool $forceDisabled = false,
        array $skip = []
    ): array {
        $id    = $item[$this->config->idname];
        $extra = [
            'selected' => Ids::contains($id, $selectedSet) ? 'selected' : '',
            'disabled' => ($forceDisabled || Ids::contains($id, $disabledSet)) ? 'disabled' : '',
        ];
        if ($spacer !== null) {
            $extra['spacer'] = $spacer;
        }

        return Template::placeholders($item, $this->config->title, $extra, $skip);
    }

    /**
     * 判断节点是否为最终栏目：配置 fields.is_last 后优先读取该字段，否则按是否含子级判断。
     */
    private function isLeaf(array $item, bool $hasChildren, string $leafField): bool
    {
        if ($leafField !== '' && array_key_exists($leafField, $item)) {
            return !empty($item[$leafField]);
        }

        return !$hasChildren;
    }

    /**
     * 深度优先遍历入口，仅解析一次起始键并读取配置快照。
     *
     * @template T
     * @param callable(array<string, mixed>, int|string, string, bool, bool, list<T>): T $visitor
     * @return list<T>
     */
    private function traverse(int|string $myid, string $itemprefix, callable $visitor): array
    {
        $visited = [];

        return $this->walk(
            Ids::key($myid),
            $itemprefix,
            $this->config->icon,
            $this->config->nbsp,
            $visitor,
            $visited
        );
    }

    /**
     * 深度优先遍历，按输入顺序返回每个节点经 $visitor 处理后的结果。
     *
     * @template T
     * @param list<string>                                                                $icon
     * @param callable(array<string, mixed>, int|string, string, bool, bool, list<T>): T   $visitor
     *        ($item, $key, $spacer, $isLastInRow, $hasChildren, $children)
     * @return list<T>
     */
    private function walk(
        int|string $parentKey,
        string $itemprefix,
        array $icon,
        string $nbsp,
        callable $visitor,
        array &$visited
    ): array {
        $keys = $this->childrenIndex[$parentKey] ?? [];
        if ($keys === []) {
            return [];
        }

        if ($visited !== []) {
            $keys = array_values(array_filter($keys, static fn (int|string $key): bool => !isset($visited[$key])));
            if ($keys === []) {
                return [];
            }
        }

        $lastIdx = count($keys) - 1;
        $result  = [];

        foreach ($keys as $index => $key) {
            $item        = $this->nodes[$key];
            $hasChildren = ($this->childrenIndex[$key] ?? []) !== [];
            $isLastInRow = $index === $lastIdx;
            $spacer      = $itemprefix !== '' ? $itemprefix . ($isLastInRow ? $icon[2] : $icon[1]) : '';
            $childPrefix = $hasChildren
                ? $itemprefix . ($isLastInRow ? ($itemprefix !== '' ? $nbsp : '') : ($itemprefix !== '' ? $icon[0] : '')) . $nbsp
                : '';

            $visited[$key] = true;
            $children      = $hasChildren ? $this->walk($key, $childPrefix, $icon, $nbsp, $visitor, $visited) : [];
            unset($visited[$key]);

            $result[] = $visitor($item, $key, $spacer, $isLastInRow, $hasChildren, $children);
        }

        return $result;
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

            $item[$field]     = (string) ($item['spacer'] ?? '') . ' ' . (string) ($item[$field] ?? '');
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
