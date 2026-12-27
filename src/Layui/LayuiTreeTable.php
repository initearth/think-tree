<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree\Layui;

use Initearth\ThinkResponse\http\JsonResponse;

/**
 * layui 树表组件输出构建。
 *
 * 支持 layui JSON 节点数据、完整 HTML 表格+渲染脚本以及 think-response 统一响应。
 */
class LayuiTreeTable extends Component
{
    /**
     * 构建 layui 树表组件的三种输出。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     * @return array<int|string, mixed>|string|JsonResponse
     */
    public function render(
        int|string $myid,
        mixed $selectedids = '',
        mixed $disabledids = '',
        OutputMode|string $mode = OutputMode::Json
    ): array|string|JsonResponse {
        return $this->emit(
            $mode,
            fn (): array => $this->buildData($myid, $selectedids, $disabledids),
            fn (): string => $this->buildHtml($myid, $selectedids, $disabledids)
        );
    }

    /**
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     * @return list<array<string, mixed>>
     */
    private function buildData(int|string $myid, mixed $selectedids, mixed $disabledids): array
    {
        return $this->buildNodes(
            $myid,
            $this->selectedIds($selectedids),
            $this->normalizeIds($disabledids),
            (string) $this->tree->getLayuiConfig('tree_table', 'children', 'children')
        );
    }

    /**
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     */
    private function buildHtml(int|string $myid, mixed $selectedids, mixed $disabledids): string
    {
        $id      = $this->elementId('tree_table', $myid);
        $options = [
            'data' => $this->buildData($myid, $selectedids, $disabledids),
            'cols' => $this->tree->getLayuiConfig('tree_table', 'cols', [
                ['field' => 'title', 'title' => '名称', 'minWidth' => 180],
                ['field' => 'id', 'title' => 'ID', 'width' => 80],
            ]),
        ];

        $children = (string) $this->tree->getLayuiConfig('tree_table', 'children', 'children');
        if ($children !== 'children') {
            $options['tree'] = ['customName' => ['children' => $children]];
        }

        $attrs = $this->attrs(['id' => $id, 'lay-filter' => $id]);

        return '<table' . $attrs . '></table>' . $this->renderScript('treeTable', $id, $options);
    }
}
