<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree\Layui;

use Initearth\ThinkResponse\http\JsonResponse;
use InitEarth\ThinkTree\Support\Ids;

/**
 * layui 基础菜单输出构建。
 *
 * 结构：ul.layui-menu > li > div.layui-menu-body-title
 */
class LayuiMenu extends Component
{
    /**
     * 构建 layui 基础菜单的三种输出。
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
            'children',
            true,
            true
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
        $id      = $this->elementId('menu', $myid);
        $classes    = ['layui-menu'];
        $extraAttrs = [];
        if ($this->tree->getLayuiConfig('menu', 'size') === 'lg') {
            $classes[] = 'layui-menu-lg';
        }
        if ($this->tree->getLayuiConfig('menu', 'accordion', false)) {
            $extraAttrs['lay-accordion'] = true;
        }

        $attrs = $this->attrs([
            'class'      => implode(' ', $classes),
            'lay-filter' => $id,
        ] + $extraAttrs);
        $items = $this->renderItems($myid, $selectedids, $disabledids, $itemtpl, $deeplevel, []);

        return '<ul' . $attrs . '>' . $items . '</ul><script>layui.use("dropdown");</script>';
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
            : (string) $this->tree->getLayuiConfig('menu', 'itemtpl', '<a href="@url">@name@badge</a>');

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

            // 含子级时默认使用纵向菜单组，可通过 menu_type 指定为 parent
            $type = $item['menu_type'] ?? 'group';
            if (!$hasChild) {
                $type = '';
            } elseif ($type !== 'parent') {
                $type = 'group';
            }

            $url   = $this->resolveUrl($item, $hasChild, $isDisabled);
            $badge = $this->badge($item);

            $anchor = strtr($itemtpl, $this->placeholders(array_merge($item, [
                'url'      => $url,
                'badge'    => $badge,
                'selected' => $isSelected ? 'layui-menu-item-checked' : '',
                'disabled' => $isDisabled ? 'layui-disabled' : '',
            ])));

            $classes = [];
            $spread  = false;
            if ($type === 'group') {
                $classes[] = 'layui-menu-item-group';
                $spread    = !empty($item['spread']) || $isOpen;
                if ($spread) {
                    $classes[] = 'layui-menu-item-down';
                }
            } elseif ($type === 'parent') {
                $classes[] = 'layui-menu-item-parent';
            }
            if ($isSelected) {
                $classes[] = 'layui-menu-item-checked';
            }
            if ($isDisabled) {
                $classes[] = 'layui-disabled';
            }

            $options = ['id' => is_numeric($id) ? $id + 0 : (string) $id];
            if ($type !== '') {
                $options['type'] = $type;
                if ($type === 'group' && isset($item['allow_spread']) && !$item['allow_spread']) {
                    $options['isAllowSpread'] = false;
                }
            }

            $attrs = ($classes !== [] ? ' class="' . implode(' ', $classes) . '"' : '')
                . ' lay-options="' . $this->encodeOptions($options) . '"';

            $childHtml = $this->renderItems(
                $id,
                $selectedSet,
                $disabledSet,
                $itemtpl,
                $deeplevel + 1,
                $visited + [$key => true]
            );

            $childList = '';
            $titleIcon = '';
            if ($childHtml !== '') {
                if ($type === 'parent') {
                    $childList = '<div class="layui-panel layui-menu-body-panel"><ul>' . $childHtml . '</ul></div>';
                    $titleIcon = '<i class="layui-icon layui-icon-right"></i>';
                } else {
                    $childList = '<ul>' . $childHtml . '</ul>';
                    $titleIcon = $spread ? '<i class="layui-icon layui-icon-up"></i>' : '';
                }
            }

            $title = '<div class="layui-menu-body-title">' . $anchor . $titleIcon . '</div>';
            $html .= '<li' . $attrs . '>' . $title . $childList . '</li>';
        }

        return $html;
    }
}
