<?php

namespace InitEarth\ThinkTree\Layui;

/**
 * layui 导航菜单渲染
 *
 * 结构：ul.layui-nav > li.layui-nav-item > dl.layui-nav-child > dd
 */
class LayuiNav extends Component
{
    /**
     * 渲染 layui 导航菜单
     *
     * @param int|string $myid        起始节点 ID，通常为 0
     * @param mixed      $selectedids 选中的 ID，支持数组或逗号分隔字符串
     * @param mixed      $disabledids 禁用的 ID，支持数组或逗号分隔字符串
     * @param string     $itemtpl     菜单项模板
     * @param string     $wraptag     导航容器标签
     * @param string     $wrapattr    导航容器属性
     * @param int        $deeplevel   当前层级，递归时内部使用
     * @return string
     */
    public function render(
        $myid,
        $selectedids = '',
        $disabledids = '',
        $itemtpl = '<a href="@url">@name@badge</a>',
        $wraptag = 'ul',
        $wrapattr = 'class="layui-nav"',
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

            // 自身或子孙节点被选中时展开父级菜单
            $isOpen = $hasChild && $selectedArr
                && array_intersect($this->tree->getChildrenIds($id, true), $selectedArr);

            $url = $this->resolveUrl($item, $hasChild, $isDisabled);
            $badge = $this->badge($item);

            $item = array_merge($item, [
                'url'      => $url,
                'badge'    => $badge,
                'selected' => $isSelected ? 'layui-this' : '',
                'disabled' => $isDisabled ? 'layui-disabled' : '',
            ]);
            $anchor = strtr($itemtpl, $this->placeholders($item));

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
            $childList = $childHtml ? '<dl class="layui-nav-child">' . $childHtml . '</dl>' : '';

            if ($deeplevel === 0) {
                $class = 'layui-nav-item'
                    . ($isSelected ? ' layui-this' : '')
                    . ($isDisabled ? ' layui-disabled' : '')
                    . ($isOpen ? ' layui-nav-itemed' : '');
                $html .= '<li class="' . $class . '">' . $anchor . $childList . '</li>';
            } else {
                $class = trim(($isSelected ? 'layui-this' : '') . ($isDisabled ? ' layui-disabled' : ''));
                $classAttr = $class === '' ? '' : ' class="' . $class . '"';
                $html .= '<dd' . $classAttr . '>' . $anchor . $childList . '</dd>';
            }
        }

        // 顶层输出导航容器
        if ($deeplevel === 0) {
            $wrapattr = trim($wrapattr);
            $attr = $wrapattr === '' ? '' : ' ' . $wrapattr;

            return '<' . $wraptag . $attr . '>' . $html . '</' . $wraptag . '>';
        }

        return $html;
    }
}
