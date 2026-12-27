<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree\Layui;

use BackedEnum;
use Closure;
use Initearth\ThinkResponse\http\JsonResponse;
use InitEarth\ThinkTree\Support\Ids;
use InitEarth\ThinkTree\Support\Template;
use InitEarth\ThinkTree\Support\Url;
use InitEarth\ThinkTree\Tree;

/**
 * layui 组件渲染基类。
 *
 * 封装 ID 集合、链接、徽章、模板占位符与节点数据构建等公共逻辑。
 */
abstract class Component
{
    public function __construct(protected readonly Tree $tree)
    {
    }

    /**
     * 按输出模式分发：layui JSON 数据、layui HTML 结构或 think-response 统一响应。
     *
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    protected function emit(
        OutputMode|string $mode,
        Closure $json,
        Closure $html,
        string $message = '',
        BackedEnum|int $code = 200,
        array $headers = [],
        array $options = []
    ): array|string|JsonResponse {
        $resolved = $mode instanceof OutputMode ? $mode : OutputMode::from($mode);

        return match ($resolved) {
            OutputMode::Json     => $json(),
            OutputMode::Html     => $html(),
            OutputMode::Response => $this->tree->toResponse()->success($json(), $message, $code, $headers, $options),
        };
    }

    /**
     * 构建安全的 HTML 属性字符串。
     *
     * @param array<string, string|int|float|bool|null> $attributes
     */
    protected function attrs(array $attributes): string
    {
        $html = '';
        foreach ($attributes as $name => $value) {
            if ($value === null || $value === false || $value === '') {
                continue;
            }
            if ($value === true) {
                $html .= ' ' . $name;
                continue;
            }
            $escaped = htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $html   .= ' ' . $name . '="' . $escaped . '"';
        }

        return $html;
    }

    /**
     * 生成组件容器 ID，优先使用模块配置项 id。
     */
    protected function elementId(string $module, int|string $myid): string
    {
        $custom = $this->tree->getLayuiConfig($module, 'id');
        if (is_string($custom) && $custom !== '') {
            return $custom;
        }

        return $module . '-' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) $myid);
    }

    /**
     * 生成 layui 组件渲染脚本，数据经 JSON_HEX 转义以安全嵌入 <script>。
     *
     * @param array<string, mixed> $options
     */
    protected function renderScript(string $module, string $elem, array $options = []): string
    {
        $config = ['elem' => '#' . ltrim($elem, '#')] + $options;
        $json   = json_encode(
            [$module => $config],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );

        return '<script>layui.use(' . json_encode($module) . ', function(){ layui.'
            . $module . '.render(' . ($json === false ? '{}' : $json) . '); });</script>';
    }

    /**
     * 将数组或逗号分隔字符串统一为 O(1) 查询的 ID 集合。
     *
     * @return array<int|string, true>
     */
    protected function normalizeIds(mixed $ids): array
    {
        return Ids::normalize($ids);
    }

    /**
     * 获取选中 ID 集合，并自动合并当前 URL 中的栏目 ID。
     *
     * @return array<int|string, true>
     */
    protected function selectedIds(mixed $ids): array
    {
        $set     = $this->normalizeIds($ids);
        $current = $this->tree->getCurrentId();
        if ($current !== null) {
            $set[Ids::key($current)] = true;
        }

        return $set;
    }

    /**
     * 判断指定节点是否包含被选中的子孙节点。
     *
     * @param array<int|string, true> $selectedSet
     */
    protected function hasSelectedDescendant(int|string $id, array $selectedSet): bool
    {
        if ($selectedSet === []) {
            return false;
        }

        foreach ($this->tree->getChildrenIds($id, true) as $descendantId) {
            if (Ids::contains($descendantId, $selectedSet)) {
                return true;
            }
        }

        return false;
    }

    /**
     * 解析菜单链接地址。
     */
    protected function resolveUrl(array $item, bool $hasChild, bool $disabled): string
    {
        $url = isset($item['url']) ? trim((string) $item['url']) : '';

        return Url::resolve($url, $hasChild || $disabled);
    }

    /**
     * 生成已转义的 layui 徽章 HTML。
     */
    protected function badge(array $item): string
    {
        $badge = $item['badge'] ?? null;
        if ($badge === null || $badge === '') {
            return '';
        }

        if ($badge === 'dot') {
            return '<span class="layui-badge-dot"></span>';
        }

        $text = htmlspecialchars((string) $badge, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<span class="layui-badge">' . $text . '</span>';
    }

    /**
     * 将节点字段名转换为模板占位符。
     *
     * @param array<string, mixed> $item
     * @return array<string, string>
     */
    protected function placeholders(array $item): array
    {
        return Template::placeholders($item, $this->tree->getConfig()->title);
    }

    /**
     * 将关联数组编码为可安全嵌入 HTML 双引号属性的 JSON（DOM 中即标准 JSON）。
     *
     * @param array<string, mixed> $options
     */
    protected function encodeOptions(array $options): string
    {
        $json = json_encode(
            $options,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS
        );

        return htmlspecialchars($json === false ? '{}' : $json, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * 递归构建 layui 组件所需的节点数据。
     *
     * @param array<int|string, true> $selectedSet
     * @param array<int|string, true> $disabledSet
     * @return list<array<string, mixed>>
     */
    protected function buildNodes(
        int|string $myid,
        array $selectedSet,
        array $disabledSet,
        string $childrenKey = 'children',
        bool $withType = false,
        bool $withBadge = false,
        array $visited = []
    ): array {
        $nodes = [];
        $title = $this->tree->getConfig()->title;

        foreach ($this->tree->getChild($myid) as $id => $item) {
            $key = Ids::key($id);
            if (isset($visited[$key])) {
                continue;
            }
            $subChildren = $this->tree->getChild($id);
            $hasChild    = $subChildren !== [];
            $isSelected  = Ids::contains($id, $selectedSet) || !empty($item['checked']);
            $isDisabled  = Ids::contains($id, $disabledSet) || !empty($item['disabled']);
            $isOpen      = $hasChild && $this->hasSelectedDescendant($id, $selectedSet);

            $node          = $item;
            $node['title'] = isset($item[$title])
                ? (string) $item[$title]
                : (string) ($item['title'] ?? '');
            $node['id']      = $id;
            $node['spread']  = !empty($item['spread']) || $isOpen;
            $node['checked'] = $isSelected;
            $node['disabled'] = $isDisabled;

            if ($hasChild) {
                $node[$childrenKey] = $this->buildNodes(
                    $id,
                    $selectedSet,
                    $disabledSet,
                    $childrenKey,
                    $withType,
                    $withBadge,
                    $visited + [$key => true]
                );

                if ($withType) {
                    $node['type'] = isset($item['menu_type']) && $item['menu_type'] === 'parent' ? 'parent' : 'group';
                }
            }

            $link = $item['href'] ?? ($item['url'] ?? null);
            if ($link !== null && (string) $link !== '') {
                $node['href'] = Url::resolve((string) $link, $isDisabled);
            }

            if ($withBadge && empty($node['templet'])) {
                $badge = $this->badge($item);
                if ($badge !== '') {
                    $escapedTitle = htmlspecialchars($node['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    $node['templet'] = '<span>' . $escapedTitle . $badge . '</span>';
                }
            }

            $nodes[] = $node;
        }

        return $nodes;
    }
}
