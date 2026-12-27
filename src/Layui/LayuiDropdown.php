<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree\Layui;

/**
 * layui 下拉菜单数据构建。
 *
 * 仅输出嵌套节点数据，触发元素与 layui.dropdown.render 脚本由调用方自行实现。
 */
class LayuiDropdown extends Component
{
    /**
     * 构建 layui 下拉菜单所需的嵌套节点数据。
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
            (string) $this->tree->getLayuiConfig('dropdown', 'children', 'child'),
            true,
            true
        );
    }
}
