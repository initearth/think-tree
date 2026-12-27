<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree\Layui;

/**
 * layui 树组件数据构建。
 *
 * 仅输出嵌套节点数据，容器与 layui.tree.render 脚本由调用方自行实现。
 */
class LayuiTree extends Component
{
    /**
     * 构建 layui 树组件所需的嵌套节点数据。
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
            (string) $this->tree->getLayuiConfig('tree', 'children', 'children')
        );
    }
}
