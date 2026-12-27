<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree\Layui;

use Initearth\ThinkResponse\http\JsonResponse;
use InitEarth\ThinkTree\Support\Ids;
use think\facade\Request;
use Throwable;

/**
 * layui 树形下拉输出构建。
 *
 * 按当前操作场景套用 is_last 禁用规则：
 * - index：禁用 is_last = 0（非最终栏目），只允许选择最终栏目
 * - form（add/edit/create/update）：禁用 is_last = 1（最终栏目），只允许选择非最终栏目
 *
 * 支持 JSON 选项结构、完整 <select> HTML 以及 think-response 统一响应。
 */
class LayuiSelect extends Component
{
    /**
     * 构建树形下拉的三种输出。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     * @return array<int|string, mixed>|string|JsonResponse
     */
    public function render(
        int|string $myid,
        mixed $selectedids = '',
        mixed $disabledids = '',
        ?string $scene = null,
        OutputMode|string $mode = OutputMode::Html
    ): array|string|JsonResponse {
        return $this->emit(
            $mode,
            fn (): array => $this->buildData($myid, $selectedids, $disabledids, $scene),
            fn (): string => $this->buildHtml($myid, $selectedids, $disabledids, $scene)
        );
    }

    /**
     * 构建符合 layui 表单风格的层级选项结构。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     * @return list<array<string, mixed>>
     */
    private function buildData(
        int|string $myid,
        mixed $selectedids,
        mixed $disabledids,
        ?string $scene
    ): array {
        return $this->buildOptions(
            $myid,
            $this->selectedIds($selectedids),
            $this->disabledSet($myid, $disabledids, $scene)
        );
    }

    /**
     * @param array<int|string, true> $selectedSet
     * @param array<int|string, true> $disabledSet
     * @param array<int|string, true> $visited
     * @return list<array<string, mixed>>
     */
    private function buildOptions(
        int|string $myid,
        array $selectedSet,
        array $disabledSet,
        array $visited = []
    ): array {
        $options = [];
        $title   = $this->tree->getConfig()->title;

        foreach ($this->tree->getChild($myid) as $id => $item) {
            $key = Ids::key($id);
            if (isset($visited[$key])) {
                continue;
            }

            $options[] = [
                'value'    => $id,
                'title'    => (string) ($item[$title] ?? ''),
                'selected' => Ids::contains($id, $selectedSet),
                'disabled' => Ids::contains($id, $disabledSet),
                'children' => $this->buildOptions(
                    $id,
                    $selectedSet,
                    $disabledSet,
                    $visited + [$key => true]
                ),
            ];
        }

        return $options;
    }

    /**
     * 构建完整的 <select> HTML 结构。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     */
    private function buildHtml(
        int|string $myid,
        mixed $selectedids,
        mixed $disabledids,
        ?string $scene
    ): string {
        $itemtpl    = (string) $this->tree->getLayuiConfig(
            'select',
            'itemtpl',
            '<option value=@id @selected @disabled>@spacer@name</option>'
        );
        $disabledSet = $this->disabledSet($myid, $disabledids, $scene);

        $attrs = $this->attrs([
            'name'       => $this->tree->getLayuiConfig('select', 'name'),
            'id'         => $this->elementId('select', $myid),
            'class'      => $this->tree->getLayuiConfig('select', 'class'),
            'lay-filter' => $this->tree->getLayuiConfig('select', 'filter'),
        ]);

        $options = $this->tree->getTree($myid, $itemtpl, $selectedids, $disabledSet);

        return '<select' . $attrs . '>' . $options . '</select>';
    }

    /**
     * 合并手动禁用与场景禁用集合。
     *
     * @param array<int|string, mixed>|string $disabledids
     * @return array<int|string, true>
     */
    private function disabledSet(int|string $myid, mixed $disabledids, ?string $scene): array
    {
        $scene ??= $this->currentScene();
        $leafDisabled = $this->collectDisabledIds(
            $myid,
            (string) $this->tree->getLayuiConfig('select', 'leaf_field', 'is_last'),
            $scene !== 'index'
        );

        return $this->normalizeIds($disabledids) + $leafDisabled;
    }

    /**
     * 按当前请求操作推断场景，CLI 或非 Web 环境按 index 处理。
     */
    private function currentScene(): string
    {
        try {
            $action = strtolower(Request::action());
        } catch (Throwable) {
            return 'index';
        }

        return in_array($action, ['add', 'edit', 'create', 'update'], true) ? 'form' : 'index';
    }

    /**
     * 按最终栏目字段收集需要禁用的节点 ID 集合。
     *
     * @return array<int|string, true>
     */
    private function collectDisabledIds(int|string $myid, string $leafField, bool $disableLeaf): array
    {
        if ($leafField === '') {
            return [];
        }

        $set     = [];
        $idField = $this->tree->getConfig()->idname;
        foreach ($this->tree->getChildren($myid) as $item) {
            if (!empty($item[$leafField]) === $disableLeaf) {
                $set[Ids::key($item[$idField])] = true;
            }
        }

        return $set;
    }
}
