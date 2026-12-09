<?php

namespace InitEarth\ThinkTree;

use InitEarth\ThinkTree\Layui\LayuiDropdown;
use InitEarth\ThinkTree\Layui\LayuiMenu;
use InitEarth\ThinkTree\Layui\LayuiNav;
use InitEarth\ThinkTree\Layui\LayuiSelect;
use InitEarth\ThinkTree\Layui\LayuiTree;
use InitEarth\ThinkTree\Layui\LayuiTreeTable;
use think\facade\Config;
use think\facade\Request;
use think\facade\Route;

/**
 * 通用树型结构生成类
 *
 * 将包含主键和父级字段的二维数组转换为树型结构，
 * 支持树形下拉框、UL 列表、后台菜单及树形数组等输出。
 *
 * @author XiaoYao <476552238li@gmail.com>
 */
class Tree
{
    /**
     * 单例实例
     * @var Tree|null
     */
    protected static $instance;

    /**
     * 默认配置
     * @var array
     */
    protected $config = [];

    /**
     * 当前生效的配置
     * @var array
     */
    public $options = [];

    /**
     * layui 模块配置
     * @var array
     */
    public $layui = [];

    /**
     * 生成树型结构所需的二维数组
     * @var array
     */
    public $arr = [];

    /**
     * 主键字段名称
     * @var string
     */
    public $idname = 'id';

    /**
     * 父级字段名称
     * @var string
     */
    public $pidname = 'pid';

    /**
     * 名称字段名称
     * @var string
     */
    public $title = 'title';

    /**
     * 最终栏目判断字段，如 is_last；留空时按是否存在子级判断
     * @var string
     */
    public $leaf_field = '';

    /**
     * 是否只允许选择最终栏目（叶子节点）
     * @var bool
     */
    public $onlyleaf = false;

    /**
     * 空格占位符
     * @var string
     */
    public $nbsp = '&nbsp;';

    /**
     * 树型结构修饰符号，依次为：竖线、分支、末枝，可以换成图片
     * @var array
     */
    public $icon = ['│', '├', '└'];

    /**
     * 构造函数
     *
     * @param array $options 配置项，支持 idname、pidname、title、leaf_field、onlyleaf、nbsp、icon
     */
    public function __construct($options = [])
    {
        // 读取配置文件中的默认配置
        $config = Config::get('think-tree');
        if ($config) {
            // 兼容旧版扁平配置
            $default = isset($config['default']) ? $config['default'] : $config;
            $this->options = array_merge($this->config, $default);

            // 按模块读取 layui 组件配置
            foreach (['nav' => 'layuinav', 'menu' => 'layuimenu', 'tree' => 'layuitree', 'tree_table' => 'layuitreetable', 'dropdown' => 'layuidropdown', 'select' => 'layuiselect'] as $module => $key) {
                $this->layui[$module] = isset($config[$key]) ? $config[$key] : [];
            }
        }

        // 实例化时传入的配置优先级更高
        $this->options = array_merge($this->options, $options);

        // 将配置项同步到实例属性
        foreach (['idname', 'pidname', 'title', 'leaf_field', 'onlyleaf', 'nbsp', 'icon'] as $key) {
            if (isset($this->options[$key])) {
                $this->{$key} = $this->options[$key];
            }
        }
    }

    /**
     * 获取 layui 模块配置
     *
     * @param string      $module  模块名：nav、menu、tree、tree_table、dropdown
     * @param string|null $key     配置键，为空时返回整个模块配置
     * @param mixed       $default 默认值
     * @return mixed
     */
    public function getLayuiConfig($module, $key = null, $default = null)
    {
        $config = isset($this->layui[$module]) ? $this->layui[$module] : [];

        if ($key === null) {
            return $config;
        }

        return array_key_exists($key, $config) ? $config[$key] : $default;
    }

    /**
     * 获取单例实例
     *
     * @param array $options 首次创建实例时使用的配置
     * @return static
     */
    public static function instance($options = [])
    {
        if (self::$instance === null) {
            self::$instance = new static($options);
        }

        return self::$instance;
    }

    /**
     * 初始化树型数据
     *
     * @param array       $arr        二维数组，例如：
     *                                [
     *                                1 => ['id' => '1', 'pid' => 0, 'title' => '一级栏目一', 'is_last' => 0],
     *                                2 => ['id' => '2', 'pid' => 0, 'title' => '一级栏目二', 'is_last' => 0],
     *                                3 => ['id' => '3', 'pid' => 1, 'title' => '二级栏目一', 'is_last' => 1],
     *                                ]
     * @param string|null $idname     主键字段名称
     * @param string|null $pidname    父级字段名称
     * @param string|null $title      名称字段名称
     * @param string|null $leaf_field 最终栏目判断字段
     * @param bool|null   $onlyleaf   是否只允许选择最终栏目
     * @param string|null $nbsp       空格占位符
     * @param array|null  $icon       树型结构修饰符号
     * @return $this
     */
    public function init(
        $arr = [],
        $idname = null,
        $pidname = null,
        $title = null,
        $leaf_field = null,
        $onlyleaf = null,
        $nbsp = null,
        $icon = null
    ) {
        $this->arr = $arr;

        // 按配置顺序同步非空参数
        $options = [
            'idname'     => $idname,
            'pidname'    => $pidname,
            'title'      => $title,
            'leaf_field' => $leaf_field,
            'onlyleaf'   => $onlyleaf,
            'nbsp'       => $nbsp,
            'icon'       => $icon,
        ];
        foreach ($options as $key => $value) {
            if ($value !== null) {
                $this->{$key} = $value;
            }
        }

        return $this;
    }

    /**
     * 获取指定节点的直属子级
     *
     * @param int|string $myid 父级节点 ID
     * @return array 以子级主键为键的数组
     */
    public function getChild($myid)
    {
        $children = [];
        foreach ($this->arr as $item) {
            if (!isset($item[$this->idname])) {
                continue;
            }
            if ($item[$this->pidname] == $myid) {
                $children[$item[$this->idname]] = $item;
            }
        }

        return $children;
    }

    /**
     * 获取指定节点的所有子孙节点
     *
     * @param int|string $myid     节点 ID
     * @param bool       $withself 是否包含自身
     * @return array
     */
    public function getChildren($myid, $withself = false)
    {
        $children = [];
        foreach ($this->arr as $item) {
            if (!isset($item[$this->idname])) {
                continue;
            }
            if ($item[$this->pidname] == $myid) {
                $children[] = $item;
                // 递归收集子级的所有子孙节点
                $children = array_merge($children, $this->getChildren($item[$this->idname]));
            } elseif ($withself && $item[$this->idname] == $myid) {
                $children[] = $item;
            }
        }

        return $children;
    }

    /**
     * 获取指定节点的所有子孙节点 ID
     *
     * @param int|string $myid     节点 ID
     * @param bool       $withself 是否包含自身
     * @return array
     */
    public function getChildrenIds($myid, $withself = false)
    {
        $ids = [];
        foreach ($this->getChildren($myid, $withself) as $item) {
            $ids[] = $item[$this->idname];
        }

        return $ids;
    }

    /**
     * 获取指定节点的直属父级
     *
     * @param int|string $myid 节点 ID
     * @return array 顶级节点返回空数组
     */
    public function getParent($myid)
    {
        $pid = 0;

        // 先找到当前节点的父级 ID
        foreach ($this->arr as $item) {
            if (!isset($item[$this->idname])) {
                continue;
            }
            if ($item[$this->idname] == $myid) {
                $pid = $item[$this->pidname];
                break;
            }
        }

        if (!$pid) {
            return [];
        }

        // 再根据父级 ID 查找父级节点
        foreach ($this->arr as $item) {
            if ($item[$this->idname] == $pid) {
                return [$item];
            }
        }

        return [];
    }

    /**
     * 获取指定节点的所有父级
     *
     * @param int|string $myid     节点 ID
     * @param bool       $withself 是否包含自身
     * @return array 按从根节点到直属父级的顺序返回
     */
    public function getParents($myid, $withself = false)
    {
        $pid = 0;
        $parents = [];

        // 查找当前节点，记录其父级 ID
        foreach ($this->arr as $item) {
            if (!isset($item[$this->idname])) {
                continue;
            }
            if ($item[$this->idname] == $myid) {
                if ($withself) {
                    $parents[] = $item;
                }
                $pid = $item[$this->pidname];
                break;
            }
        }

        if ($pid) {
            // 递归获取父级的父级，并拼接到当前结果之前
            $parents = array_merge($this->getParents($pid, true), $parents);
        }

        return $parents;
    }

    /**
     * 获取指定节点的所有父级 ID
     *
     * @param int|string $myid     节点 ID
     * @param bool       $withself 是否包含自身
     * @return array
     */
    public function getParentsIds($myid, $withself = false)
    {
        $ids = [];
        foreach ($this->getParents($myid, $withself) as $item) {
            $ids[] = $item[$this->idname];
        }

        return $ids;
    }

    /**
     * 生成树形下拉框 HTML
     *
     * @param int|string $myid        起始节点 ID，通常为 0
     * @param string     $itemtpl     条目模板，如 "<option value=@id @selected @disabled>@spacer@name</option>"
     * @param mixed      $selectedids 选中的 ID，支持数组或逗号分隔字符串
     * @param mixed      $disabledids 禁用的 ID，支持数组或逗号分隔字符串
     * @param string     $itemprefix  缩进前缀，递归时自动处理
     * @param string     $toptpl      顶级栏目模板，留空时使用 $itemtpl
     * @return string
     *
     * 当 onlyleaf 配置为 true 时，仅最终栏目（无子级节点）可选，
     * 其余节点会输出 disabled 状态。若配置了 leaf_field，
     * 则优先使用该字段判断是否为最终栏目。
     */
    public function getTree(
        $myid,
        $itemtpl = "<option value=@id @selected @disabled>@spacer@name</option>",
        $selectedids = '',
        $disabledids = '',
        $itemprefix = '',
        $toptpl = ''
    ) {
        $html = '';
        $number = 1;
        $children = $this->getChild($myid);

        if (!$children) {
            return $html;
        }

        $selectedids = $this->mergeCurrentId($selectedids);
        $total = count($children);
        foreach ($children as $item) {
            $id = $item[$this->idname];
            $subChildren = $this->getChild($id);

            // 计算当前节点的树形修饰符号
            $j = $k = '';
            if ($number == $total) {
                $j .= $this->icon[2];
                $k = $itemprefix ? $this->nbsp : '';
            } else {
                $j .= $this->icon[1];
                $k = $itemprefix ? $this->icon[0] : '';
            }

            $spacer = $itemprefix ? $itemprefix . $j : '';
            $selected = $this->inIds($id, $selectedids) ? 'selected' : '';
            // 仅允许选择最终栏目时，根据配置字段或子级结构判断是否可选
            $isLeaf = !$subChildren;
            if ($this->leaf_field !== '' && array_key_exists($this->leaf_field, $item)) {
                $isLeaf = !empty($item[$this->leaf_field]);
            }
            $disabled = $this->inIds($id, $disabledids) || ($this->onlyleaf && !$isLeaf) ? 'disabled' : '';

            $item = array_merge($item, [
                'selected' => $selected,
                'disabled' => $disabled,
                'spacer'   => $spacer,
            ]);
            $placeholders = $this->toPlaceholders($item);

            // 顶级栏目或包含子级时，使用顶级栏目模板
            $isTopOrParent = $placeholders["@{$this->pidname}"] == 0 || $subChildren;
            $html .= strtr($isTopOrParent && $toptpl ? $toptpl : $itemtpl, $placeholders);

            // 递归渲染子级
            $html .= $this->getTree(
                $id,
                $itemtpl,
                $selectedids,
                $disabledids,
                $itemprefix . $k . $this->nbsp,
                $toptpl
            );
            $number++;
        }

        return $html;
    }

    /**
     * 生成树形 UL 列表 HTML
     *
     * @param int|string $myid        起始节点 ID
     * @param string     $itemtpl     条目模板，如 "<li value=@id>@name@childlist</li>"
     * @param mixed      $selectedids 选中的 ID
     * @param mixed      $disabledids 禁用的 ID
     * @param string     $wraptag     子列表包裹标签
     * @param string     $wrapattr    子列表包裹属性
     * @return string
     */
    public function getTreeUl($myid, $itemtpl, $selectedids = '', $disabledids = '', $wraptag = 'ul', $wrapattr = '')
    {
        $html = '';
        $children = $this->getChild($myid);

        if (!$children) {
            return $html;
        }

        $selectedids = $this->mergeCurrentId($selectedids);
        foreach ($children as $item) {
            $id = $item[$this->idname];
            unset($item['child']);

            $selected = $this->inIds($id, $selectedids) ? 'selected' : '';
            $disabled = $this->inIds($id, $disabledids) ? 'disabled' : '';

            $item = array_merge($item, [
                'selected' => $selected,
                'disabled' => $disabled,
            ]);
            $placeholders = $this->toPlaceholders($item);

            // 递归渲染子级列表
            $childhtml = $this->getTreeUl($id, $itemtpl, $selectedids, $disabledids, $wraptag, $wrapattr);
            $childlist = $childhtml ? "<{$wraptag} {$wrapattr}>{$childhtml}</{$wraptag}>" : '';

            $html .= strtr(strtr($itemtpl, $placeholders), ['@childlist' => $childlist]);
        }

        return $html;
    }

    /**
     * 生成 layui 导航菜单 HTML
     *
     * @see LayuiNav::render()
     */
    public function getLayuiNav(
        $myid,
        $selectedids = '',
        $disabledids = '',
        $itemtpl = '',
        $deeplevel = 0
    ) {
        return (new LayuiNav($this))->render(
            $myid,
            $selectedids,
            $disabledids,
            $itemtpl,
            $deeplevel
        );
    }

    /**
     * 生成 layui 基础菜单 HTML
     *
     * @see LayuiMenu::render()
     */
    public function getLayuiMenu(
        $myid,
        $selectedids = '',
        $disabledids = '',
        $itemtpl = '',
        $deeplevel = 0
    ) {
        return (new LayuiMenu($this))->render(
            $myid,
            $selectedids,
            $disabledids,
            $itemtpl,
            $deeplevel
        );
    }

    /**
     * 生成 layui 树组件 HTML
     *
     * @see LayuiTree::render()
     */
    public function getLayuiTree($myid, $selectedids = '', $disabledids = '')
    {
        return (new LayuiTree($this))->render($myid, $selectedids, $disabledids);
    }

    /**
     * 生成 layui 树形下拉 HTML（按当前操作自动套用 is_last 选中规则）
     *
     * @see LayuiSelect::render()
     */
    public function getLayuiSelect($myid, $selectedids = '', $disabledids = '', $scene = null)
    {
        return (new LayuiSelect($this))->render($myid, $selectedids, $disabledids, $scene);
    }

    /**
     * 生成 layui 树表组件 HTML
     *
     * @see LayuiTreeTable::render()
     */
    public function getLayuiTreeTable($myid, $selectedids = '', $disabledids = '')
    {
        return (new LayuiTreeTable($this))->render($myid, $selectedids, $disabledids);
    }

    /**
     * 生成 layui 下拉菜单 HTML
     *
     * @see LayuiDropdown::render()
     */
    public function getLayuiDropdown($myid, $selectedids = '', $disabledids = '')
    {
        return (new LayuiDropdown($this))->render($myid, $selectedids, $disabledids);
    }

    /**
     * 生成后台菜单 HTML
     *
     * @param int|string $myid        起始节点 ID
     * @param string     $itemtpl     条目模板
     * @param mixed      $selectedids 选中的 ID
     * @param mixed      $disabledids 禁用的 ID
     * @param string     $wraptag     子列表包裹标签
     * @param string     $wrapattr    子列表包裹属性
     * @param int        $deeplevel   当前深度
     * @return string
     */
    public function getTreeMenu(
        $myid,
        $itemtpl,
        $selectedids = '',
        $disabledids = '',
        $wraptag = 'ul',
        $wrapattr = '',
        $deeplevel = 0
    ) {
        $html = '';
        $children = $this->getChild($myid);

        if (!$children) {
            return $html;
        }

        $selectedids = $this->mergeCurrentId($selectedids);
        foreach ($children as $item) {
            $id = $item[$this->idname];
            unset($item['child']);

            // 与 getTree 不同，这里未对空 ID 集合做短路处理，保持原有行为
            $selected = in_array($id, is_array($selectedids) ? $selectedids : explode(',', $selectedids)) ? 'selected' : '';
            $disabled = in_array($id, is_array($disabledids) ? $disabledids : explode(',', $disabledids)) ? 'disabled' : '';

            $item = array_merge($item, [
                'selected' => $selected,
                'disabled' => $disabled,
            ]);
            $placeholders = $this->toPlaceholders($item);

            // @url、@caret、@class 由本方法统一处理，先暂存并从替换数组中移除
            $deferred = array_intersect_key($placeholders, array_flip(['@url', '@caret', '@class']));
            $placeholders = array_diff_key($placeholders, $deferred);
            $itemhtml = strtr($itemtpl, $placeholders);
            $placeholders = array_merge($placeholders, $deferred);

            // 递归渲染子级菜单
            $childhtml = $this->getTreeMenu($id, $itemtpl, $selectedids, $disabledids, $wraptag, $wrapattr, $deeplevel + 1);
            $childlist = $childhtml ? "<{$wraptag} {$wrapattr}>{$childhtml}</{$wraptag}>" : '';
            $childlist = strtr($childlist, ['@class' => $childhtml ? 'last' : '']);

            // 统一生成菜单相关的占位符
            $placeholders = [
                '@childlist' => $childlist,
                '@url'       => $childhtml || !isset($placeholders['@url']) ? 'javascript:;' : (string) Route::buildUrl($placeholders['@url']),
                '@addtabs'   => $childhtml || !isset($placeholders['@url']) ? '' : (stripos($placeholders['@url'], '?') !== false ? '&' : '?') . 'ref=addtabs',
                '@caret'     => $childhtml && (!isset($placeholders['@badge']) || !$placeholders['@badge']) ? '<i class="fa fa-angle-left"></i>' : '',
                '@badge'     => isset($placeholders['@badge']) ? $placeholders['@badge'] : '',
                '@class'     => ($selected ? ' active' : '') . ($disabled ? ' disabled' : '') . ($childhtml ? ' treeview' : ''),
            ];
            $html .= strtr($itemhtml, $placeholders);
        }

        return $html;
    }

    /**
     * 按禁用状态使用不同模板生成 HTML
     *
     * @param int|string $myid        起始节点 ID
     * @param string     $itemtpl1    正常节点模板
     * @param string     $itemtpl2    禁用节点模板
     * @param mixed      $selectedids 选中的 ID
     * @param mixed      $disabledids 禁用的 ID
     * @param string     $itemprefix  缩进前缀
     * @return string
     */
    public function getTreeSpecial($myid, $itemtpl1, $itemtpl2, $selectedids = 0, $disabledids = 0, $itemprefix = '')
    {
        $html = '';
        $number = 1;
        $children = $this->getChild($myid);

        if (!$children) {
            return $html;
        }

        $selectedids = $this->mergeCurrentId($selectedids);
        $total = count($children);
        foreach ($children as $id => $item) {
            // 计算当前节点的树形修饰符号
            $j = $k = '';
            if ($number == $total) {
                $j .= $this->icon[2];
                $k = $itemprefix ? $this->nbsp : '';
            } else {
                $j .= $this->icon[1];
                $k = $itemprefix ? $this->icon[0] : '';
            }

            $spacer = $itemprefix ? $itemprefix . $j : '';
            $selected = $this->inIds($id, $selectedids) ? 'selected' : '';
            $disabled = $this->inIds($id, $disabledids) ? 'disabled' : '';

            $item = array_merge($item, [
                'selected' => $selected,
                'disabled' => $disabled,
                'spacer'   => $spacer,
            ]);
            $placeholders = $this->toPlaceholders($item);

            // 根据 disabled 状态选择模板
            $tpl = !isset($placeholders['@disabled']) || !$placeholders['@disabled'] ? $itemtpl1 : $itemtpl2;
            $html .= strtr($tpl, $placeholders);

            $html .= $this->getTreeSpecial(
                $id,
                $itemtpl1,
                $itemtpl2,
                $selectedids,
                $disabledids,
                $itemprefix . $k . $this->nbsp
            );
            $number++;
        }

        return $html;
    }

    /**
     * 生成树形数组
     *
     * @param int|string $myid       起始节点 ID
     * @param string     $itemprefix 缩进前缀
     * @return array 每个节点附加 spacer 和 childlist
     */
    public function getTreeArray($myid, $itemprefix = '')
    {
        $children = $this->getChild($myid);
        $data = [];
        $number = 1;

        if (!$children) {
            return $data;
        }

        $total = count($children);
        foreach ($children as $id => $item) {
            // 计算当前节点的树形修饰符号
            $j = $k = '';
            if ($number == $total) {
                $j .= $this->icon[2];
                $k = $itemprefix ? $this->nbsp : '';
            } else {
                $j .= $this->icon[1];
                $k = $itemprefix ? $this->icon[0] : '';
            }

            $item['spacer'] = $itemprefix ? $itemprefix . $j : '';
            $item['childlist'] = $this->getTreeArray($id, $itemprefix . $k . $this->nbsp);
            $data[] = $item;

            $number++;
        }

        return $data;
    }

    /**
     * 将 getTreeArray 的嵌套结果展开为二维数组
     *
     * @param array       $data  树形数组
     * @param string|null $field 需要拼接缩进前缀的字段，默认使用配置的名称字段
     * @return array
     */
    public function getTreeList($data = [], $field = null)
    {
        $field = $field ?: $this->title;

        $list = [];
        foreach ($data as $item) {
            $childlist = isset($item['childlist']) ? $item['childlist'] : [];
            unset($item['childlist']);

            $item[$field] = $item['spacer'] . ' ' . $item[$field];
            $item['haschild'] = $childlist ? 1 : 0;

            if ($item[$this->idname]) {
                $list[] = $item;
            }

            if ($childlist) {
                $list = array_merge($list, $this->getTreeList($childlist, $field));
            }
        }

        return $list;
    }

    /**
     * 从当前请求 URL 中获取栏目 ID
     *
     * 读取路由或查询参数中的 id，仅返回数值。
     *
     * @return int|null
     */
    public function getCurrentId()
    {
        $id = Request::param($this->idname);

        return is_numeric($id) ? (int) $id : null;
    }

    /**
     * 将当前 URL 中的栏目 ID 合并到选中集合
     *
     * @param mixed $ids 选中的 ID，支持数组或逗号分隔字符串
     * @return array|mixed
     */
    protected function mergeCurrentId($ids)
    {
        $current = $this->getCurrentId();
        if ($current === null) {
            return $ids;
        }

        $ids = $ids ? (is_array($ids) ? $ids : explode(',', $ids)) : [];
        if (!in_array($current, $ids)) {
            $ids[] = $current;
        }

        return $ids;
    }

    /**
     * 判断指定 ID 是否在 ID 集合中
     *
     * @param mixed $id  节点 ID
     * @param mixed $ids 数组或逗号分隔字符串
     * @return bool
     */
    protected function inIds($id, $ids)
    {
        if (!$ids) {
            return false;
        }

        return in_array($id, is_array($ids) ? $ids : explode(',', $ids));
    }

    /**
     * 将节点字段名转换为模板占位符
     *
     * 例如 ['id' => 1, 'title' => 'A'] 转换为 ['@id' => 1, '@name' => 'A']
     *
     * @param array $item 节点数据
     * @return array
     */
    protected function toPlaceholders(array $item)
    {
        $placeholders = array_combine(
            array_map(function ($key) {
                return '@' . $key;
            }, array_keys($item)),
            $item
        );

        // 始终提供 @name 别名，指向配置的名称字段
        if (isset($item[$this->title])) {
            $placeholders['@name'] = $item[$this->title];
        }

        return $placeholders;
    }
}
