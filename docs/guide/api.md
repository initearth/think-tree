# API 参考

核心类为 `InitEarth\ThinkTree\Tree`；除 `instance()` 外均为实例方法。所有方法使用 PHP 8.4 严格类型，并通过按父级索引实现 O(1) 子节点定位。

## 方法概览

| 方法 | 说明 | 返回 |
| --- | --- | --- |
| `instance(TreeConfig\|array $config = []): static` | 获取单例 | `static` |
| `getConfig(): TreeConfig` | 获取不可变配置对象 | `TreeConfig` |
| `toResponse(): TreeResponse` | 获取统一响应封装 | `TreeResponse` |
| `init(array $arr = [], ...): Tree` | 设置数据并重建索引 | `Tree` |
| `getLayuiConfig(string $module, ?string $key = null, mixed $default = null): mixed` | 读取 layui 模块配置 | `mixed` |
| `getChild(int\|string $myid): array` | 直属子级，键为子级 ID | `array` |
| `getChildren(int\|string $myid, bool $withself = false): array` | 所有子孙节点 | `array` |
| `getChildrenIds(int\|string $myid, bool $withself = false): array` | 所有子孙 ID | `array` |
| `getParent(int\|string $myid): array` | 直属父级 | `array` |
| `getParents(int\|string $myid, bool $withself = false): array` | 从根到父级的路径 | `array` |
| `getParentsIds(int\|string $myid, bool $withself = false): array` | 父级路径 ID | `array` |
| `getCurrentId(): ?int` | 当前请求中的栏目 ID | `int\|null` |
| `getTree(...): string` | 树形下拉 `<option>` | `string` |
| `getTreeUl(...): string` | 嵌套 `ul` 列表 | `string` |
| `getTreeMenu(...): string` | 后台菜单 HTML | `string` |
| `getTreeSpecial(...): string` | 按禁用状态使用不同模板 | `string` |
| `getTreeArray(int\|string $myid, string $itemprefix = ''): array` | 树形数组 | `array` |
| `getTreeList(array $data = [], ?string $field = null): array` | 展开为扁平缩进数组 | `array` |
| `getLayuiNav(...)` | layui 导航三态输出 | `array\|string\|JsonResponse` |
| `getLayuiMenu(...)` | layui 基础菜单三态输出 | `array\|string\|JsonResponse` |
| `getLayuiSelect(...)` | 树形下拉三态输出 | `array\|string\|JsonResponse` |
| `getLayuiTree(...)` | layui 树三态输出 | `array\|string\|JsonResponse` |
| `getLayuiTreeTable(...)` | layui 树表三态输出 | `array\|string\|JsonResponse` |
| `getLayuiDropdown(...)` | layui 下拉菜单三态输出 | `array\|string\|JsonResponse` |

::: tip 当前栏目自动高亮
所有涉及选中状态的方法会自动读取请求中 `idname` 对应的数值参数（默认 `id`，支持路由参数与查询参数），并合并到 `$selectedids`，无需手动传入当前栏目 ID。仅数值参与匹配。

```php
// 当前 URL 为 /admin/category?id=3 时，id=3 自动高亮
echo $tree->getLayuiNav(0);
```
:::

## 初始化与配置

### instance / getConfig

```php
public static function instance(TreeConfig|array $config = []): static
public function getConfig(): TreeConfig
```

`instance()` 返回单例，仅首次调用传入的 `$config` 生效。`getConfig()` 返回当前生效的不可变 `TreeConfig`；在容器中也可直接注入 `TreeConfig::class` 或 `Tree::class`。

### toResponse

```php
public function toResponse(): TreeResponse
```

复用当前树数据与配置，返回 `InitEarth\ThinkTree\Response\TreeResponse`。若容器未注册 `Initearth\ThinkResponse\Service`，抛出 `LogicException`。

| TreeResponse 方法 | 说明 |
| --- | --- |
| `success(mixed $data, string $message = '', BackedEnum\|int $code = 200, array $headers = [], array $options = []): JsonResponse` | 任意数据的统一成功响应 |
| `tree(int\|string $myid = 0, string $message = '', ...): JsonResponse` | 树形数组（`getTreeArray`） |
| `list(int\|string $myid = 0, ?string $field = null, string $message = '', ...): JsonResponse` | 扁平缩进列表（`getTreeList`） |
| `select(int\|string $myid = 0, mixed $selectedids = '', mixed $disabledids = '', ?string $scene = null, string $message = '', ...): JsonResponse` | 下拉选项 HTML，位于 `data.html` |
| `layui(string $component, int\|string $myid = 0, mixed $selectedids = '', mixed $disabledids = '', string $message = '', ...): JsonResponse` | `tree` / `treeTable` / `dropdown` 返回节点数据；`nav` / `menu` 返回 `data.html` |

`layui()` 遇到未知组件名抛出 `InvalidArgumentException`。上述方法均将 `message`、`code`、`headers`、`options` 原样透传给 `Initearth\ThinkResponse\Response::success()`，返回 `Initearth\ThinkResponse\http\JsonResponse`。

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

设置二维数组数据，重建按父级索引，并可按顺序覆盖字段配置；返回自身以支持链式调用。

| 参数 | 类型 | 说明 |
| --- | --- | --- |
| `$arr` | array | 包含主键、父级字段与业务字段的二维数组 |
| `$idname` | string\|null | 主键字段名，默认取配置 |
| `$pidname` | string\|null | 父级字段名，默认取配置 |
| `$title` | string\|null | 名称字段名，默认取配置 |
| `$leaf_field` | string\|null | 最终栏目判断字段，默认取配置 |
| `$onlyleaf` | bool\|null | 是否只允许选择最终栏目，默认取配置 |
| `$nbsp` | string\|null | 缩进空格占位符，默认取配置 |
| `$icon` | array\|null | 竖线、分支、末枝修饰符，默认取配置 |

### getLayuiConfig

```php
public function getLayuiConfig(string $module, ?string $key = null, mixed $default = null): mixed
```

读取 layui 模块配置。`$module` 支持 `nav`、`menu`、`tree`、`tree_table`、`dropdown`、`select`；`$key` 为空时返回整个模块配置。

```php
$itemtpl = $tree->getLayuiConfig('nav', 'itemtpl', '<a href="@url">@name@badge</a>');
```

## 查询方法

| 方法 | 说明 |
| --- | --- |
| `getChild(int\|string $myid): array` | 直属子级，键为子级 ID |
| `getChildren(int\|string $myid, bool $withself = false): array` | 深度优先递归获取所有子孙节点；`$withself` 包含自身 |
| `getChildrenIds(int\|string $myid, bool $withself = false): array` | 所有子孙节点 ID |
| `getParent(int\|string $myid): array` | 直属父级；顶级节点返回空数组 |
| `getParents(int\|string $myid, bool $withself = false): array` | 从根节点到直属父级的路径 |
| `getParentsIds(int\|string $myid, bool $withself = false): array` | 父级路径的 ID 集合 |
| `getCurrentId(): ?int` | 从当前请求读取 `idname` 对应参数的数值，非数值返回 `null` |

所有遍历均带循环引用保护，遇到环路会跳过重复节点。

## 通用渲染方法

### getTree

```php
public function getTree(
    int|string $myid,
    string $itemtpl = '<option value=@id @selected @disabled>@spacer@name</option>',
    mixed $selectedids = '',
    mixed $disabledids = '',
    string $itemprefix = '',
    string $toptpl = ''
): string
```

生成树形下拉框 HTML。

| 参数 | 说明 |
| --- | --- |
| `$myid` | 起始节点 ID，通常为 `0` |
| `$itemtpl` | 子级项模板 |
| `$selectedids` | 选中 ID，支持数组或逗号分隔字符串 |
| `$disabledids` | 禁用 ID，支持数组或逗号分隔字符串 |
| `$itemprefix` | 缩进前缀，递归时自动处理 |
| `$toptpl` | 顶级项模板，留空则统一使用 `$itemtpl` |

`onlyleaf = true` 时仅最终栏目可选，非最终栏目输出 `disabled`；默认按是否存在子级判断，配置 `leaf_field` 后优先读取该字段。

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

生成嵌套列表 HTML，模板中通过 `@childlist` 输出子级列表。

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

生成后台菜单 HTML，除节点字段外还提供：

| 占位符 | 说明 |
| --- | --- |
| `@childlist` | 子级菜单 HTML |
| `@url` | 由 `Route::buildUrl()` 解析的地址；含子级时输出 `javascript:;` |
| `@addtabs` | 在解析后的 URL 上追加 `ref=addtabs` |
| `@caret` | 含子级且无 `badge` 时的展开图标 |
| `@badge` | 节点 `badge` 字段值 |
| `@class` | 按选中、禁用、含子级状态生成的 class |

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

按节点是否禁用分别使用 `$itemtpl1`（正常）和 `$itemtpl2`（禁用）模板输出。

### getTreeArray / getTreeList

```php
public function getTreeArray(int|string $myid, string $itemprefix = ''): array
public function getTreeList(array $data = [], ?string $field = null): array
```

`getTreeArray()` 生成树形数组，每个节点附加 `spacer` 缩进前缀和 `childlist` 子级数组。`getTreeList()` 将其展开为二维数组，`$field` 指定的字段会拼接 `spacer` 并附加 `haschild` 标记；留空时使用配置的名称字段。

## layui 组件三态输出

六个 `getLayui*()` 方法最后一个参数为 `OutputMode|string $mode`：

| 模式 | 返回 | 说明 |
| --- | --- | --- |
| `OutputMode::Json` / `'json'` | `array` | 符合 layui 规范的 JSON 结构 |
| `OutputMode::Html` / `'html'` | `string` | 符合 layui 规范的完整 HTML（容器、循环项、必要脚本） |
| `OutputMode::Response` / `'response'` | `JsonResponse` | think-response 统一响应，`data` 为 JSON 结构 |

默认模式：`tree`、`treeTable`、`dropdown` 为 `Json`；`nav`、`menu`、`select` 为 `Html`。`Response` 模式由 `Component::emit()` 调用 `$tree->toResponse()->success($json(), ...)` 生成，`data` 与 `Json` 模式一致。嵌入 `<script>` 的 JSON 使用 `JSON_HEX_*` 转义，防止节点内容闭合标签。

```php
use InitEarth\ThinkTree\Layui\OutputMode;

$data     = $tree->getLayuiTree(0, [3], '', OutputMode::Json);
$html     = $tree->getLayuiTree(0, [3], '', OutputMode::Html);
$response = $tree->getLayuiTree(0, [3], '', OutputMode::Response);
```

::: warning 位置参数顺序
`nav` / `menu` / `select` 在 `$mode` 之前还有额外参数，使用位置参数时需按完整签名传参，或改用命名参数 `mode:`：

```php
$html = $tree->getLayuiSelect(0, [3], '', 'index', OutputMode::Html);
$html = $tree->getLayuiNav(0, [3], '', '', 0, OutputMode::Html);
$html = $tree->getLayuiMenu(0, [3], '', '', 0, mode: OutputMode::Html);
```
:::

### getLayuiNav

```php
public function getLayuiNav(
    int|string $myid,
    mixed $selectedids = '',
    mixed $disabledids = '',
    string $itemtpl = '',
    int $deeplevel = 0,
    OutputMode|string $mode = OutputMode::Html
): array|string|JsonResponse
```

输出 layui [导航菜单](https://layui.dev/docs/2/nav/) 三种结构：

- `Json`：归一化嵌套节点数组（含 `title`、`id`、`href`、`checked`、`disabled`、`spread`、`children` 与原字段）
- `Html`：`ul.layui-nav` 容器 + `<li>` / `<dd>` 循环项 + `layui.element.render('nav', filter)` 脚本；配置 `nav.tree = true` 时追加 `layui-nav-tree`
- `Response`：`data` 为上述 `Json` 结构

选中节点追加 `layui-this`，含选中子孙的父级追加 `layui-nav-itemed`；含子级或禁用节点链接输出 `javascript:;`；`badge` 输出 `layui-badge` 或 `layui-badge-dot`；`url` 经 `Route::buildUrl()` 解析。模板占位符除节点字段外还提供 `@url`、`@badge`、`@selected`、`@disabled`。

### getLayuiMenu

```php
public function getLayuiMenu(
    int|string $myid,
    mixed $selectedids = '',
    mixed $disabledids = '',
    string $itemtpl = '',
    int $deeplevel = 0,
    OutputMode|string $mode = OutputMode::Html
): array|string|JsonResponse
```

输出 layui [基础菜单](https://layui.dev/docs/2/menu/) 三种结构：

- `Json`：含 `type`（`group` / `parent`）、`templet`、`children` 的嵌套节点数组
- `Html`：`ul.layui-menu` 容器 + `<li>` 循环项 + `layui.use("dropdown")` 脚本；配置 `menu.size = 'lg'` 追加 `layui-menu-lg`，`menu.accordion = true` 输出 `lay-accordion`
- `Response`：`data` 为上述 `Json` 结构

节点 `menu_type = 'parent'` 渲染为横向子菜单面板 `layui-menu-item-parent`，其余含子级节点为 `layui-menu-item-group`；选中追加 `layui-menu-item-checked`，含选中子孙追加 `layui-menu-item-down`；`allow_spread = false` 输出 `isAllowSpread: false`。模板占位符同 `getLayuiNav()`。

### getLayuiSelect

```php
public function getLayuiSelect(
    int|string $myid,
    mixed $selectedids = '',
    mixed $disabledids = '',
    ?string $scene = null,
    OutputMode|string $mode = OutputMode::Html
): array|string|JsonResponse
```

输出树形下拉三种结构，并按当前操作套用 `select.leaf_field`（默认 `is_last`）规则：

- `Json`：`{value, title, selected, disabled, children}` 层级选项数组
- `Html`：完整 `<select>` + 带缩进 `<option>`；容器属性由 `select.id` / `name` / `class` / `filter` 配置
- `Response`：`data` 为上述 `Json` 结构

场景规则：`index` 禁用 `is_last = 0`（只能选最终栏目）；`add` / `edit` / `create` / `update` 禁用 `is_last = 1`（只能选非最终栏目）。`$scene` 可显式传 `'index'` 或 `'form'`，留空时从当前请求 action 推断，CLI 按 `index` 处理。

### getLayuiTree

```php
public function getLayuiTree(
    int|string $myid,
    mixed $selectedids = '',
    mixed $disabledids = '',
    OutputMode|string $mode = OutputMode::Json
): array|string|JsonResponse
```

输出 layui [树组件](https://layui.dev/docs/2/tree/) 三种结构：

- `Json`：嵌套节点数组，映射 `title`、`id`、`children`、`spread`、`checked`、`disabled`、`href`；节点自身 `checked` / `disabled` 与参数集合合并
- `Html`：`div.layui-tree-container` + `layui.tree.render()` 脚本；`tree` 模块下的 `showCheckbox`、`showLine`、`accordion`、`onlyIconControl`、`isJump`、`edit` 等选项透传给渲染函数
- `Response`：`data` 为上述 `Json` 结构

### getLayuiTreeTable

```php
public function getLayuiTreeTable(
    int|string $myid,
    mixed $selectedids = '',
    mixed $disabledids = '',
    OutputMode|string $mode = OutputMode::Json
): array|string|JsonResponse
```

输出 layui [树表组件](https://layui.dev/docs/2/treeTable/) 三种结构：

- `Json`：保留节点原始字段并附加 `children` 的嵌套数组
- `Html`：`<table>` 容器 + `layui.treeTable.render()` 脚本；默认列为名称与 ID，可通过 `tree_table.cols` 覆盖
- `Response`：`data` 为上述 `Json` 结构

### getLayuiDropdown

```php
public function getLayuiDropdown(
    int|string $myid,
    mixed $selectedids = '',
    mixed $disabledids = '',
    OutputMode|string $mode = OutputMode::Json
): array|string|JsonResponse
```

输出 layui [下拉菜单](https://layui.dev/docs/2/dropdown/) 三种结构：

- `Json`：嵌套节点数组，含子级时输出 `type: 'group'`（`menu_type = 'parent'` 输出 `parent`）；`badge` 写入 `templet`，`url` / `href` 映射为 `href`
- `Html`：触发 `<button>` + `layui.dropdown.render()` 脚本；按钮文案由 `dropdown.text` 配置，默认 `菜单`
- `Response`：`data` 为上述 `Json` 结构

## 模板占位符

渲染方法使用 `strtr()` 替换占位符：节点数组中的每个键都会生成 `@键名`，配置的名称字段始终可通过 `@name` 访问。

| 占位符 | 可用方法 | 说明 |
| --- | --- | --- |
| `@id` | 全部渲染方法 | 节点 ID（字段名取决于 `idname`） |
| `@pid` | 全部渲染方法 | 父级 ID（字段名取决于 `pidname`） |
| `@name` | 全部渲染方法 | 名称字段别名 |
| `@selected` | getTree / getTreeUl / getLayuiNav / getLayuiMenu | 选中状态标记或 class |
| `@disabled` | getTree / getTreeUl / getLayuiNav / getLayuiMenu | 禁用状态标记或 class |
| `@spacer` | getTree / getTreeSpecial | 树形缩进符号 |
| `@childlist` | getTreeUl / getTreeMenu | 子级 HTML 列表 |

::: tip 链接解析
链接统一使用 `think\facade\Route::buildUrl()` 处理；以 `http(s)://`、`/`、`#`、`javascript:` 开头的地址原样输出。脱离 ThinkPHP 容器时直接使用原始地址，不会抛异常。
:::
