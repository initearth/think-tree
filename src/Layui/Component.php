<?php

namespace InitEarth\ThinkTree\Layui;

use InitEarth\ThinkTree\Tree;
use think\facade\Route;

/**
 * layui 组件渲染基类
 *
 * 封装 layui 各组件共用的 ID 解析、链接处理、徽章、节点数据及脚本生成逻辑。
 */
abstract class Component
{
    /**
     * 树型结构实例
     * @var Tree
     */
    protected $tree;

    /**
     * 构造函数
     *
     * @param Tree $tree 树型结构实例
     */
    public function __construct(Tree $tree)
    {
        $this->tree = $tree;
    }

    /**
     * 将数组或逗号分隔字符串统一为数组
     *
     * @param mixed $ids ID 集合
     * @return array
     */
    protected function normalizeIds($ids)
    {
        if (!$ids) {
            return [];
        }

        return is_array($ids) ? $ids : explode(',', $ids);
    }

    /**
     * 获取选中的 ID 集合，并自动合并当前 URL 中的栏目 ID
     *
     * @param mixed $ids ID 集合
     * @return array
     */
    protected function selectedIds($ids)
    {
        $ids = $this->normalizeIds($ids);
        $current = $this->tree->getCurrentId();

        if ($current !== null && !in_array($current, $ids)) {
            $ids[] = $current;
        }

        return $ids;
    }

    /**
     * 解析菜单链接地址
     *
     * 含子级、被禁用或未配置 url 时返回占位链接；
     * 完整地址、根路径、锚点及 javascript: 链接原样返回，其余交给路由生成。
     *
     * @param array $item     节点数据
     * @param bool  $hasChild 是否包含子级
     * @param bool  $disabled 是否禁用
     * @return string
     */
    protected function resolveUrl(array $item, bool $hasChild, bool $disabled)
    {
        $url = isset($item['url']) ? trim((string) $item['url']) : '';

        if ($hasChild || $disabled || $url === '') {
            return 'javascript:;';
        }

        if (
            strpos($url, '://') === false
            && strpos($url, '/') !== 0
            && strpos($url, '#') !== 0
            && stripos($url, 'javascript:') !== 0
        ) {
            return (string) Route::buildUrl($url);
        }

        return $url;
    }

    /**
     * 生成 layui 徽章 HTML
     *
     * @param array $item 节点数据
     * @return string
     */
    protected function badge(array $item)
    {
        if (!isset($item['badge']) || $item['badge'] === '') {
            return '';
        }

        return $item['badge'] === 'dot'
            ? '<span class="layui-badge-dot"></span>'
            : '<span class="layui-badge">' . $item['badge'] . '</span>';
    }

    /**
     * 将节点字段名转换为模板占位符
     *
     * @param array $item 节点数据
     * @return array
     */
    protected function placeholders(array $item)
    {
        $placeholders = array_combine(
            array_map(function ($key) {
                return '@' . $key;
            }, array_keys($item)),
            $item
        );

        $title = $this->tree->title;
        if (isset($item[$title])) {
            $placeholders['@name'] = $item[$title];
        }

        return $placeholders;
    }

    /**
     * 将值转换为 lay-options 中的 JS 字面量
     *
     * @param mixed $value 字段值
     * @return string
     */
    protected function optionValue($value)
    {
        return is_numeric($value) ? (string) $value : "'" . addslashes((string) $value) . "'";
    }

    /**
     * 递归构建 layui 组件所需的节点数据
     *
     * @param int|string $myid         起始节点 ID
     * @param array      $selectedArr  选中的 ID 集合
     * @param array      $disabledArr  禁用的 ID 集合
     * @param string     $childrenKey  子级字段名
     * @param bool       $withType     是否输出 group/parent 类型
     * @param bool       $withBadge    是否将徽章写入 templet
     * @return array
     */
    protected function buildNodes($myid, array $selectedArr, array $disabledArr, $childrenKey = 'children', $withType = false, $withBadge = false)
    {
        $nodes = [];

        foreach ($this->tree->getChild($myid) as $id => $item) {
            $subChildren = $this->tree->getChild($id);
            $hasChild = !empty($subChildren);
            $isSelected = in_array($id, $selectedArr);
            $isDisabled = in_array($id, $disabledArr);
            $isOpen = $hasChild && $selectedArr
                && array_intersect($this->tree->getChildrenIds($id, true), $selectedArr);

            $node = $item;
            $node['title'] = isset($item[$this->tree->title])
                ? $item[$this->tree->title]
                : (isset($item['title']) ? $item['title'] : '');
            $node['id'] = $id;
            $node['spread'] = !empty($item['spread']) || (bool) $isOpen;
            $node['checked'] = $isSelected;
            $node['disabled'] = $isDisabled;

            // 有子级时递归构建，字段名由组件决定（children 或 child）
            if ($hasChild) {
                $node[$childrenKey] = $this->buildNodes(
                    $id,
                    $selectedArr,
                    $disabledArr,
                    $childrenKey,
                    $withType,
                    $withBadge
                );

                if ($withType) {
                    $node['type'] = isset($item['menu_type']) && $item['menu_type'] === 'parent' ? 'parent' : 'group';
                }
            }

            // 叶子节点输出链接地址
            $link = isset($item['href']) ? $item['href'] : (isset($item['url']) ? $item['url'] : null);
            if ($link !== null && $link !== '') {
                $node['href'] = $this->resolveUrl(['url' => $link], false, $isDisabled);
            }

            // 下拉菜单支持通过 templet 输出徽章
            if ($withBadge && empty($node['templet'])) {
                $badge = $this->badge($item);
                if ($badge !== '') {
                    $node['templet'] = '<span>' . htmlspecialchars((string) $node['title'], ENT_QUOTES, 'UTF-8')
                        . $badge . '</span>';
                }
            }

            $nodes[] = $node;
        }

        return $nodes;
    }

    /**
     * 生成 layui 组件初始化脚本
     *
     * @param string $module  模块名，如 tree、treeTable、dropdown
     * @param string $method  渲染方法名
     * @param array  $options 渲染配置
     * @return string
     */
    protected function script($module, $method, array $options)
    {
        $json = json_encode(
            $options,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );

        return '<script>layui.use(' . json_encode($module) . ', function(){layui.'
            . $module . '.' . $method . '(' . ($json ?: '{}') . ');});</script>';
    }
}
