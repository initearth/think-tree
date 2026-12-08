<?php

namespace InitEarth\ThinkTree\Layui;

/**
 * layui 下拉菜单数据构建
 *
 * 仅输出嵌套节点数据，触发元素与 layui.dropdown.render 脚本由调用方自行实现。
 */
class LayuiDropdown extends Component
{
    /**
     * 构建 layui 下拉菜单所需的嵌套节点数据
     *
     * @param int|string $myid        起始节点 ID，通常为 0
     * @param mixed      $selectedids 选中的 ID，支持数组或逗号分隔字符串
     * @param mixed      $disabledids 禁用的 ID，支持数组或逗号分隔字符串
     * @return array
     */
    public function render($myid, $selectedids = '', $disabledids = '')
    {
        return $this->buildNodes(
            $myid,
            $this->selectedIds($selectedids),
            $this->normalizeIds($disabledids),
            $this->tree->getLayuiConfig('dropdown', 'children', 'child'),
            true,
            true
        );
    }
}
