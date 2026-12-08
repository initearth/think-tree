<?php

namespace InitEarth\ThinkTree\Layui;

/**
 * layui 树表组件渲染
 *
 * 输出 table 容器及 layui.treeTable.render 初始化脚本。
 */
class LayuiTreeTable extends Component
{
    /**
     * 渲染 layui 树表组件
     *
     * @param int|string $myid        起始节点 ID，通常为 0
     * @param mixed      $selectedids 选中的 ID，支持数组或逗号分隔字符串
     * @param mixed      $disabledids 禁用的 ID，支持数组或逗号分隔字符串
     * @param string     $elem        表格元素 ID
     * @param array      $options     其余 layui.treeTable.render 选项
     * @return string
     */
    public function render($myid, $selectedids = '', $disabledids = '', $elem = 'layui-tree-table', array $options = [])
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

        $id = htmlspecialchars($elem, ENT_QUOTES, 'UTF-8');

        return '<table class="layui-hide" id="' . $id . '" lay-filter="' . $id . '"></table>'
            . $this->script('treeTable', 'render', $options);
    }
}
