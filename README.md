# think-tree

[![Latest Version](https://img.shields.io/packagist/v/initearth/think-tree.svg)](https://packagist.org/packages/initearth/think-tree)
[![PHP Version](https://img.shields.io/packagist/php-v/initearth/think-tree.svg)](https://packagist.org/packages/initearth/think-tree)
[![License](https://img.shields.io/packagist/l/initearth/think-tree.svg)](https://packagist.org/packages/initearth/think-tree)

面向 ThinkPHP 8.1 的通用树型结构工具包：将含主键与父级字段的二维数组转为无限级树，一次建立索引，支持 HTML、JSON 数据与 JSON 字符串输出，以及树/父级/子孙查询。

- 文档站：<https://initearth.github.io/think-tree/>
- 仓库：<https://github.com/initearth/think-tree>

## 特性

- **索引化查询**：`init()` 一次构建父级分组索引，查询与渲染 O(1) 定位子节点，带循环引用保护
- **三种输出模式**：`OutputMode::Html` / `Json` / `JsonString`，同一份数据按需输出 HTML、PHP 数组或 JSON 字符串
- **选中与禁用**：`$selectedids`、`$disabledids` 在 HTML 中生成 `@selected`/`@disabled`，在 JSON 中写入节点 `selected`/`disabled` 标记，并自动合并当前请求 ID
- **灵活字段映射**：通过 `fields` 配置 `id`、`pid`、`title`、`is_last` 字段名，适配任意数据表
- **多种渲染**：树形下拉、嵌套 `ul`、后台菜单、双模板树、树形数组与扁平缩进列表
- **原生服务接入**：`Service` 自动合并配置并注册不可变 `TreeConfig`；`toResponse()` 复用树数据接入 `think-response`
- **PHP 8.4 严格类型**：全量 `declare(strict_types=1)` 与完整类型标注

## 环境要求

| 依赖 | 版本 |
| --- | --- |
| PHP | `^8.4` |
| `topthink/framework` | `^8.1` |
| `initearth/think-response` | `^9.0`（随包安装，用于 `toResponse()`） |

## 安装

```bash
composer require initearth/think-tree
```

宿主应用执行 `php think service:discover` 后服务自动注册；需要完整配置模板时执行 `php think vendor:publish`。

## 快速开始

```php
use InitEarth\ThinkTree\OutputMode;
use InitEarth\ThinkTree\Tree;

$data = [
    ['id' => 1, 'pid' => 0, 'title' => '一级栏目一', 'is_last' => 0],
    ['id' => 2, 'pid' => 0, 'title' => '一级栏目二', 'is_last' => 0],
    ['id' => 3, 'pid' => 1, 'title' => '二级栏目一', 'is_last' => 1],
    ['id' => 4, 'pid' => 1, 'title' => '二级栏目二', 'is_last' => 1],
    ['id' => 5, 'pid' => 2, 'title' => '二级栏目三', 'is_last' => 1],
];

$tree = Tree::instance()->init($data);

echo $tree->render(OutputMode::Html, 0, [3], [4]);      // 树形下拉 HTML
$data  = $tree->render('json', 0, [3], [4]);            // PHP 数组（JSON 数据）
$json  = $tree->render('json_string', 0, [3], [4]);     // JSON 字符串
```

`render()` 的 JSON 结果每个节点包含 `spacer` 缩进、`childlist` 子级数组，以及 `selected`/`disabled` 布尔标记：

```json
[
  {
    "id": 1, "pid": 0, "title": "一级栏目一", "is_last": 0,
    "selected": false, "disabled": false, "spacer": "",
    "childlist": []
  }
]
```

## 配置

服务启动时合并包内 `config/think-tree.php` 与应用配置，并向容器注册不可变 `TreeConfig`。只需覆盖需要修改的键：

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

| 键 | 类型 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `fields` | array | `['id' => 'id', 'pid' => 'pid', 'title' => 'title', 'is_last' => 'is_last']` | 数据字段映射：`id` 主键、`pid` 父级、`title` 名称、`is_last` 最终栏目字段（留空时按是否存在子级判断） |
| `onlyleaf` | bool | `false` | 为 `true` 时非最终栏目输出 `disabled` |
| `nbsp` | string | `&nbsp;` | 缩进空格占位符 |
| `icon` | array | `['│', '├', '└']` | 竖线、分支、末枝修饰符，可替换为图片标签 |

运行时也可通过构造参数或 `init()` 覆盖配置，实例优先级高于配置文件：

```php
use InitEarth\ThinkTree\Config\TreeConfig;

$tree = new Tree([
    'fields'   => ['id' => 'cid', 'pid' => 'parent_id', 'title' => 'name'],
    'onlyleaf' => true,
]);

$tree->init($data, ['fields' => ['is_last' => '']]);

// 容器注入：app(TreeConfig::class) / app(Tree::class)
```

## API

### 初始化与查询

| 方法 | 说明 |
| --- | --- |
| `instance(TreeConfig\|array $config = []): static` | 获取单例，仅首次配置生效 |
| `init(array $arr = [], TreeConfig\|array $config = []): static` | 设置数据、重建索引并可覆盖配置 |
| `getConfig(): TreeConfig` | 获取当前不可变配置 |
| `toResponse(): TreeResponse` | 获取复用当前树数据的统一响应封装 |
| `getChild(int\|string $myid): array` | 直属子级，键为子级 ID |
| `getChildren(int\|string $myid, bool $withself = false): array` | 所有子孙节点（深度优先） |
| `getChildrenIds(int\|string $myid, bool $withself = false): array` | 所有子孙 ID |
| `getParent(int\|string $myid): array` | 直属父级 |
| `getParents(int\|string $myid, bool $withself = false): array` | 从根到父级的路径 |
| `getParentsIds(int\|string $myid, bool $withself = false): array` | 父级路径 ID |
| `getCurrentId(): ?int` | 当前请求主键字段对应的数值参数 |

### 输出与渲染

| 方法 | 说明 |
| --- | --- |
| `render(OutputMode\|string $mode = OutputMode::Html, int\|string $myid = 0, mixed $selectedids = '', mixed $disabledids = '', array $options = []): array\|string` | 统一输出 HTML / JSON 数据 / JSON 字符串 |
| `getTree(int\|string $myid, string $itemtpl = ..., mixed $selectedids = '', mixed $disabledids = '', string $itemprefix = '', string $toptpl = ''): string` | 树形下拉 `<option>` |
| `getTreeUl(int\|string $myid, string $itemtpl, mixed $selectedids = '', mixed $disabledids = '', string $wraptag = 'ul', string $wrapattr = ''): string` | 嵌套列表（`@childlist`） |
| `getTreeMenu(int\|string $myid, string $itemtpl, mixed $selectedids = '', mixed $disabledids = '', string $wraptag = 'ul', string $wrapattr = ''): string` | 后台菜单（`@url`/`@caret`/`@class`/`@addtabs`） |
| `getTreeSpecial(int\|string $myid, string $itemtpl1, string $itemtpl2, mixed $selectedids = '', mixed $disabledids = '', string $itemprefix = ''): string` | 按禁用状态使用不同模板 |
| `getTreeArray(int\|string $myid, mixed $selectedids = '', mixed $disabledids = '', string $itemprefix = ''): array` | 带 `spacer`/`childlist`/`selected`/`disabled` 的嵌套数组 |
| `getTreeList(array $data = [], ?string $field = null): array` | 展开为带缩进与 `haschild` 的二维数组 |

模板使用 `strtr()` 替换：每个节点字段生成 `@字段名`，始终提供 `@name` 别名；另有 `@selected`、`@disabled`、`@spacer`、`@childlist` 及 `getTreeMenu()` 专用占位符。

### 输出模式与 `$options`

`OutputMode` 支持枚举或字符串 `'html'`、`'json'`、`'json_string'`，非法模式抛出 `ValueError`。`$selectedids`、`$disabledids` 为独立参数，支持数组或逗号分隔字符串：HTML 模式输出 `@selected`/`@disabled`，JSON 模式写入节点 `selected`/`disabled` 布尔标记。

| `$options` 键 | 适用模式 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `itemtpl` | Html | `'<option value=@id @selected @disabled>@spacer@name</option>'` | 子级项模板 |
| `toptpl` | Html | `''` | 顶级/父级项模板，留空则统一用 `itemtpl` |
| `itemprefix` | 全部 | `''` | 缩进前缀，递归时自动追加树形符号 |
| `json_flags` | JsonString | `JSON_UNESCAPED_UNICODE \| JSON_UNESCAPED_SLASHES \| JSON_THROW_ON_ERROR` | `json_encode()` 标志 |

### 统一响应

`$tree->toResponse()` 返回 `TreeResponse`，经 `initearth/think-response` 输出统一 JSON：

```php
$res = $tree->toResponse();

return $res->tree(0, [3], [4], '栏目树');          // 树形数组（含 selected/disabled）
return $res->list(0, 'title', [3], [4]);          // 带缩进的扁平列表
return $res->success(['total' => count($data)]);  // 任意数据
```

`tree()`、`list()`、`success()` 均支持 `message`、`code`（`BackedEnum|int`）、`headers`、`options` 并透传给 `think-response`。

## 选中与高亮规则

- 所有涉及选中状态的方法会自动读取请求中 `fields.id` 对应参数的数值（默认 `id`，支持路由与查询参数）并合并到 `$selectedids`；仅数值参与匹配
- `onlyleaf = true` 时非最终栏目输出 `disabled`；默认按是否存在子级判断，配置 `fields.is_last` 后优先读取该字段

## 开发

```bash
composer test                       # 运行测试套件（tests/run.php）
npm install && npm run docs:dev     # 本地预览文档
npm run docs:build                  # 构建静态文档
```

## License

MIT
