# think-tree

[![Latest Version](https://img.shields.io/packagist/v/initearth/think-tree.svg)](https://packagist.org/packages/initearth/think-tree)
[![PHP Version](https://img.shields.io/packagist/php-v/initearth/think-tree.svg)](https://packagist.org/packages/initearth/think-tree)
[![License](https://img.shields.io/packagist/l/initearth/think-tree.svg)](https://packagist.org/packages/initearth/think-tree)

面向 ThinkPHP 8.1 的树型结构工具包：将包含主键与父级字段的二维数组转换为无限级树，提供 HTML 渲染、统一响应与树/父级/子孙查询。

- 文档站：<https://initearth.github.io/think-tree/>
- 仓库：<https://github.com/initearth/think-tree>

## 特性

- **一次索引，O(1) 定位**：`init()` 构建按父级分组的索引，递归渲染与查询不再重复扫描全量数据
- **多种输出**：树形下拉、`ul` 列表、后台菜单、树形数组、扁平缩进列表
- **统一响应**：`Tree::toResponse()` 复用当前树数据，通过 `initearth/think-response` 输出统一 JSON 结构
- **原生服务接入**：`InitEarth\ThinkTree\Service` 自动合并配置并向容器注册不可变 `TreeConfig`
- **PHP 8.4 严格类型**：全量 `declare(strict_types=1)`、完整类型标注、循环引用保护
- **当前栏目自动高亮**：自动读取请求 URL 中 `id` 参数并合并到选中集合

## 环境要求

| 依赖 | 版本 |
| --- | --- |
| PHP | `^8.4` |
| `topthink/framework` | `^8.1` |
| `initearth/think-response` | `^9.0`（随本包自动安装） |

## 安装

```bash
composer require initearth/think-tree
```

宿主应用执行 `php think service:discover` 后，本包服务自动注册；如需发布完整配置模板，可执行 `php think vendor:publish`。

## 快速开始

```php
use InitEarth\ThinkTree\Tree;

$data = [
    ['id' => 1, 'pid' => 0, 'title' => '一级栏目一', 'is_last' => 0],
    ['id' => 2, 'pid' => 0, 'title' => '一级栏目二', 'is_last' => 0],
    ['id' => 3, 'pid' => 1, 'title' => '二级栏目一', 'is_last' => 1],
    ['id' => 4, 'pid' => 1, 'title' => '二级栏目二', 'is_last' => 1],
    ['id' => 5, 'pid' => 2, 'title' => '二级栏目三', 'is_last' => 1],
];

$tree = Tree::instance()->init($data);

// 树形下拉框
echo $tree->getTree(0);

// 树形数组与统一响应
$treeData = $tree->getTreeArray(0);
return $tree->toResponse()->tree(0, '栏目树');
```

数据表通常至少需要 `id`、`pid`、`title` 字段；`is_last` 可选，用于精确标记最终栏目：

```php
$data = Db::name('category')->field('id,pid,title,is_last')->select()->toArray();
```

## 配置

服务启动时将包内默认配置与应用的 `config/think-tree.php` 做 `array_replace_recursive` 合并，并注册不可变配置对象 `InitEarth\ThinkTree\Config\TreeConfig`。只需覆盖需要修改的键：

```php
// config/think-tree.php
return [
    'default' => [
        'fields' => [
            'id'      => 'cid',
            'pid'     => 'parent_id',
            'is_last' => 'is_last',
        ],
        'onlyleaf' => true,
    ],
];
```

默认配置：

```php
return [
    'default' => [
        'fields' => [
            'id'      => 'id',
            'pid'     => 'pid',
            'title'   => 'title',
            'is_last' => 'is_last',
        ],
        'onlyleaf'   => false,
        'nbsp'       => '&nbsp;',
        'icon'       => ['│', '├', '└'],
    ],
];
```

### `default` 配置项

| 键 | 类型 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `fields` | array | `['id' => 'id', 'pid' => 'pid', 'title' => 'title', 'is_last' => 'is_last']` | 数据字段映射：`id` 主键、`pid` 父级、`title` 名称、`is_last` 最终栏目字段（留空时按是否存在子级判断） |
| `onlyleaf` | bool | `false` | 为 `true` 时非最终栏目在 `getTree()` 中输出 `disabled` |
| `nbsp` | string | `&nbsp;` | 树形缩进空格占位符 |
| `icon` | array | `['│', '├', '└']` | 竖线、分支、末枝修饰符，可替换为图片标签 |

旧版 `idname`、`pidname`、`title`、`leaf_field` 键名仍兼容，显式设置时优先于 `fields` 对应项。

### 运行时覆盖

实例化参数优先级高于配置文件；`init()` 可按顺序覆盖字段配置：

```php
$tree = new Tree([
    'fields' => [
        'id'      => 'cid',
        'pid'     => 'parent_id',
        'title'   => 'name',
        'is_last' => 'is_last',
    ],
    'onlyleaf' => true,
]);

$tree->init(
    $data,
    'cid',        // idname
    'parent_id',  // pidname
    'name',       // title
    'is_last',    // leaf_field
    true,         // onlyleaf
    '&nbsp;',     // nbsp
    ['│', '├', '└'] // icon
);
```

也可通过容器注入配置对象或 Tree 实例：

```php
use InitEarth\ThinkTree\Config\TreeConfig;
use InitEarth\ThinkTree\Tree;

$config = app(TreeConfig::class);
$tree   = app(Tree::class);
```

## 核心 API

### 初始化与查询

| 方法 | 说明 | 返回 |
| --- | --- | --- |
| `instance(TreeConfig\|array $config = []): static` | 获取单例 | `Tree` |
| `init(array $arr = [], ...): static` | 设置数据并重建索引 | `Tree` |
| `getConfig(): TreeConfig` | 获取不可变配置 | `TreeConfig` |
| `getChild(int\|string $myid): array` | 直属子级，键为子级 ID | `array` |
| `getChildren(int\|string $myid, bool $withself = false): array` | 所有子孙节点（深度优先） | `array` |
| `getChildrenIds(int\|string $myid, bool $withself = false): array` | 所有子孙 ID | `array` |
| `getParent(int\|string $myid): array` | 直属父级 | `array` |
| `getParents(int\|string $myid, bool $withself = false): array` | 从根到父级的路径 | `array` |
| `getParentsIds(int\|string $myid, bool $withself = false): array` | 父级路径 ID | `array` |
| `getCurrentId(): ?int` | 当前请求 `id` 数值 | `int\|null` |

### 通用渲染

| 方法 | 说明 | 返回 |
| --- | --- | --- |
| `getTree(...): string` | 树形下拉 `<option>` | `string` |
| `getTreeUl(...): string` | 嵌套 `ul` 列表（`@childlist`） | `string` |
| `getTreeMenu(...): string` | 后台菜单（`@url`/`@caret`/`@class`/`@addtabs`） | `string` |
| `getTreeSpecial(...): string` | 按禁用状态使用不同模板 | `string` |
| `getTreeArray(int\|string $myid, string $itemprefix = ''): array` | 带 `spacer`/`childlist` 的树形数组 | `array` |
| `getTreeList(array $data = [], ?string $field = null): array` | 展开为带缩进的二维数组 | `array` |
| `render(OutputMode\|string $mode = OutputMode::Html, int\|string $myid = 0, array $options = []): array\|string` | 统一输出 HTML / JSON 数据 / JSON 字符串 | `array\|string` |

模板使用 `strtr()` 替换：每个节点字段生成 `@字段名`，始终提供 `@name` 别名；另有 `@selected`、`@disabled`、`@spacer`、`@childlist` 及 `getTreeMenu()` 专用占位符。

### 输出模式

`InitEarth\ThinkTree\OutputMode` 提供三种模式，可直接传枚举或字符串（`'html'`、`'json'`、`'json_string'`，亦接受 `'json-string'`）：

| 模式 | 返回 | 说明 |
| --- | --- | --- |
| `OutputMode::Html` | `string` | `getTree()` 生成的树形下拉 HTML |
| `OutputMode::Json` | `array` | `getTreeArray()` 生成的树形数组（JSON 数据） |
| `OutputMode::JsonString` | `string` | 上述数组的 JSON 字符串，默认 `JSON_UNESCAPED_UNICODE \| JSON_UNESCAPED_SLASHES \| JSON_THROW_ON_ERROR` |

```php
use InitEarth\ThinkTree\OutputMode;

echo $tree->render(OutputMode::Html, 0, ['selectedids' => [3]]);
$data = $tree->render('json');
$json = $tree->render('json_string');
```

`$options` 支持 `itemtpl`、`selectedids`、`disabledids`、`itemprefix`、`toptpl`（HTML 模式）以及 `itemprefix`、`json_flags`（JSON 模式）。非法模式抛出 `ValueError`。

### 统一响应

`$tree->toResponse()` 返回 `InitEarth\ThinkTree\Response\TreeResponse`，复用当前数据和配置，经 `think-response` 输出统一 JSON：

```php
$tree = Tree::instance()->init($data);
$res  = $tree->toResponse();

return $res->tree(0, '栏目树');                    // 树形数组
return $res->list(0);                             // 带缩进的扁平列表
return $res->success(['total' => count($data)]);  // 任意数据
```

所有方法均支持 `message`、`code`（`BackedEnum|int`）、`headers`、`options` 并透传给 `think-response`。

## 选中与高亮规则

所有涉及选中状态的方法会自动读取请求中 `idname` 对应的数值参数（默认 `id`），并合并到 `$selectedids`；仅数值参与匹配，支持路由参数与查询参数。

- `onlyleaf = true`：`getTree()` 中非最终栏目输出 `disabled`；默认按是否存在子级判断，配置 `fields.is_last` 后优先读该字段

## 开发

```bash
composer test                       # 运行测试套件（tests/run.php）
npm install && npm run docs:dev     # 本地预览文档
npm run docs:build                  # 构建静态文档
```

## License

MIT
