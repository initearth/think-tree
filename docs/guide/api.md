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
| `getTree()` | 生成树形下拉框 HTML | `string` |
| `getTreeUl()` | 生成树形 UL HTML | `string` |
| `getTreeMenu()` | 生成后台菜单 HTML | `string` |
| `getTreeSpecial()` | 按禁用状态使用不同模板 | `string` |
| `getTreeArray()` | 生成树形数组 | `array` |
| `getTreeList()` | 树形数组转二维数组 | `array` |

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
`getTreeMenu()` 使用 ThinkPHP 的 `url()` 助手函数生成链接，因此需要运行在 ThinkPHP 环境中。
:::
