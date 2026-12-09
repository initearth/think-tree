<?php

namespace InitEarth\ThinkTree\Layui;

use think\facade\Request;

/**
 * layui 树形下拉组件
 *
 * 生成带层级缩进的 <option> HTML，并按当前操作场景套用 is_last 选中规则：
 * - index：禁用 is_last = 0（非最终栏目），只允许选择最终栏目
 * - add/edit：禁用 is_last = 1（最终栏目），只允许选择非最终栏目
 */
class LayuiSelect extends Component
{
    /**
     * 构建树形下拉的 option HTML
     *
     * @param int|string  $myid        起始节点 ID，通常为 0
     * @param mixed       $selectedids 选中的 ID
     * @param mixed       $disabledids 额外禁用的 ID
     * @param string|null $scene       场景：index、form；留空时按当前操作自动判断
     * @return string
     */
    public function render($myid, $selectedids = '', $disabledids = '', $scene = null)
    {
        $leafField = $this->tree->getLayuiConfig('select', 'leaf_field', 'is_last');
        $itemtpl   = $this->tree->getLayuiConfig(
            'select',
            'itemtpl',
            '<option value=@id @selected @disabled>@spacer@name</option>'
        );

        if ($scene === null) {
            $scene = $this->currentScene();
        }

        // index 禁用非最终栏目；add/edit 禁用最终栏目
        $leafDisabledIds = $this->collectDisabledIds(
            $myid,
            (string) $leafField,
            $scene !== 'index'
        );

        $disabledIds = array_merge($this->normalizeIds($disabledids), $leafDisabledIds);

        return $this->tree->getTree($myid, $itemtpl, $selectedids, $disabledIds);
    }

    /**
     * 按当前请求操作推断场景，CLI 或非 Web 环境按 index 处理
     */
    private function currentScene(): string
    {
        try {
            $action = strtolower(Request::action());
        } catch (\Throwable $e) {
            return 'index';
        }

        return in_array($action, ['add', 'edit', 'create', 'update'], true) ? 'form' : 'index';
    }

    /**
     * 递归收集需要按 is_last 禁用的节点 ID
     *
     * @param int|string $myid
     * @param string     $leafField
     * @param bool       $disableLeaf true 禁用最终栏目，false 禁用非最终栏目
     * @return array
     */
    private function collectDisabledIds($myid, string $leafField, bool $disableLeaf): array
    {
        $ids = [];

        foreach ($this->tree->getChild($myid) as $id => $item) {
            $isLast = !empty($item[$leafField]);

            if ($isLast === $disableLeaf) {
                $ids[] = $id;
            }

            $ids = array_merge($ids, $this->collectDisabledIds($id, $leafField, $disableLeaf));
        }

        return $ids;
    }
}
