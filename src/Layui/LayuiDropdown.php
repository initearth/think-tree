<?php

namespace InitEarth\ThinkTree\Layui;

/**
 * layui 下拉菜单渲染
 *
 * 输出触发按钮及 layui.dropdown.render 初始化脚本。
 */
class LayuiDropdown extends Component
{
    /**
     * 渲染 layui 下拉菜单
     *
     * @param int|string $myid        起始节点 ID，通常为 0
     * @param string     $text        触发按钮文字
     * @param string     $elem        触发元素 ID
     * @param array      $options     其余 layui.dropdown.render 选项
     * @param mixed      $selectedids 选中的 ID，支持数组或逗号分隔字符串
     * @param mixed      $disabledids 禁用的 ID，支持数组或逗号分隔字符串
     * @return string
     */
    public function render($myid, $text = '下拉菜单', $elem = 'layui-dropdown', array $options = [], $selectedids = '', $disabledids = '')
    {
        if (!$this->tree->getChild($myid)) {
            return '';
        }

        $options = array_merge($options, [
            'elem' => '#' . $elem,
            'data' => $this->buildNodes(
                $myid,
                $this->normalizeIds($selectedids),
                $this->normalizeIds($disabledids),
                'child',
                true,
                true
            ),
        ]);

        $id = htmlspecialchars($elem, ENT_QUOTES, 'UTF-8');
        $label = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

        return '<button type="button" class="layui-btn" id="' . $id . '">' . $label
            . ' <i class="layui-icon layui-icon-down layui-font-12"></i></button>'
            . $this->script('dropdown', 'render', $options);
    }
}
