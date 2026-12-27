<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree\Layui;

use InitEarth\ThinkTree\Support\Ids;
use think\facade\Request;
use Throwable;

/**
 * layui 树形下拉组件。
 *
 * 生成带层级缩进的 <option> HTML，并按当前操作场景套用 is_last 禁用规则：
 * - index：禁用 is_last = 0（非最终栏目），只允许选择最终栏目
 * - form（add/edit/create/update）：禁用 is_last = 1（最终栏目），只允许选择非最终栏目
 */
class LayuiSelect extends Component
{
    /**
     * 构建树形下拉的 option HTML。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     */
    public function render(
        int|string $myid,
        mixed $selectedids = '',
        mixed $disabledids = '',
        ?string $scene = null
    ): string {
        $itemtpl = (string) $this->tree->getLayuiConfig(
            'select',
            'itemtpl',
            '<option value=@id @selected @disabled>@spacer@name</option>'
        );

        $scene ??= $this->currentScene();
        $leafDisabled = $this->collectDisabledIds(
            $myid,
            (string) $this->tree->getLayuiConfig('select', 'leaf_field', 'is_last'),
            $scene !== 'index'
        );

        return $this->tree->getTree(
            $myid,
            $itemtpl,
            $selectedids,
            $this->normalizeIds($disabledids) + $leafDisabled
        );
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
