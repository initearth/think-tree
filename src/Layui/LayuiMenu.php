<?php

namespace InitEarth\ThinkTree\Layui;

/**
 * layui 基础菜单渲染
 *
 * 结构：ul.layui-menu > li > div.layui-menu-body-title
 */
class LayuiMenu extends Component
{
    /**
     * 渲染 layui 基础菜单
     *
     * @param int|string $myid        起始节点 ID，通常为 0
     * @param mixed      $selectedids 选中的 ID，支持数组或逗号分隔字符串
     * @param mixed      $disabledids 禁用的 ID，支持数组或逗号分隔字符串
     * @param string     $itemtpl     菜单标题模板
     * @param string     $wraptag     菜单容器标签
     * @param string     $wrapattr    菜单容器属性
     * @param int        $deeplevel   当前层级，递归时内部使用
     * @return string
     */
    public function render(
        $myid,
        $selectedids = '',
        $disabledids = '',
        $itemtpl = '<a href="@url">@name@badge</a>',
        $wraptag = 'ul',
        $wrapattr = 'class="layui-menu"',
        $deeplevel = 0
    ) {
        $html = '';
        $children = $this->tree->getChild($myid);

        if (!$children) {
            return $html;
        }

        $selectedArr = $this->normalizeIds($selectedids);
        $disabledArr = $this->normalizeIds($disabledids);

        foreach ($children as $id => $item) {
            $subChildren = $this->tree->getChild($id);
            $hasChild = !empty($subChildren);
            $isSelected = in_array($id, $selectedArr);
            $isDisabled = in_array($id, $disabledArr);

            // 自身或子孙节点被选中时展开菜单组
            $isOpen = $hasChild && $selectedArr
                && array_intersect($this->tree->getChildrenIds($id, true), $selectedArr);

            // 含子级时默认使用纵向菜单组，可通过 menu_type 指定为 parent
            $type = isset($item['menu_type']) ? $item['menu_type'] : 'group';
            if (!$hasChild) {
                $type = '';
            } elseif ($type !== 'parent') {
                $type = 'group';
            }

            $url = $this->resolveUrl($item, $hasChild, $isDisabled);
            $badge = $this->badge($item);

            $item = array_merge($item, [
                'url'      => $url,
                'badge'    => $badge,
                'selected' => $isSelected ? 'layui-menu-item-checked' : '',
                'disabled' => $isDisabled ? 'layui-disabled' : '',
            ]);
            $anchor = strtr($itemtpl, $this->placeholders($item));

            $classes = [];
            $spread = false;
            if ($type === 'group') {
                $classes[] = 'layui-menu-item-group';
                $spread = !empty($item['spread']) || $isOpen;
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

            // lay-options 支持 id、type 及 isAllowSpread
            $options = ['id: ' . $this->optionValue($id)];
            if ($type !== '') {
                $options[] = "type: '" . $type . "'";
                if ($type === 'group' && isset($item['allow_spread']) && !$item['allow_spread']) {
                    $options[] = 'isAllowSpread: false';
                }
            }

            $attrs = $classes ? ' class="' . implode(' ', $classes) . '"' : '';
            $attrs .= ' lay-options="{' . implode(', ', $options) . '}"';

            // 递归渲染子级菜单
            $childHtml = $this->render(
                $id,
                $selectedids,
                $disabledids,
                $itemtpl,
                $wraptag,
                $wrapattr,
                $deeplevel + 1
            );

            $childList = '';
            $titleIcon = '';
            if ($childHtml) {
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

        // 顶层输出菜单容器
        if ($deeplevel === 0) {
            $wrapattr = trim($wrapattr);
            $attr = $wrapattr === '' ? '' : ' ' . $wrapattr;

            return '<' . $wraptag . $attr . '>' . $html . '</' . $wraptag . '>';
        }

        return $html;
    }
}
