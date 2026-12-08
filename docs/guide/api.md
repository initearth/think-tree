# API 参考

所有方法均位于 `InitEarth\ThinkTree\Tree` 类中。除 `instance()` 为静态方法外，其余方法均需先初始化实例。

## 方法概览

| 方法 | 说明 | 返回 |
| --- | --- | --- |
| `instance()` | 获取单例实例 | `Tree` |
| `init()` | 初始化树型数据 | `Tree` |
| `getChild()` | 获取直属子级 | `array` |
| `getChildren()` | 获取所有子孙节点 | `array` |
| `getChildrenIds()` | 获取所有子孙节点 ID | `array` |
| `getParent()` | 获取直属父级 | `array` |
| `getParents()` | 获取所有父级 | `array` |
| `getParentsIds()` | 获取所有父级 ID | `array` |
| `getCurrentId()` | 获取当前 URL 中的栏目 ID | `int|null` |
| `getTree()` | 生成树形下拉框 HTML | `string` |
| `getTreeUl()` | 生成树形 UL HTML | `string` |
| `getTreeMenu()` | 生成后台菜单 HTML | `string` |
| `getLayuiNav()` | 生成 layui 导航菜单 HTML | `string` |
| `getLayuiMenu()` | 生成 layui 基础菜单 HTML | `string` |
| `getLayuiTree()` | 生成 layui 树组件 HTML | `string` |
| `getLayuiTreeTable()` | 生成 layui 树表组件 HTML | `string` |
| `getLayuiDropdown()` | 生成 layui 下拉菜单 HTML | `string` |
| `getLayuiTimeline()` | 生成 layui 时间线 HTML | `string` |
| `getTreeSpecial()` | 按禁用状态使用不同模板 | `string` |
| `getTreeArray()` | 生成树形数组 | `array` |
| `getTreeList()` | 树形数组转二维数组 | `array` |

::: tip 当前栏目高亮
所有涉及选中状态的方法会自动读取当前请求 URL 中 `id` 参数的数值，并合并到 `$selectedids`，无需手动传入当前栏目 ID。参数名取自配置项 `idname`（默认 `id`），支持路由参数或查询参数，仅数值参与匹配。

```php
// 当前 URL 为 /admin/category?id=3 时，id=3 的节点自动高亮
echo $tree->getLayuiMenu(0);
```

涉及的方法：`getTree()`、`getTreeUl()`、`getTreeMenu()`、`getTreeSpecial()`、`getLayuiNav()`、`getLayuiMenu()`、`getLayuiTree()`、`getLayuiTreeTable()`、`getLayuiDropdown()`。
:::

## 初始化

### instance

```php
public static function instance(array $options = []): Tree
```

获取类的单例实例。首次调用时传入的 `$options` 会用于构造实例，后续调用直接返回已有实例。

### init

```php
public function init(
    array $arr = [],
    ?string $idname = null,
    ?string $pidname = null,
    ?string $title = null,
    ?string $leaf_field = null,
    ?bool $onlyleaf = null,
    ?string $nbsp = null,
    ?array $icon = null
): Tree
```

设置二维数组数据，并可覆盖主键、父级、名称、最终栏目等配置。返回自身以支持链式调用。

| 参数 | 类型 | 说明 |
| --- | --- | --- |
| `$arr` | array | 包含主键、父级字段和业务字段的二维数组。 |
| `$idname` | string\|null | 主键字段名称，默认为配置值。 |
| `$pidname` | string\|null | 父级字段名称，默认为配置值。 |
| `$title` | string\|null | 名称字段名称，默认为配置值。 |
| `$leaf_field` | string\|null | 最终栏目判断字段，默认为配置值。 |
| `$onlyleaf` | bool\|null | 是否只允许选择最终栏目，默认为配置值。 |
| `$nbsp` | string\|null | 空格占位符，默认为配置值。 |
| `$icon` | array\|null | 树型结构修饰符号，默认为配置值。 |

## 查询方法

### getChild

```php
public function getChild($myid): array
```

获取指定节点的直属子级，返回数组的键为子级 `id`。

### getChildren

```php
public function getChildren($myid, bool $withself = false): array
```

递归获取指定节点的所有子孙节点，返回索引数组。`$withself` 为 `true` 时同时包含自身。

### getChildrenIds

```php
public function getChildrenIds($myid, bool $withself = false): array
```

返回 `getChildren()` 结果中所有节点的 `id` 集合。

### getParent

```php
public function getParent($myid): array
```

获取指定节点的直属父级，返回包含一个元素的数组；顶级节点返回空数组。

### getParents

```php
public function getParents($myid, bool $withself = false): array
```

获取指定节点的所有父级，按从根节点到直属父级的顺序返回。`$withself` 为 `true` 时包含自身。

### getParentsIds

```php
public function getParentsIds($myid, bool $withself = false): array
```

返回 `getParents()` 结果中所有节点的 `id` 集合。

## 渲染方法

### getTree

```php
public function getTree(
    $myid,
    string $itemtpl = "<option value=@id @selected @disabled>@spacer@name</option>",
    mixed $selectedids = '',
    mixed $disabledids = '',
    string $itemprefix = '',
    string $toptpl = ''
): string
```

生成树形下拉框 HTML。模板中的 `@字段名` 会被节点数据替换，另提供 `@selected`、`@disabled`、`@spacer` 占位符。

当配置 `onlyleaf` 为 `true` 时，仅最终栏目（叶子节点）可选，包含子级的节点会输出 `disabled`；默认按是否存在子级判断，若配置了 `leaf_field`（如 `is_last`），则优先按该字段判断。

| 参数 | 说明 |
| --- | --- |
| `$myid` | 起始节点 ID，通常为 `0` 表示从顶级开始。 |
| `$itemtpl` | 每一项的 HTML 模板。 |
| `$selectedids` | 选中的 ID，支持数组或逗号分隔字符串。 |
| `$disabledids` | 禁用的 ID，支持数组或逗号分隔字符串。 |
| `$itemprefix` | 缩进前缀，递归时自动处理。 |
| `$toptpl` | 顶级栏目使用的模板，留空则统一使用 `$itemtpl`。 |

### getTreeUl

```php
public function getTreeUl(
    $myid,
    string $itemtpl,
    mixed $selectedids = '',
    mixed $disabledids = '',
    string $wraptag = 'ul',
    string $wrapattr = ''
): string
```

生成嵌套的 UL 列表。模板中通过 `@childlist` 输出子级列表，其余 `@字段名` 会被节点数据替换。

### getTreeMenu

```php
public function getTreeMenu(
    $myid,
    string $itemtpl,
    mixed $selectedids = '',
    mixed $disabledids = '',
    string $wraptag = 'ul',
    string $wrapattr = '',
    int $deeplevel = 0
): string
```

生成后台菜单 HTML。除节点字段外，还提供以下占位符：

| 占位符 | 说明 |
| --- | --- |
| `@childlist` | 子级菜单 HTML。 |
| `@url` | 节点 URL，存在子级时输出 `javascript:;`。 |
| `@addtabs` | 追加 `ref=addtabs` 参数，无 URL 时为空。 |
| `@caret` | 含子级且无 badge 时输出的展开图标。 |
| `@badge` | 节点 `badge` 字段的值。 |
| `@class` | 根据选中、禁用、含子级状态生成的 class。 |

### getLayuiNav

```php
public function getLayuiNav(
    $myid,
    $selectedids = '',
    $disabledids = '',
    $itemtpl = '<a href="@url">@name@badge</a>',
    $wraptag = 'ul',
    $wrapattr = 'class="layui-nav"',
    $deeplevel = 0
): string
```

生成符合 [layui nav](https://layui.dev/docs/2/nav/) 规范的导航菜单 HTML，结构为 `ul.layui-nav > li.layui-nav-item > dl.layui-nav-child > dd`。

- 选中节点：`li` / `dd` 追加 `layui-this`
- 含选中子孙的父级：`li` 追加 `layui-nav-itemed`（默认展开）
- 含子级的节点链接自动输出 `javascript:;`
- 节点 `badge` 字段输出 `span.layui-badge`，值为 `dot` 时输出 `span.layui-badge-dot`
- 节点 `url` 字段经 `think\facade\Route::buildUrl()` 解析；以 `http(s)://`、`/`、`#`、`javascript:` 开头的地址原样输出

| 参数 | 说明 |
| --- | --- |
| `$myid` | 起始节点 ID，通常为 `0` 表示从顶级开始。 |
| `$selectedids` | 选中的 ID，支持数组或逗号分隔字符串。 |
| `$disabledids` | 禁用的 ID，支持数组或逗号分隔字符串，输出 `layui-disabled`。 |
| `$itemtpl` | 菜单项模板，默认 `<a href="@url">@name@badge</a>`。 |
| `$wraptag` | 导航容器标签，默认 `ul`。 |
| `$wrapattr` | 导航容器属性，默认 `class="layui-nav"`；垂直导航可传 `class="layui-nav layui-nav-tree layui-nav-side"`。 |
| `$deeplevel` | 当前层级，递归时内部使用。 |

模板除节点字段对应的 `@字段名` 外，还提供以下占位符：

| 占位符 | 说明 |
| --- | --- |
| `@url` | 处理后的链接地址。 |
| `@badge` | 徽章 HTML，无徽章时为空。 |
| `@selected` | 选中时输出 `layui-this`，否则为空。 |
| `@disabled` | 禁用时输出 `layui-disabled`，否则为空。 |

```php
$data = [
    ['id' => 1, 'pid' => 0, 'title' => '控制台', 'url' => '/admin/index'],
    ['id' => 2, 'pid' => 0, 'title' => '内容管理', 'url' => ''],
    ['id' => 3, 'pid' => 2, 'title' => '文章管理', 'url' => '/admin/article'],
    ['id' => 4, 'pid' => 2, 'title' => '分类管理', 'url' => '/admin/category', 'badge' => 'dot'],
];

$tree = Tree::instance()->init($data);

// 水平导航
echo $tree->getLayuiNav(0, [3]);

// 垂直导航
echo $tree->getLayuiNav(
    0,
    [3],
    [4],
    '<a href="@url">@name@badge</a>',
    'ul',
    'class="layui-nav layui-nav-tree layui-nav-side"'
);
```

输出示例：

```html
<ul class="layui-nav">
  <li class="layui-nav-item"><a href="/admin/index">控制台</a></li>
  <li class="layui-nav-item layui-nav-itemed">
    <a href="javascript:;">内容管理</a>
    <dl class="layui-nav-child">
      <dd class="layui-this"><a href="/admin/article">文章管理</a></dd>
      <dd><a href="/admin/category">分类管理<span class="layui-badge-dot"></span></a></dd>
    </dl>
  </li>
</ul>
```

::: tip 提示
渲染后按 layui 的用法调用 `layui.element.render('nav')` 即可。layui nav 原生样式主要适配两级菜单，更深层级会保留嵌套结构，可能需要自行补充样式。
:::

### getLayuiMenu

```php
public function getLayuiMenu(
    $myid,
    $selectedids = '',
    $disabledids = '',
    $itemtpl = '<a href="@url">@name@badge</a>',
    $wraptag = 'ul',
    $wrapattr = 'class="layui-menu"',
    $deeplevel = 0
): string
```

生成符合 [layui menu](https://layui.dev/docs/2/menu/) 规范的基础菜单 HTML，结构为 `ul.layui-menu > li > div.layui-menu-body-title`。

- 含子级的节点默认渲染为纵向菜单组 `layui-menu-item-group`
- 节点 `menu_type` 为 `parent` 时渲染为横向子菜单面板 `layui-menu-item-parent`
- 选中节点追加 `layui-menu-item-checked`
- 含选中子孙的菜单组自动追加 `layui-menu-item-down` 展开
- 节点 `spread` 为真时默认展开；`allow_spread` 为 `false` 时输出 `isAllowSpread: false`
- 节点 `badge` 字段输出徽章，值为 `dot` 时输出 `layui-badge-dot`
- 节点 `url` 字段经 `think\facade\Route::buildUrl()` 解析，处理规则与 `getLayuiNav()` 一致

| 参数 | 说明 |
| --- | --- |
| `$myid` | 起始节点 ID，通常为 `0` 表示从顶级开始。 |
| `$selectedids` | 选中的 ID，支持数组或逗号分隔字符串。 |
| `$disabledids` | 禁用的 ID，支持数组或逗号分隔字符串，输出 `layui-disabled`。 |
| `$itemtpl` | 菜单标题模板，默认 `<a href="@url">@name@badge</a>`。 |
| `$wraptag` | 菜单容器标签，默认 `ul`。 |
| `$wrapattr` | 菜单容器属性，默认 `class="layui-menu"`；可追加 `layui-menu-lg` 或 `lay-accordion`。 |
| `$deeplevel` | 当前层级，递归时内部使用。 |

模板除节点字段对应的 `@字段名` 外，还提供 `@url`、`@badge`、`@selected`（值 `layui-menu-item-checked`）和 `@disabled`（值 `layui-disabled`）。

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

echo $tree->getLayuiMenu(0, [3]);
```

输出示例：

```html
<ul class="layui-menu">
  <li lay-options="{id: 1}">
    <div class="layui-menu-body-title">
      <a href="/admin/index">控制台<span class="layui-badge">8</span></a>
    </div>
  </li>
  <li class="layui-menu-item-group layui-menu-item-down" lay-options="{id: 2, type: 'group'}">
    <div class="layui-menu-body-title">
      <a href="javascript:;">内容管理</a><i class="layui-icon layui-icon-up"></i>
    </div>
    <ul>
      <li class="layui-menu-item-checked" lay-options="{id: 3}">
        <div class="layui-menu-body-title"><a href="/admin/article">文章管理</a></div>
      </li>
      <li lay-options="{id: 4}">
        <div class="layui-menu-body-title">
          <a href="/admin/category">分类管理<span class="layui-badge-dot"></span></a>
        </div>
      </li>
    </ul>
  </li>
</ul>
```

::: tip 提示
基础菜单建议放在 `layui-panel` 面板容器中，并按 layui menu 文档通过 `dropdown` 组件渲染。
:::

### getLayuiTree

```php
public function getLayuiTree(
    $myid,
    $selectedids = '',
    $disabledids = '',
    $elem = 'layui-tree',
    array $options = []
): string
```

生成 layui [树组件](https://layui.dev/docs/2/tree/) 的容器 `<div>` 及 `layui.tree.render` 初始化脚本。

- 节点自动映射 `title`、`id`、`children`、`spread`、`checked`、`disabled`、`href`
- `spread` 在节点本身设置或含选中子孙时为 `true`
- 节点 `url` / `href` 经 `Route::buildUrl()` 解析后写入 `href`

| 参数 | 说明 |
| --- | --- |
| `$myid` | 起始节点 ID，通常为 `0`。 |
| `$selectedids` | 选中的 ID，支持数组或逗号分隔字符串，映射为 `checked`。 |
| `$disabledids` | 禁用的 ID，支持数组或逗号分隔字符串。 |
| `$elem` | 容器元素 ID，多个实例请使用不同值。 |
| `$options` | 其余 `layui.tree.render` 选项，如 `showCheckbox`、`onlyIconControl`。 |

```php
echo $tree->getLayuiTree(0, [3], [4]);

echo $tree->getLayuiTree(0, '', '', 'category-tree', [
    'showCheckbox'    => true,
    'onlyIconControl' => true,
]);
```

### getLayuiTreeTable

```php
public function getLayuiTreeTable(
    $myid,
    $selectedids = '',
    $disabledids = '',
    $elem = 'layui-tree-table',
    array $options = []
): string
```

生成 layui [树表组件](https://layui.dev/docs/2/treeTable/) 的 `<table>` 容器及 `layui.treeTable.render` 初始化脚本。树表基于 `table` 组件，需要在 `$options` 中提供 `cols` 列配置。

- 数据为嵌套数组，保留节点原始字段并附加 `children`
- 其余选项（分页、工具栏、事件等）与 `table` 组件一致

```php
echo $tree->getLayuiTreeTable(0, '', '', 'category-table', [
    'cols' => [[
        ['field' => 'title', 'title' => '名称', 'minWidth' => 200],
        ['field' => 'id', 'title' => 'ID', 'width' => 80],
    ]],
]);
```

### getLayuiDropdown

```php
public function getLayuiDropdown(
    $myid,
    $text = '下拉菜单',
    $elem = 'layui-dropdown',
    array $options = [],
    $selectedids = '',
    $disabledids = ''
): string
```

生成 layui [下拉菜单](https://layui.dev/docs/2/dropdown/) 的触发按钮及 `layui.dropdown.render` 初始化脚本。

- 含子级的节点默认输出 `type: 'group'`
- 节点 `menu_type` 为 `parent` 时输出 `type: 'parent'`
- 徽章写入节点的 `templet`，`url` / `href` 映射为 `href`，`target` 字段原样保留

| 参数 | 说明 |
| --- | --- |
| `$myid` | 起始节点 ID，通常为 `0`。 |
| `$text` | 触发按钮文字。 |
| `$elem` | 触发元素 ID。 |
| `$options` | 其余 `layui.dropdown.render` 选项，如 `trigger`、`align`。 |
| `$selectedids` | 选中的 ID，支持数组或逗号分隔字符串。 |
| `$disabledids` | 禁用的 ID，支持数组或逗号分隔字符串。 |

```php
echo $tree->getLayuiDropdown(0, '更多操作', 'category-dropdown');

echo $tree->getLayuiDropdown(0, '更多操作', 'category-dropdown', [
    'trigger' => 'hover',
]);
```

### getLayuiTimeline

```php
public function getLayuiTimeline(
    array $data = [],
    $title = 'title',
    $content = 'content',
    $icon = 'icon',
    $wrapattr = 'class="layui-timeline"'
): string
```

生成 layui [时间线](https://layui.dev/docs/2/timeline/) 的纯静态 HTML 结构。

| 参数 | 说明 |
| --- | --- |
| `$data` | 时间线数据数组。 |
| `$title` | 标题字段名，输出 `h3.layui-timeline-title`。 |
| `$content` | 内容字段名，支持 HTML。 |
| `$icon` | 图标字段名，值为 layui 图标类名，如 `layui-icon-face-smile`。 |
| `$wrapattr` | 容器属性，默认 `class="layui-timeline"`。 |

```php
echo $tree->getLayuiTimeline([
    ['title' => '8月18日', 'content' => '<p>版本发布</p>'],
    ['title' => '8月16日', 'content' => '<p>组件更新</p>', 'icon' => 'layui-icon-face-smile'],
]);
```

输出结构：

```html
<div class="layui-timeline">
  <div class="layui-timeline-item">
    <i class="layui-icon layui-timeline-axis"></i>
    <div class="layui-timeline-content layui-text">
      <h3 class="layui-timeline-title">8月18日</h3>
      <p>版本发布</p>
    </div>
  </div>
</div>
```

### getTreeSpecial

```php
public function getTreeSpecial(
    $myid,
    string $itemtpl1,
    string $itemtpl2,
    mixed $selectedids = 0,
    mixed $disabledids = 0,
    string $itemprefix = ''
): string
```

根据节点是否禁用，分别使用 `$itemtpl1`（正常）和 `$itemtpl2`（禁用）模板输出。

## 数组方法

### getTreeArray

```php
public function getTreeArray($myid, string $itemprefix = ''): array
```

生成树形数组。每个节点会附加 `spacer` 缩进前缀和 `childlist` 子级数组。

### getTreeList

```php
public function getTreeList(array $data = [], ?string $field = null): array
```

将 `getTreeArray()` 的嵌套结果展开为二维数组。`$field` 指定的字段会拼接 `spacer` 前缀，并附加 `haschild` 标记；留空时使用配置的名称字段（默认为 `title`，也可以是 `name`）。

## 模板占位符

渲染方法使用 `strtr()` 替换占位符，节点数组中的每个键都会生成对应的 `@键名`。例如节点包含 `title` 字段时可直接使用 `@title`；同时配置的名称字段始终可通过 `@name` 输出。

| 占位符 | 可用方法 | 说明 |
| --- | --- | --- |
| `@id` | 全部渲染方法 | 节点 ID。 |
| `@pid` | 全部渲染方法 | 父级 ID（字段名取决于 `pidname`）。 |
| `@name` | 全部渲染方法 | 节点名称，指向配置的名称字段（默认 `title`）。 |
| `@selected` | getTree / getTreeUl | 选中状态标记。 |
| `@disabled` | getTree / getTreeUl | 禁用状态标记。 |
| `@spacer` | getTree / getTreeSpecial | 树形缩进符号。 |
| `@childlist` | getTreeUl / getTreeMenu | 子级 HTML 列表。 |

::: warning 注意
`getTreeMenu()` 使用 `think\facade\Route::buildUrl()` 生成链接，因此需要运行在 ThinkPHP 环境中。
:::
