<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree\Layui;

use Initearth\ThinkResponse\http\JsonResponse;

/**
 * layui 树组件输出构建。
 *
 * 支持 layui JSON 节点数据、完整 HTML 容器+渲染脚本以及 think-response 统一响应。
 */
class LayuiTree extends Component
{
    /**
     * 构建 layui 树组件的三种输出。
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
            (string) $this->tree->getLayuiConfig('tree', 'children', 'children')
        );
    }

    /**
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     */
    private function buildHtml(int|string $myid, mixed $selectedids, mixed $disabledids): string
    {
        $id      = $this->elementId('tree', $myid);
        $options = ['data' => $this->buildData($myid, $selectedids, $disabledids)];

        foreach (['showCheckbox', 'showLine', 'accordion', 'onlyIconControl', 'isJump', 'edit'] as $key) {
            $value = $this->tree->getLayuiConfig('tree', $key);
            if ($value !== null) {
                $options[$key] = $value;
            }
        }

        $children = (string) $this->tree->getLayuiConfig('tree', 'children', 'children');
        if ($children !== 'children') {
            $options['customName'] = ['children' => $children];
        }

        $attrs = $this->attrs(['id' => $id, 'class' => 'layui-tree-container', 'lay-filter' => $id]);

        return '<div' . $attrs . '></div>' . $this->renderScript('tree', $id, $options);
    }
}
