<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree\Layui;

use InitEarth\ThinkTree\Support\Ids;

/**
 * layui 导航菜单渲染。
 *
 * 结构：ul.layui-nav > li.layui-nav-item > dl.layui-nav-child > dd
 */
class LayuiNav extends Component
{
    /**
     * 渲染 layui 导航菜单的循环项，外层导航容器由调用方包裹。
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

            $childHtml = $this->render(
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
                $class    = trim(($isSelected ? 'layui-this ' : '') . ($isDisabled ? 'layui-disabled' : ''));
                $classAttr = $class === '' ? '' : ' class="' . $class . '"';
                $html     .= '<dd' . $classAttr . '>' . $anchor . $childList . '</dd>';
            }
        }

        return $html;
    }
}
