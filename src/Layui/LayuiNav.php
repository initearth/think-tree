<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree\Layui;

use Initearth\ThinkResponse\http\JsonResponse;
use InitEarth\ThinkTree\Support\Ids;

/**
 * layui 导航菜单输出构建。
 *
 * 结构：ul.layui-nav > li.layui-nav-item > dl.layui-nav-child > dd
 */
class LayuiNav extends Component
{
    /**
     * 构建 layui 导航菜单的三种输出。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     * @return array<int|string, mixed>|string|JsonResponse
     */
    public function render(
        int|string $myid,
        mixed $selectedids = '',
        mixed $disabledids = '',
        string $itemtpl = '',
        int $deeplevel = 0,
        OutputMode|string $mode = OutputMode::Html
    ): array|string|JsonResponse {
        return $this->emit(
            $mode,
            fn (): array => $this->buildData($myid, $selectedids, $disabledids),
            fn (): string => $this->buildHtml($myid, $selectedids, $disabledids, $itemtpl, $deeplevel)
        );
    }

    /**
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     * @return list<array<string, mixed>>
     */
    private function buildData(int|string $myid, mixed $selectedids, mixed $disabledids): array
    {
        return $this->buildNodes(
            $myid,
            $this->selectedIds($selectedids),
            $this->normalizeIds($disabledids),
            'children'
        );
    }

    /**
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     */
    private function buildHtml(
        int|string $myid,
        mixed $selectedids,
        mixed $disabledids,
        string $itemtpl,
        int $deeplevel
    ): string {
        $id      = $this->elementId('nav', $myid);
        $classes = ['layui-nav'];
        if ($this->tree->getLayuiConfig('nav', 'tree', false)) {
            $classes[] = 'layui-nav-tree';
        }

        $attrs = $this->attrs([
            'class'      => implode(' ', $classes),
            'lay-filter' => $id,
        ]);
        $items = $this->renderItems($myid, $selectedids, $disabledids, $itemtpl, $deeplevel, []);
        $script = '<script>layui.use("element", function(){ layui.element.render("nav", '
            . json_encode($id) . '); });</script>';

        return '<ul' . $attrs . '>' . $items . '</ul>' . $script;
    }

    /**
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     * @param array<int|string, true>         $visited
     */
    private function renderItems(
        int|string $myid,
        mixed $selectedids,
        mixed $disabledids,
        string $itemtpl,
        int $deeplevel,
        array $visited
    ): string {
        $children = $this->tree->getChild($myid);
        if ($children === []) {
            return '';
        }

        $itemtpl = $itemtpl !== ''
            ? $itemtpl
            : (string) $this->tree->getLayuiConfig('nav', 'itemtpl', '<a href="@url">@name@badge</a>');

        $selectedSet = $this->selectedIds($selectedids);
        $disabledSet = $this->normalizeIds($disabledids);

        $html = '';
        foreach ($children as $id => $item) {
            $key = Ids::key($id);
            if (isset($visited[$key])) {
                continue;
            }
            $subChildren = $this->tree->getChild($id);
            $hasChild    = $subChildren !== [];
            $isSelected  = Ids::contains($id, $selectedSet);
            $isDisabled  = Ids::contains($id, $disabledSet);
            $isOpen      = $hasChild && $this->hasSelectedDescendant($id, $selectedSet);

            $url   = $this->resolveUrl($item, $hasChild, $isDisabled);
            $badge = $this->badge($item);

            $anchor = strtr($itemtpl, $this->placeholders(array_merge($item, [
                'url'      => $url,
                'badge'    => $badge,
                'selected' => $isSelected ? 'layui-this' : '',
                'disabled' => $isDisabled ? 'layui-disabled' : '',
            ])));

            $childHtml = $this->renderItems(
                $id,
                $selectedSet,
                $disabledSet,
                $itemtpl,
                $deeplevel + 1,
                $visited + [$key => true]
            );
            $childList = $childHtml !== '' ? '<dl class="layui-nav-child">' . $childHtml . '</dl>' : '';

            if ($deeplevel === 0) {
                $class = 'layui-nav-item'
                    . ($isSelected ? ' layui-this' : '')
                    . ($isDisabled ? ' layui-disabled' : '')
                    . ($isOpen ? ' layui-nav-itemed' : '');
                $html .= '<li class="' . $class . '">' . $anchor . $childList . '</li>';
            } else {
                $class     = trim(($isSelected ? 'layui-this ' : '') . ($isDisabled ? 'layui-disabled' : ''));
                $classAttr = $class === '' ? '' : ' class="' . $class . '"';
                $html     .= '<dd' . $classAttr . '>' . $anchor . $childList . '</dd>';
            }
        }

        return $html;
    }
}
