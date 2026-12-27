<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree\Layui;

use Initearth\ThinkResponse\http\JsonResponse;

/**
 * layui 下拉菜单输出构建。
 *
 * 支持 layui JSON 节点数据、触发按钮+渲染脚本 HTML 以及 think-response 统一响应。
 */
class LayuiDropdown extends Component
{
    /**
     * 构建 layui 下拉菜单的三种输出。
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
            (string) $this->tree->getLayuiConfig('dropdown', 'children', 'child'),
            true,
            true
        );
    }

    /**
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     */
    private function buildHtml(int|string $myid, mixed $selectedids, mixed $disabledids): string
    {
        $id         = $this->elementId('dropdown', $myid);
        $text       = (string) $this->tree->getLayuiConfig('dropdown', 'text', '菜单');
        $options    = ['data' => $this->buildData($myid, $selectedids, $disabledids)];
        $children   = (string) $this->tree->getLayuiConfig('dropdown', 'children', 'child');

        if ($children !== 'child') {
            $options['customName'] = ['children' => $children];
        }

        $attrs = $this->attrs([
            'id'         => $id,
            'type'       => 'button',
            'class'      => 'layui-btn layui-btn-primary',
            'lay-filter' => $id,
        ]);
        $label = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<button' . $attrs . '>' . $label . '</button>' . $this->renderScript('dropdown', $id, $options);
    }
}
