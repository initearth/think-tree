<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree\Layui;

use InitEarth\ThinkTree\Support\Ids;

/**
 * layui 基础菜单渲染。
 *
 * 结构：ul.layui-menu > li > div.layui-menu-body-title
 */
class LayuiMenu extends Component
{
    /**
     * 渲染 layui 基础菜单的循环项，外层菜单容器由调用方包裹。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     */
    public function render(
        int|string $myid,
        mixed $selectedids = '',
        mixed $disabledids = '',
        string $itemtpl = '',
        int $deeplevel = 0,
        array $visited = []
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

            $childHtml = $this->render(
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
