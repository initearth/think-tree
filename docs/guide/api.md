# API 参考

所有方法均位于 `InitEarth\ThinkTree\Tree` 类中。除 `instance()` 为静态方法外，其余方法均需先初始化实例。

## 方法概览

| 方法 | 说明 | 返回 |
| --- | --- | --- |
| `instance()` | 获取单例实例 | `static` |
| `getConfig()` | 获取不可变配置对象 | `TreeConfig` |
| `toResponse()` | 获取统一响应封装 | `TreeResponse` |
| `init()` | 初始化树型数据 | `Tree` |
| `getChild()` | 获取直属子级 | `array` |
| `getChildren()` | 获取所有子孙节点 | `array` |
| `getChildrenIds()` | 获取所有子孙节点 ID | `array` |
| `getParent()` | 获取直属父级 | `array` |
| `getParents()` | 获取所有父级 | `array` |
| `getParentsIds()` | 获取所有父级 ID | `array` |
| `getCurrentId()` | 获取当前 URL 中的栏目 ID | `int|null` |
| `getLayuiConfig()` | 获取 layui 模块配置 | `mixed` |
| `getTree()` | 生成树形下拉框 HTML | `string` |
| `getTreeUl()` | 生成树形 UL HTML | `string` |
| `getTreeMenu()` | 生成后台菜单 HTML | `string` |
| `getLayuiNav()` | 生成 layui 导航菜单循环项 HTML | `string` |
| `getLayuiMenu()` | 生成 layui 基础菜单循环项 HTML | `string` |
| `getLayuiTree()` | 生成 layui 树组件数据 | `array` |
| `getLayuiTreeTable()` | 生成 layui 树表组件数据 | `array` |
| `getLayuiSelect()` | 生成带 is_last 选中规则的树形下拉 HTML | `string` |
| `getLayuiDropdown()` | 生成 layui 下拉菜单数据 | `array` |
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
public static function instance(TreeConfig|array $config = []): static
```

获取类的单例实例。首次调用时传入的 `$config` 会用于构造实例，后续调用直接返回已有实例。

```php
public function getConfig(): TreeConfig
```

返回当前生效的不可变配置对象；也可通过容器直接注入 `InitEarth\ThinkTree\Config\TreeConfig`。

### toResponse

```php
public function toResponse(): TreeResponse
```

获取复用当前数据与配置的统一响应封装。宿主需安装并注册 `initearth/think-response ^9.0` 服务，否则抛出 `LogicException`。

| TreeResponse 方法 | 说明 |
| --- | --- |
| `success(mixed $data, string $message = '', BackedEnum\|int $code = 200, array $headers = [], array $options = [])` | 任意数据的统一成功响应 |
| `tree(int\|string $myid = 0, ...)` | 树形数组响应（`getTreeArray`） |
| `list(int\|string $myid = 0, ?string $field = null, ...)` | 扁平缩进列表响应（`getTreeList`） |
| `select(int\|string $myid = 0, mixed $selectedids = '', mixed $disabledids = '', ?string $scene = null, ...)` | 场景化树形下拉选项响应（`data.html`） |
| `layui(string $component, int\|string $myid = 0, mixed $selectedids = '', mixed $disabledids = '', ...)` | `tree` / `treeTable` / `dropdown` 数据响应；`nav` / `menu` 返回 `data.html` |

所有方法均支持 `message`、`code`、`headers`、`options` 参数并透传给 `Initearth\ThinkResponse\Response::success()`，返回 `Initearth\ThinkResponse\http\JsonResponse`。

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

### getLayuiConfig

```php
public function getLayuiConfig(string $module, ?string $key = null, mixed $default = null): mixed
```

读取 layui 模块配置。`$module` 支持 `nav`、`menu`、`tree`、`tree_table`、`dropdown`、`select`；`$key` 为空时返回整个模块配置。

```php
$itemtpl = $tree->getLayuiConfig('nav', 'itemtpl', '<a href="@url">@name@badge</a>');
```

## 查询方法

### getChild

```php
public function getChild(int|string $myid): array
```

获取指定节点的直属子级，返回数组的键为子级 `id`。

### getChildren

```php
public function getChildren(int|string $myid, bool $withself = false): array
```

递归获取指定节点的所有子孙节点，返回索引数组。`$withself` 为 `true` 时同时包含自身。

### getChildrenIds

```php
public function getChildrenIds(int|string $myid, bool $withself = false): array
```

返回 `getChildren()` 结果中所有节点的 `id` 集合。

### getParent

```php
public function getParent(int|string $myid): array
```

获取指定节点的直属父级，返回包含一个元素的数组；顶级节点返回空数组。

### getParents

```php
public function getParents(int|string $myid, bool $withself = false): array
```

获取指定节点的所有父级，按从根节点到直属父级的顺序返回。`$withself` 为 `true` 时包含自身。

### getParentsIds

```php
public function getParentsIds(int|string $myid, bool $withself = false): array
```

返回 `getParents()` 结果中所有节点的 `id` 集合。

### getCurrentId

```php
public function getCurrentId(): ?int
```

从当前请求 URL 的路由或查询参数中读取 `id`（字段名取自 `idname` 配置）。仅当值为数值时返回整数，否则返回 `null`。所有渲染方法会自动将该 ID 合并到选中集合，实现当前栏目高亮。

## 渲染方法

### layui 组件输出模式

`getLayuiNav()`、`getLayuiMenu()`、`getLayuiSelect()`、`getLayuiTree()`、`getLayuiTreeTable()`、`getLayuiDropdown()` 均通过最后一个参数 `$mode`（`InitEarth\ThinkTree\Layui\OutputMode|string`）支持三种输出：

| 模式 | 返回值 | 说明 |
| --- | --- | --- |
| `OutputMode::Json` / `'json'` | `array` | 符合 layui 规范的数据结构（tree/treeTable/dropdown 为嵌套节点，select 为层级选项，nav/menu 为归一化节点） |
| `OutputMode::Html` / `'html'` | `string` | 符合 layui 规范的完整 HTML（容器、循环项及必要的 `layui.use(...).render(...)` 脚本） |
| `OutputMode::Response` / `'response'` | `Initearth\ThinkResponse\http\JsonResponse` | 经 think-response 渲染的统一响应，`data` 对应 JSON 结构 |

各方法默认模式：`tree`、`treeTable`、`dropdown` 为 `Json`；`nav`、`menu`、`select` 为 `Html`。脚本内 JSON 使用 `JSON_HEX_*` 转义，防止节点内容破坏 `<script>` 标签。

```php
use InitEarth\ThinkTree\Layui\OutputMode;

$data     = $tree->getLayuiTree(0, [3], '', OutputMode::Json);
$html     = $tree->getLayuiTree(0, [3], '', OutputMode::Html);
$response = $tree->getLayuiTree(0, [3], '', OutputMode::Response);
```

### getTree

```php
public function getTree(
    int|string $myid,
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
    int|string $myid,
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
    int|string $myid,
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
| `@addtabs` | 在解析后的 URL 上追加 `ref=addtabs` 参数，无有效 URL 时为空。 |
| `@caret` | 含子级且无 badge 时输出的展开图标。 |
| `@badge` | 节点 `badge` 字段的值。 |
| `@class` | 根据选中、禁用、含子级状态生成的 class。 |

### getLayuiNav

```php
public function getLayuiNav(
    int|string $myid,
    $selectedids = '',
    $disabledids = '',
    $itemtpl = '',
    $deeplevel = 0,
    OutputMode|string $mode = OutputMode::Html
): array|string|JsonResponse
```

输出 layui [导航菜单](https://layui.dev/docs/2/nav/) 的三种结构。默认输出完整 `<ul class="layui-nav">` 容器、循环项 `<li>` / `<dd>` 与 `element.render('nav')` 脚本；`OutputMode::Json` 返回归一化节点数组；`OutputMode::Response` 返回 think-response 统一响应（`data` 为 JSON 结构）。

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
| `$itemtpl` | 菜单项模板，默认读取配置 `layuinav.itemtpl`。 |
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
?>

<?= $tree->getLayuiNav(0, [3]) ?>
```

输出示例：

```html
<li class="layui-nav-item"><a href="/admin/index">控制台</a></li>
<li class="layui-nav-item layui-nav-itemed">
  <a href="javascript:;">内容管理</a>
  <dl class="layui-nav-child">
    <dd class="layui-this"><a href="/admin/article">文章管理</a></dd>
    <dd><a href="/admin/category">分类管理<span class="layui-badge-dot"></span></a></dd>
  </dl>
</li>
```

::: tip 提示
渲染后按 layui 的用法调用 `layui.element.render('nav')` 即可。layui nav 原生样式主要适配两级菜单，更深层级会保留嵌套结构，可能需要自行补充样式。
:::

### getLayuiMenu

```php
public function getLayuiMenu(
    int|string $myid,
    $selectedids = '',
    $disabledids = '',
    $itemtpl = '',
    $deeplevel = 0,
    OutputMode|string $mode = OutputMode::Html
): array|string|JsonResponse
```

输出 layui [基础菜单](https://layui.dev/docs/2/menu/) 的三种结构。默认输出完整 `<ul class="layui-menu">` 容器与循环项 `<li>`；`OutputMode::Json` 返回含 `type`、`templet`、`children` 的节点数组；`OutputMode::Response` 返回统一响应。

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
| `$itemtpl` | 菜单标题模板，默认读取配置 `layuimenu.itemtpl`。 |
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
?>

<div class="layui-panel" style="width: 260px;">
    <?= $tree->getLayuiMenu(0, [3]) ?>
</div>
```

输出示例：

```html
<li lay-options="{&quot;id&quot;:1}">
  <div class="layui-menu-body-title">
    <a href="/admin/index">控制台<span class="layui-badge">8</span></a>
  </div>
</li>
<li class="layui-menu-item-group layui-menu-item-down" lay-options="{&quot;id&quot;:2,&quot;type&quot;:&quot;group&quot;}">
  <div class="layui-menu-body-title">
    <a href="javascript:;">内容管理</a><i class="layui-icon layui-icon-up"></i>
  </div>
  <ul>
    <li class="layui-menu-item-checked" lay-options="{&quot;id&quot;:3}">
      <div class="layui-menu-body-title"><a href="/admin/article">文章管理</a></div>
    </li>
    <li lay-options="{&quot;id&quot;:4}">
      <div class="layui-menu-body-title">
        <a href="/admin/category">分类管理<span class="layui-badge-dot"></span></a>
      </div>
    </li>
  </ul>
</li>
```

::: tip 提示
外层容器可追加 `layui-menu-lg` 或 `lay-accordion`，并按 layui menu 文档渲染。
:::

### getLayuiTree

```php
public function getLayuiTree(
    int|string $myid,
    $selectedids = '',
    $disabledids = '',
    OutputMode|string $mode = OutputMode::Json
): array|string|JsonResponse
```

输出 layui [树组件](https://layui.dev/docs/2/tree/) 的三种结构。默认返回嵌套节点数组；`OutputMode::Html` 输出容器 `<div>` 与 `layui.tree.render` 脚本；`OutputMode::Response` 返回统一响应。

- 节点自动映射 `title`、`id`、`children`、`spread`、`checked`、`disabled`、`href`
- 节点数据中的 `checked`、`disabled` 字段会被保留，并与 `$selectedids`、`$disabledids` 合并
- `spread` 在节点本身设置、节点被选中或含选中子孙时为 `true`
- 节点 `url` / `href` 经 `Route::buildUrl()` 解析后写入 `href`

| 参数 | 说明 |
| --- | --- |
| `$myid` | 起始节点 ID，通常为 `0`。 |
| `$selectedids` | 选中的 ID，支持数组或逗号分隔字符串，映射为 `checked`；与节点自身的 `checked` 字段合并。 |
| `$disabledids` | 禁用的 ID，支持数组或逗号分隔字符串，映射为 `disabled`；与节点自身的 `disabled` 字段合并。 |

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

### getLayuiTreeTable

```php
public function getLayuiTreeTable(
    int|string $myid,
    $selectedids = '',
    $disabledids = '',
    OutputMode|string $mode = OutputMode::Json
): array|string|JsonResponse
```

输出 layui [树表组件](https://layui.dev/docs/2/treeTable/) 的三种结构。默认返回嵌套节点数组；`OutputMode::Html` 输出 `<table>` 容器、默认 `cols` 与 `layui.treeTable.render` 脚本；`OutputMode::Response` 返回统一响应。

- 数据为嵌套数组，保留节点原始字段并附加 `children`
- 其余选项（分页、工具栏、事件等）与 `table` 组件一致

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

### getLayuiSelect

```php
public function getLayuiSelect(
    int|string $myid,
    $selectedids = '',
    $disabledids = '',
    $scene = null,
    OutputMode|string $mode = OutputMode::Html
): array|string|JsonResponse
```

输出树形下拉的三种结构，并按当前操作自动套用 `is_last` 选中规则。默认输出完整 `<select>` 与带缩进的 `<option>` HTML；`OutputMode::Json` 返回 `{value, title, selected, disabled, children}` 层级选项数组；`OutputMode::Response` 返回统一响应。

- `index`：禁用 `is_last = 0`，只允许选择最终栏目
- `add` / `edit`：禁用 `is_last = 1`，只允许选择非最终栏目

第四个参数可显式传 `'index'` 或 `'form'`，留空时从当前请求的 action 推断；CLI 环境按 `index` 处理。

```php
echo $tree->getLayuiSelect(0); // 配置 select.name 后自动输出 name 属性
```

### getLayuiDropdown

```php
public function getLayuiDropdown(
    int|string $myid,
    $selectedids = '',
    $disabledids = '',
    OutputMode|string $mode = OutputMode::Json
): array|string|JsonResponse
```

输出 layui [下拉菜单](https://layui.dev/docs/2/dropdown/) 的三种结构。默认返回嵌套节点数组；`OutputMode::Html` 输出触发按钮与 `layui.dropdown.render` 脚本；`OutputMode::Response` 返回统一响应。

- 含子级的节点默认输出 `type: 'group'`
- 节点 `menu_type` 为 `parent` 时输出 `type: 'parent'`
- 徽章写入节点的 `templet`，`url` / `href` 映射为 `href`，`target` 字段原样保留

| 参数 | 说明 |
| --- | --- |
| `$myid` | 起始节点 ID，通常为 `0`。 |
| `$selectedids` | 选中的 ID，支持数组或逗号分隔字符串。 |
| `$disabledids` | 禁用的 ID，支持数组或逗号分隔字符串。 |

```php
$data = $tree->getLayuiDropdown(0);

layui.dropdown.render({
    elem: '#category-dropdown',
    data: <?= json_encode($data, JSON_UNESCAPED_UNICODE) ?>
});
```

### getTreeSpecial

```php
public function getTreeSpecial(
    int|string $myid,
    string $itemtpl1,
    string $itemtpl2,
    mixed $selectedids = '',
    mixed $disabledids = '',
    string $itemprefix = ''
): string
```

根据节点是否禁用，分别使用 `$itemtpl1`（正常）和 `$itemtpl2`（禁用）模板输出。

## 数组方法

### getTreeArray

```php
public function getTreeArray(int|string $myid, string $itemprefix = ''): array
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

::: tip 提示
链接解析统一使用 `think\facade\Route::buildUrl()`；已注册 `TreeConfig` 的应用会自动生效，脱离 ThinkPHP 容器时则直接使用原始路由地址，不会抛异常。
:::
