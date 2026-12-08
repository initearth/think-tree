<?php

namespace InitEarth\ThinkTree\Layui;

/**
 * layui 树组件渲染
 *
 * 输出容器 div 及 layui.tree.render 初始化脚本。
 */
class LayuiTree extends Component
{
    /**
     * 渲染 layui 树组件
     *
     * @param int|string $myid        起始节点 ID，通常为 0
     * @param mixed      $selectedids 选中的 ID，支持数组或逗号分隔字符串
     * @param mixed      $disabledids 禁用的 ID，支持数组或逗号分隔字符串
     * @param string     $elem        容器元素 ID
     * @param array      $options     其余 layui.tree.render 选项
     * @return string
     */
    public function render($myid, $selectedids = '', $disabledids = '', $elem = 'layui-tree', array $options = [])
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
                'children'
            ),
        ]);

        return '<div id="' . htmlspecialchars($elem, ENT_QUOTES, 'UTF-8') . '"></div>'
            . $this->script('tree', 'render', $options);
    }
}
