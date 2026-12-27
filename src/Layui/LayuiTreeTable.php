<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree\Layui;

/**
 * layui 树表组件数据构建。
 *
 * 仅输出嵌套节点数据，表格容器与 layui.treeTable.render 脚本由调用方自行实现。
 */
class LayuiTreeTable extends Component
{
    /**
     * 构建 layui 树表组件所需的嵌套节点数据。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     * @return list<array<string, mixed>>
     */
    public function render(int|string $myid, mixed $selectedids = '', mixed $disabledids = ''): array
    {
        return $this->buildNodes(
            $myid,
            $this->selectedIds($selectedids),
            $this->normalizeIds($disabledids),
            (string) $this->tree->getLayuiConfig('tree_table', 'children', 'children')
        );
    }
}
