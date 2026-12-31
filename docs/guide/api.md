# API 参考

核心类为 `InitEarth\ThinkTree\Tree`；除 `instance()` 外均为实例方法。所有方法使用 PHP 8.4 严格类型，并通过按父级索引实现 O(1) 子节点定位。

## 方法概览

| 方法 | 说明 | 返回 |
| --- | --- | --- |
| `instance(TreeConfig\|array $config = []): static` | 获取单例 | `static` |
| `getConfig(): TreeConfig` | 获取不可变配置对象 | `TreeConfig` |
| `toResponse(): TreeResponse` | 获取统一响应封装 | `TreeResponse` |
| `init(array $arr = [], TreeConfig\|array $config = []): static` | 设置数据、重建索引并可覆盖配置 | `Tree` |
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
| `getTreeArray(int\|string $myid, mixed $selectedids = '', mixed $disabledids = '', string $itemprefix = ''): array` | 树形数组（含 `selected`/`disabled`） | `array` |
| `getTreeList(array $data = [], ?string $field = null): array` | 展开为扁平缩进数组 | `array` |
| `render(OutputMode\|string $mode = OutputMode::Html, int\|string $myid = 0, mixed $selectedids = '', mixed $disabledids = '', array $options = []): array\|string` | 统一输出 HTML / JSON 数据 / JSON 字符串 | `array\|string` |

::: tip 当前栏目自动高亮
所有涉及选中状态的方法会自动读取请求中主键字段（`fields.id`，默认 `id`）对应的数值参数，并合并到 `$selectedids`，无需手动传入当前栏目 ID。仅数值参与匹配。

```php
// 当前 URL 为 /admin/category?id=3 时，id=3 自动高亮
echo $tree->getTree(0);
```
:::

## 初始化与配置

### instance / getConfig

```php
public static function instance(TreeConfig|array $config = []): static
public function getConfig(): TreeConfig
```

`instance()` 返回单例，仅首次调用传入的 `$config` 生效。`getConfig()` 返回当前生效的不可变 `TreeConfig`；在容器中也可直接注入 `TreeConfig::class` 或 `Tree::class`。

构造参数支持 `fields` 字段映射（`id`、`pid`、`title`、`is_last`），映射结果分别对应 `TreeConfig` 的 `idname`、`pidname`、`title`、`leafField` 属性。

### toResponse

```php
public function toResponse(): TreeResponse
```

复用当前树数据与配置，返回 `InitEarth\ThinkTree\Response\TreeResponse`。若容器未注册 `Initearth\ThinkResponse\Response`，抛出 `LogicException`。

| TreeResponse 方法 | 说明 |
| --- | --- |
| `success(mixed $data, string $message = '', BackedEnum\|int $code = 200, array $headers = [], array $options = []): JsonResponse` | 任意数据的统一成功响应 |
| `tree(int\|string $myid = 0, mixed $selectedids = '', mixed $disabledids = '', string $message = '', ...): JsonResponse` | 树形数组（`getTreeArray`） |
| `list(int\|string $myid = 0, ?string $field = null, mixed $selectedids = '', mixed $disabledids = '', string $message = '', ...): JsonResponse` | 扁平缩进列表（`getTreeList`） |

上述方法均将 `message`、`code`、`headers`、`options` 原样透传给 `Initearth\ThinkResponse\Response::success()`，返回 `Initearth\ThinkResponse\http\JsonResponse`。

### init

```php
public function init(array $arr = [], TreeConfig|array $config = []): static
```

设置二维数组数据，重建按父级索引，并可同时覆盖配置；返回自身以支持链式调用。

| 参数 | 类型 | 说明 |
| --- | --- | --- |
| `$arr` | array | 包含主键、父级字段与业务字段的二维数组 |
| `$config` | TreeConfig\|array | 传入 `TreeConfig` 替换配置，或传入覆盖数组（支持 `fields`、`onlyleaf`、`nbsp`、`icon`） |

## 查询方法

| 方法 | 说明 |
| --- | --- |
| `getChild(int\|string $myid): array` | 直属子级，键为子级 ID |
| `getChildren(int\|string $myid, bool $withself = false): array` | 深度优先递归获取所有子孙节点；`$withself` 包含自身 |
| `getChildrenIds(int\|string $myid, bool $withself = false): array` | 所有子孙节点 ID |
| `getParent(int\|string $myid): array` | 直属父级；顶级节点返回空数组 |
| `getParents(int\|string $myid, bool $withself = false): array` | 从根节点到直属父级的路径 |
| `getParentsIds(int\|string $myid, bool $withself = false): array` | 父级路径的 ID 集合 |
| `getCurrentId(): ?int` | 从当前请求读取主键字段（`fields.id`）对应参数的数值，非数值返回 `null` |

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

`onlyleaf = true` 时仅最终栏目可选，非最终栏目输出 `disabled`；默认按是否存在子级判断，配置 `fields.is_last` 后优先读取该字段。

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
    string $wrapattr = ''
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
public function getTreeArray(
    int|string $myid,
    mixed $selectedids = '',
    mixed $disabledids = '',
    string $itemprefix = ''
): array
public function getTreeList(array $data = [], ?string $field = null): array
```

`getTreeArray()` 生成树形数组，每个节点附加 `spacer` 缩进前缀、`childlist` 子级数组以及 `selected`/`disabled` 布尔标记（受 `$selectedids`/`$disabledids`、`onlyleaf` 与 `fields.is_last` 影响）。`getTreeList()` 将其展开为二维数组，`$field` 指定的字段会拼接 `spacer` 并附加 `haschild` 标记；留空时使用配置的名称字段。

## 输出模式

```php
public function render(
    OutputMode|string $mode = OutputMode::Html,
    int|string $myid = 0,
    mixed $selectedids = '',
    mixed $disabledids = '',
    array $options = []
): array|string
```

统一输出入口，支持 `InitEarth\ThinkTree\OutputMode` 枚举或字符串（`'html'`、`'json'`、`'json_string'`）；非法模式抛出 `ValueError`。

| 模式 | 返回 | 说明 |
| --- | --- | --- |
| `OutputMode::Html` / `'html'` | `string` | `getTree()` 生成的树形下拉 HTML |
| `OutputMode::Json` / `'json'` | `array` | `getTreeArray()` 生成的树形数组（JSON 数据） |
| `OutputMode::JsonString` / `'json_string'` | `string` | 上述数组的 JSON 字符串 |

`$options` 可用键：

| 键 | 适用模式 | 说明 |
| --- | --- | --- |
| `itemtpl` | Html | 子级项模板，默认 `<option value=@id @selected @disabled>@spacer@name</option>` |
| `toptpl` | Html | 顶级项模板 |
| `itemprefix` | 全部 | 缩进前缀 |
| `json_flags` | JsonString | `json_encode()` 标志，默认 `JSON_UNESCAPED_UNICODE \| JSON_UNESCAPED_SLASHES \| JSON_THROW_ON_ERROR` |

`$selectedids`、`$disabledids` 为独立参数，支持数组或逗号分隔字符串：Html 模式输出 `@selected`/`@disabled`，Json 与 JsonString 模式写入每个节点的 `selected`/`disabled` 布尔标记。

```php
use InitEarth\ThinkTree\OutputMode;

echo $tree->render(OutputMode::Html, 0, [3], [4]);
$data = $tree->render('json', 0, [3], [4]);
$json = $tree->render('json_string', 0, [3], [4]);
```

## 模板占位符

渲染方法使用 `strtr()` 替换占位符：节点数组中的每个键都会生成 `@键名`，配置的名称字段始终可通过 `@name` 访问。

| 占位符 | 可用方法 | 说明 |
| --- | --- | --- |
| `@id` | 全部渲染方法 | 节点 ID（字段名取决于 `fields.id`） |
| `@pid` | 全部渲染方法 | 父级 ID（字段名取决于 `fields.pid`） |
| `@name` | 全部渲染方法 | 名称字段别名 |
| `@selected` | getTree / getTreeUl / getTreeMenu | 选中状态标记或 class |
| `@disabled` | getTree / getTreeUl / getTreeMenu | 禁用状态标记或 class |
| `@spacer` | getTree / getTreeSpecial | 树形缩进符号 |
| `@childlist` | getTreeUl / getTreeMenu | 子级 HTML 列表 |

::: tip 链接解析
链接统一使用 `think\facade\Route::buildUrl()` 处理；以 `http(s)://`、`/`、`#`、`javascript:` 开头的地址原样输出。脱离 ThinkPHP 容器时直接使用原始地址，不会抛异常。
:::
