# think-tree

[![Latest Version](https://img.shields.io/packagist/v/initearth/think-tree.svg)](https://packagist.org/packages/initearth/think-tree)
[![PHP Version](https://img.shields.io/packagist/php-v/initearth/think-tree.svg)](https://packagist.org/packages/initearth/think-tree)
[![License](https://img.shields.io/packagist/l/initearth/think-tree.svg)](https://packagist.org/packages/initearth/think-tree)

ThinkPHP 通用的树型结构生成类，支持无限级分类、树形下拉框、UL 菜单、后台菜单、layui 组件输出与树形数组。

- 文档站：<https://initearth.github.io/think-tree/>
- 指南：[介绍与安装](https://initearth.github.io/think-tree/guide/) · [配置](https://initearth.github.io/think-tree/guide/config.html) · [API 参考](https://initearth.github.io/think-tree/guide/api.html) · [常用示例](https://initearth.github.io/think-tree/guide/examples.html)
- 仓库地址：<https://github.com/initearth/think-tree>

## 特性

- 基于 `id` / `pid` 字段构建任意层级的树型结构，初始化时建立按父级索引，查询与渲染均为 O(1) 子节点定位
- 支持树形下拉框、UL 列表、后台菜单 HTML 和树形数组
- 六个 layui 组件（nav、menu、select、tree、treeTable、dropdown）均支持三种输出：layui JSON 结构、完整 layui HTML 结构、think-response 统一响应
- 自动读取当前请求 URL 中 `id` 的数值，高亮当前栏目
- 内置 `initearth/think-response ^9.0` 统一响应封装，树数据、下拉选项与 layui 组件数据可直接输出统一 JSON 响应
- ThinkPHP 8.1 原生服务自动合并配置，并提供不可变 `TreeConfig` 配置对象与容器注入
- 全量 PHP 8.4 严格类型（`declare(strict_types=1)`）、循环引用保护与安全的 HTML/JS 输出
- 可配置主键字段、父级字段、空格占位符和修饰符号
- 提供子级、父级、全部子孙节点及 ID 集合等查询方法

## 环境要求

- PHP >= 8.4
- ThinkPHP 8.1+
- `initearth/think-response ^9.0`（随本包自动安装，由宿主服务发现机制注册）

## 安装

```bash
composer require initearth/think-tree
```

## 数据表

树型数据通常来自分类表，至少包含主键、父级字段和名称字段。以下是一个示例：

```sql
CREATE TABLE `category` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `pid` int unsigned NOT NULL DEFAULT 0 COMMENT '父级 ID，顶级为 0',
  `title` varchar(100) NOT NULL DEFAULT '' COMMENT '栏目名称',
  `is_last` tinyint(1) NOT NULL DEFAULT 1 COMMENT '是否最终栏目：1是 0否',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

| 字段 | 类型 | 说明 |
| --- | --- | --- |
| `id` | int unsigned | 主键，对应 `idname` 配置 |
| `pid` | int unsigned | 父级 ID，顶级为 `0`，对应 `pidname` 配置 |
| `title` | varchar(100) | 栏目名称，对应 `title` 配置 |
| `is_last` | tinyint(1) | 是否最终栏目，可选，配合 `leaf_field` 使用 |

查询后可直接将二维数组传入 `init()`：

```php
$data = Db::name('category')->field('id,pid,title,is_last')->select()->toArray();
```

> ThinkPHP 8.1 返回 Collection，使用 `toArray()` 转为数组。

## 快速开始

```php
use InitEarth\ThinkTree\Tree;

$data = [
    ['id' => 1, 'pid' => 0, 'title' => '一级栏目一'],
    ['id' => 2, 'pid' => 0, 'title' => '一级栏目二'],
    ['id' => 3, 'pid' => 1, 'title' => '二级栏目一'],
    ['id' => 4, 'pid' => 1, 'title' => '二级栏目二'],
    ['id' => 5, 'pid' => 2, 'title' => '二级栏目三'],
    ['id' => 6, 'pid' => 3, 'title' => '三级栏目一'],
    ['id' => 7, 'pid' => 3, 'title' => '三级栏目二'],
];

$tree = Tree::instance()->init($data);

// 树形下拉框
echo $tree->getTree(0);

// 树形 UL
echo $tree->getTreeUl(0, '<li value=@id>@name@childlist</li>');

// 树形数组
$treeData = $tree->getTreeArray(0);

// 树形数组转二维数组（name 字段带层级缩进）
$list = $tree->getTreeList($treeData);
```

## 配置

包通过 `InitEarth\ThinkTree\Service` 在 ThinkPHP 8.1 启动时自动注册并合并默认配置，无需手动复制配置文件。如需覆盖默认项，在应用的 `config/think-tree.php` 中按模块定义即可（`array_replace_recursive` 合并，也可执行 `php think vendor:publish` 发布完整模板）：

```php
<?php

return [
    // 全局默认配置
    'default' => [
        'idname'     => 'id',
        'pidname'    => 'pid',
        'title'      => 'title',
        'leaf_field' => '',
        'onlyleaf'   => false,
        'nbsp'       => '&nbsp;',
        'icon'       => ['│', '├', '└'],
    ],

    // layui 导航菜单
    'layuinav' => [
        'itemtpl' => '<a href="@url">@name@badge</a>',
    ],

    // layui 基础菜单
    'layuimenu' => [
        'itemtpl' => '<a href="@url">@name@badge</a>',
    ],

    // layui 树组件
    'layuitree' => [
        'children' => 'children',
    ],

    // layui 树表组件
    'layuitreetable' => [
        'children' => 'children',
    ],

    // layui 下拉菜单
    'layuidropdown' => [
        'children' => 'child',
    ],

    // layui 树形下拉
    'layuiselect' => [
        'itemtpl' => '<option value=@id @selected @disabled>@spacer@name</option>',
        'leaf_field' => 'is_last',
    ],
];
```

`default` 配置项：

| 配置项 | 类型 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `idname` | string | `id` | 主键字段名称，修改后模板占位符需对应改为 `@新字段名` |
| `pidname` | string | `pid` | 父级字段名称 |
| `title` | string | `title` | 名称字段名称，也可以是 `name` |
| `leaf_field` | string | 空 | 最终栏目判断字段，如 `is_last`；留空时按是否存在子级判断，配置后优先读取该字段 |
| `onlyleaf` | bool | `false` | 是否只允许选择最终栏目（叶子节点），`true` 时包含子级的节点将输出 `disabled` |
| `nbsp` | string | `&nbsp;` | 树形结构输出的空格占位符 |
| `icon` | array | `['│', '├', '└']` | 树型结构修饰符号，依次为竖线、分支、末枝 |

layui 模块配置：

| 模块 | 配置项 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `layuinav` | `itemtpl` | `<a href="@url">@name@badge</a>` | 导航项模板 |
| `layuimenu` | `itemtpl` | `<a href="@url">@name@badge</a>` | 菜单标题模板 |
| `layuitree` | `children` | `children` | 树组件子级字段名 |
| `layuitreetable` | `children` | `children` | 树表组件子级字段名 |
| `layuidropdown` | `children` | `child` | 下拉菜单子级字段名 |
| `layuiselect` | `itemtpl` / `leaf_field` | `<option ...>` / `is_last` | 树形下拉模板与最终栏目字段名 |

运行时配置优先级高于配置文件（作用于 `default`）：

```php
use InitEarth\ThinkTree\Tree;

$tree = new Tree([
    'idname'  => 'cid',
    'pidname' => 'parent_id',
    'title'   => 'name',
    'nbsp'    => '&nbsp;&nbsp;',
]);

// 也可以在 init() 中按顺序补齐各配置项
$tree->init(
    $data,
    'cid',           // idname 主键字段
    'parent_id',     // pidname 父级字段
    'name',          // title 名称字段
    'is_last',       // leaf_field 最终栏目判断字段
    true,            // onlyleaf 是否只允许选择最终栏目
    '&nbsp;',        // nbsp 空格占位符
    ['│', '├', '└'] // icon 修饰符号
);
```

> 配置对象为不可变值对象：`TreeConfig::fromArray()` 从数组构建，`with()` 返回覆盖后的新实例；容器已注册 `TreeConfig::class`，可直接通过依赖注入或 `$app->make(Tree::class)` 获取实例。

## 主要方法

| 方法 | 说明 | 返回 |
| --- | --- | --- |
| `instance($config)` | 获取单例实例 | `Tree` |
| `getConfig()` | 获取不可变配置对象 | `TreeConfig` |
| `init($arr, $idname, $pidname, $title, $leaf_field, $onlyleaf, $nbsp, $icon)` | 初始化树型数据 | `Tree` |
| `getChild($myid)` | 获取直属子级，键为子级 ID | `array` |
| `getChildren($myid, $withself)` | 获取所有子孙节点 | `array` |
| `getChildrenIds($myid, $withself)` | 获取所有子孙节点 ID | `array` |
| `getParent($myid)` | 获取直属父级 | `array` |
| `getParents($myid, $withself)` | 获取所有父级，从根节点开始 | `array` |
| `getParentsIds($myid, $withself)` | 获取所有父级 ID | `array` |
| `getCurrentId()` | 获取当前 URL 中的栏目 ID | `int|null` |
| `getLayuiConfig($module, $key, $default)` | 获取 layui 模块配置 | `mixed` |
| `getTree(...)` | 生成树形下拉框 HTML | `string` |
| `getTreeUl(...)` | 生成树形 UL HTML | `string` |
| `getTreeMenu(...)` | 生成后台菜单 HTML | `string` |
| `getLayuiNav(...)` | layui 导航菜单三种输出 | `array\|string\|JsonResponse` |
| `getLayuiMenu(...)` | layui 基础菜单三种输出 | `array\|string\|JsonResponse` |
| `getLayuiTree(...)` | layui 树组件三种输出 | `array\|string\|JsonResponse` |
| `getLayuiTreeTable(...)` | layui 树表组件三种输出 | `array\|string\|JsonResponse` |
| `getLayuiSelect(...)` | 带 is_last 选中规则的树形下拉三种输出 | `array\|string\|JsonResponse` |
| `getLayuiDropdown(...)` | layui 下拉菜单三种输出 | `array\|string\|JsonResponse` |
| `getTreeSpecial(...)` | 按禁用状态使用不同模板生成 HTML | `string` |
| `getTreeArray($myid)` | 生成带 `childlist` 的树形数组 | `array` |
| `getTreeList($data, $field)` | 将树形数组转换为二维数组 | `array` |

## 当前栏目高亮

所有涉及选中状态的方法都会自动读取当前请求 URL 中 `id` 参数的数值，并合并到 `$selectedids`，无需手动传入当前栏目 ID：

- `getTree()`、`getTreeUl()`、`getTreeMenu()`、`getTreeSpecial()`
- `getLayuiNav()`、`getLayuiMenu()`、`getLayuiTree()`、`getLayuiTreeTable()`、`getLayuiSelect()`、`getLayuiDropdown()`

### Layui 树形下拉

`getLayuiSelect()` 生成带层级缩进的 `<option>` HTML，并按当前操作自动套用 `is_last` 规则：`index` 禁用 `is_last = 0`（只能选最终栏目），`add`/`edit` 禁用 `is_last = 1`（只能选非最终栏目）。

```php
$tree = new Tree();
$tree->init($rows);

echo '<select name="pid">' . $tree->getLayuiSelect(0) . '</select>';
```

传第四个参数可显式指定场景：`'index'` 或 `'form'`。

```php
// 当前 URL 为 /admin/category?id=3 时，id=3 的节点自动高亮
echo $tree->getLayuiMenu(0);
```

- 支持路由参数或查询参数，仅数值参与匹配
- 仍可继续传入 `$selectedids` 手动指定多个选中项
- 参数名取自配置项 `idname`，默认 `id`

## 统一响应

`$tree->toResponse()` 返回 `InitEarth\ThinkTree\Response\TreeResponse`，复用已初始化的树数据与配置，并通过 `initearth/think-response` 输出统一 JSON 响应（宿主需注册 `Initearth\ThinkResponse\Service`）：

```php
use InitEarth\ThinkTree\Tree;

$tree = Tree::instance()->init($data);
$response = $tree->toResponse();

return $response->tree(0, '栏目树');                    // 树形数组
return $response->list(0);                             // 带缩进的二维数组
return $response->select(0, '', '', 'index');          // 树形下拉选项 HTML（data.html）
return $response->layui('tree', 0);                    // layui tree/treeTable/dropdown 数据
return $response->layui('menu', 0);                    // layui nav/menu HTML（data.html）
return $response->success(['total' => count($data)]);  // 任意数据的统一成功响应
```

`tree()`、`list()`、`select()`、`layui()`、`success()` 均支持 `message`、`code`（`BackedEnum|int`）、`headers`、`options` 参数，原样透传给 `think-response`。

### layui 组件三种输出

所有 `getLayui*()` 方法最后一个参数为 `OutputMode|string $mode`：

| 模式 | 返回值 | 说明 |
| --- | --- | --- |
| `OutputMode::Json`（`'json'`） | `array` | 符合 layui 规范的节点/选项 JSON 结构 |
| `OutputMode::Html`（`'html'`） | `string` | 完整 layui HTML（容器、循环项及必要渲染脚本） |
| `OutputMode::Response`（`'response'`） | `JsonResponse` | 经 think-response 渲染的统一响应，`data` 为 JSON 结构 |

```php
use InitEarth\ThinkTree\Layui\OutputMode;

// 默认：tree/treeTable/dropdown 返回 JSON，nav/menu/select 返回完整 HTML
$tree->getLayuiTree(0, [3]);
$tree->getLayuiNav(0, [3]);

// 显式切换三种输出
$data = $tree->getLayuiTree(0, [3], '', OutputMode::Json);
$html = $tree->getLayuiTree(0, [3], '', OutputMode::Html);
$response = $tree->getLayuiTree(0, [3], '', OutputMode::Response);
```

`nav` / `menu` 的 HTML 为 `<ul class="layui-nav">` / `<ul class="layui-menu">` 容器加循环项；`select` 为 `<select>` 加 `<option>`；`tree`、`treeTable`、`dropdown` 为容器元素加 `layui.use(...).render(...)` 脚本，节点内容经 JSON_HEX 转义，可安全嵌入 `<script>`。

## 常用示例

### 选中与禁用节点

```php
$options = $tree->getTree(
    0,
    '<option value=@id @selected @disabled>@spacer@name</option>',
    [3],  // 选中
    [4]   // 禁用
);
```

### 只允许选择最终栏目

```php
$tree = new Tree(['onlyleaf' => true]);
$tree->init($data);

// 包含子级的节点会输出 disabled，只能选择叶子节点
echo $tree->getTree(0);
```

如果数据中已有 `is_last` 字段，可配置 `leaf_field` 优先按字段判断：

```php
$tree = new Tree([
    'onlyleaf'   => true,
    'leaf_field' => 'is_last',
]);
$tree->init($data);

// is_last = 1 可选，is_last = 0 输出 disabled
echo $tree->getTree(0);
```

> `is_last` 需要在新增、删除、移动子级时由业务层同步维护；若无法保证一致性，建议留空 `leaf_field`，使用结构自动判断。

完整的增删改查（维护 `is_last`）示例见 [常用示例 - 完整增删改查](https://initearth.github.io/think-tree/guide/examples.html#leaf-field-crud)。

### 查询父级与子级

```php
// 从根节点到直属父级
$parents = $tree->getParents(6);

// 包含自身
$path = $tree->getParents(6, true);

// 仅获取 ID
$parentIds = $tree->getParentsIds(6, true);

// 获取某节点的所有子孙 ID
$childrenIds = $tree->getChildrenIds(1, true);
```

### 模板占位符

渲染方法使用 `strtr()` 替换占位符，节点数组中的每个字段都会生成对应的 `@字段名`，例如 `@id`、`@name`、`@url`。此外还提供：

| 占位符 | 说明 |
| --- | --- |
| `@selected` | 选中状态标记（`getTree` / `getTreeUl`） |
| `@disabled` | 禁用状态标记（`getTree` / `getTreeUl`） |
| `@spacer` | 树形缩进符号（`getTree` / `getTreeSpecial`） |
| `@childlist` | 子级列表 HTML（`getTreeUl` / `getTreeMenu`） |

完整参数与返回值说明请查看 [API 参考](https://initearth.github.io/think-tree/guide/api.html)。

### 后台菜单

```php
echo $tree->getTreeMenu(0, '<li class="@class">
    <a href="@url">@name @caret</a>
    @childlist
</li>');
```

`@url` 会由 `think\facade\Route::buildUrl()` 解析，含子级时输出 `javascript:;`。更多占位符见 [API 参考](https://initearth.github.io/think-tree/guide/api.html#gettreemenu)。

### Layui 导航

`getLayuiNav()` 只输出循环项 `<li>` / `<dd>`，外层导航容器由调用方包裹。节点数据的 `url` 字段用于链接，`badge` 字段用于徽章（值为 `dot` 时输出小圆点）：

```php
$data = [
    ['id' => 1, 'pid' => 0, 'title' => '控制台', 'url' => '/admin/index'],
    ['id' => 2, 'pid' => 0, 'title' => '内容管理', 'url' => ''],
    ['id' => 3, 'pid' => 2, 'title' => '文章管理', 'url' => '/admin/article'],
    ['id' => 4, 'pid' => 2, 'title' => '分类管理', 'url' => '/admin/category', 'badge' => 'dot'],
];

$tree = Tree::instance()->init($data);
?>

<!-- 水平导航 -->
<ul class="layui-nav">
    <?= $tree->getLayuiNav(0, [3]) ?>
</ul>

<!-- 垂直导航（侧边栏） -->
<ul class="layui-nav layui-nav-tree layui-nav-side">
    <?= $tree->getLayuiNav(0, [3]) ?>
</ul>
```

选中节点会追加 `layui-this`，其父级自动追加 `layui-nav-itemed` 展开；含子级的节点链接自动输出 `javascript:;`。渲染后按 layui 的用法调用 `layui.element.render('nav')` 即可。

### Layui 基础菜单

`getLayuiMenu()` 只输出循环项 `<li>`，外层菜单容器由调用方包裹。含子级的节点默认渲染为纵向菜单组（`layui-menu-item-group`），可通过节点的 `menu_type` 字段设置为 `parent` 输出横向子菜单面板：

```php
$data = [
    ['id' => 1, 'pid' => 0, 'title' => '控制台', 'url' => '/admin/index', 'badge' => 8],
    ['id' => 2, 'pid' => 0, 'title' => '内容管理', 'url' => ''],
    ['id' => 3, 'pid' => 2, 'title' => '文章管理', 'url' => '/admin/article'],
    ['id' => 4, 'pid' => 2, 'title' => '分类管理', 'url' => '/admin/category', 'badge' => 'dot'],
    ['id' => 5, 'pid' => 0, 'title' => '系统设置', 'url' => '', 'menu_type' => 'parent'],
    ['id' => 6, 'pid' => 5, 'title' => '站点配置', 'url' => '/admin/config'],
];

$tree = Tree::instance()->init($data);
?>

<div class="layui-panel" style="width: 260px;">
    <ul class="layui-menu">
        <?= $tree->getLayuiMenu(0, [3]) ?>
    </ul>
</div>
```

- 选中节点追加 `layui-menu-item-checked`
- 含选中子级的菜单组自动追加 `layui-menu-item-down` 展开
- 节点 `spread` 为真时默认展开菜单组
- 节点 `allow_spread` 为 `false` 时输出 `isAllowSpread: false`，禁止展开收缩

大尺寸或手风琴效果直接加在容器上：`<ul class="layui-menu layui-menu-lg">`、`<ul class="layui-menu" lay-accordion>`。

### Layui 树组件

`getLayuiTree()` 只返回 layui tree 所需的嵌套节点数据，容器与 `tree.render` 脚本由调用方实现：

```php
$data = $tree->getLayuiTree(0, [3], [4]);
```

```html
<div id="category-tree"></div>
<script>
layui.use('tree', function () {
  layui.tree.render({
    elem: '#category-tree',
    data: <?= json_encode($data, JSON_UNESCAPED_UNICODE) ?>,
    showCheckbox: true
  });
});
</script>
```

节点自动映射为 layui tree 所需的 `title`、`id`、`children`、`spread`、`checked`、`disabled`、`href`。

节点数据中的 `checked`、`disabled` 字段同样生效，并与 `$selectedids`、`$disabledids` 合并：

```php
$data = [
    ['id' => 1, 'pid' => 0, 'title' => '已选中栏目', 'checked' => true],
    ['id' => 2, 'pid' => 0, 'title' => '禁用栏目', 'disabled' => true],
];
```

### Layui 树表

`getLayuiTreeTable()` 只返回 layui treeTable 所需的嵌套节点数据，表格容器、`cols` 与 `treeTable.render` 脚本由调用方实现：

```php
$data = $tree->getLayuiTreeTable(0);

layui.treeTable.render({
    elem: '#category-table',
    data: <?= json_encode($data, JSON_UNESCAPED_UNICODE) ?>,
    cols: [[
        {field: 'title', title: '名称', minWidth: 200},
        {field: 'id', title: 'ID', width: 80}
    ]]
});
```

### Layui 下拉菜单

`getLayuiDropdown()` 只返回 layui dropdown 所需的嵌套节点数据，触发元素与 `dropdown.render` 脚本由调用方实现：

```php
$data = $tree->getLayuiDropdown(0);

layui.dropdown.render({
    elem: '#category-dropdown',
    data: <?= json_encode($data, JSON_UNESCAPED_UNICODE) ?>
});
```

含子级的节点自动输出 `group`，`menu_type` 为 `parent` 时输出 `parent`；徽章写入 `templet`，`url` 映射为 `href`。

## 文档

文档源码位于 `docs/`，基于 [VitePress](https://vitepress.dev/) 构建（需要 Node.js >= 18）：

```bash
npm install
npm run docs:dev    # 本地预览
npm run docs:build  # 构建静态站点
```

## License

MIT
