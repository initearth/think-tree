# 配置

包通过 `InitEarth\ThinkTree\Service` 接入 ThinkPHP 8.1 的服务发现（`composer` 安装后执行 `php think service:discover`）。服务启动时将包内默认配置与应用 `config/think-tree.php` 做 `array_replace_recursive` 合并，并将不可变配置对象 `TreeConfig` 注册到容器，无需手动复制配置文件。

如需完整模板，可执行 `php think vendor:publish` 发布，或参考包内 `config/think-tree.php`。配置文件按模块划分：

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

## default 配置项

| 配置项 | 类型 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `idname` | string | `id` | 主键字段名称，用于标识节点的唯一 ID；修改后模板占位符需相应改为 `@新字段名`。 |
| `pidname` | string | `pid` | 父级字段名称，用于标识节点所属的上级节点。 |
| `title` | string | `title` | 名称字段名称，也可以是 `name`；模板中始终可以使用 `@name` 输出该字段。 |
| `leaf_field` | string | 空 | 最终栏目判断字段，如 `is_last`；留空时按是否存在子级判断，配置后优先读取该字段（字段值为真视为最终栏目）。 |
| `onlyleaf` | bool | `false` | 是否只允许选择最终栏目（叶子节点）。设置为 `true` 时，包含子级的节点在树形下拉框中会输出 `disabled`。 |
| `nbsp` | string | `&nbsp;` | 树形结构输出的空格占位符。 |
| `icon` | array | `['│', '├', '└']` | 树型结构修饰符号，依次为竖线、分支、末枝，可以替换为图片标签。 |

## layui 模块配置

| 模块 | 配置项 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `layuinav` | `itemtpl` | `<a href="@url">@name@badge</a>` | 导航项模板。 |
| `layuimenu` | `itemtpl` | `<a href="@url">@name@badge</a>` | 菜单标题模板。 |
| `layuitree` | `children` | `children` | 树组件子级字段名。 |
| `layuitreetable` | `children` | `children` | 树表组件子级字段名。 |
| `layuidropdown` | `children` | `child` | 下拉菜单子级字段名。 |
| `layuiselect` | `itemtpl` / `leaf_field` | `<option ...>` / `is_last` | 树形下拉模板与最终栏目字段名。`index` 禁用 `is_last=0`，`add/edit` 禁用 `is_last=1`。 |

HTML 输出模式还可按模块配置容器与渲染参数（均为可选）：

| 模块 | 可选配置项 | 说明 |
| --- | --- | --- |
| `layuinav` | `id`、`tree` | 容器 `lay-filter` / `id`；`tree=true` 时追加 `layui-nav-tree` 类。 |
| `layuimenu` | `id`、`size`、`accordion` | `size='lg'` 追加 `layui-menu-lg`；`accordion=true` 输出 `lay-accordion`。 |
| `layuitree` | `id`、`showCheckbox`、`showLine`、`accordion`、`onlyIconControl`、`isJump`、`edit` | 透传至 `layui.tree.render()`。 |
| `layuitreetable` | `id`、`cols` | 透传至 `layui.treeTable.render()`，默认列为名称与 ID。 |
| `layuidropdown` | `id`、`text` | 触发按钮文本，默认 `菜单`。 |
| `layuiselect` | `id`、`name`、`class`、`filter` | `<select>` 容器属性。 |

## 配置对象与运行时配置

`TreeConfig` 是不可变值对象：`TreeConfig::fromArray()` 从数组构建，`with()` 返回覆盖后的新实例。它已注册到 ThinkPHP 容器，可用于依赖注入：

```php
use InitEarth\ThinkTree\Config\TreeConfig;
use InitEarth\ThinkTree\Tree;

$tree = app(Tree::class);              // 容器自动注入 TreeConfig
$config = app(TreeConfig::class);      // 读取生效配置
```

配置文件的优先级低于实例化时传入的参数，可以在创建实例时直接覆盖：

```php
use InitEarth\ThinkTree\Tree;

$tree = new Tree([
    'idname'     => 'cid',
    'pidname'    => 'parent_id',
    'title'      => 'name',
    'leaf_field' => 'is_last',
    'onlyleaf'   => true,
    'nbsp'       => '&nbsp;&nbsp;',
]);
```

也可以在 `init()` 方法中按顺序指定 `idname`、`pidname`、`title`、`leaf_field`、`onlyleaf`、`nbsp`、`icon`：

```php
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

::: tip 提示
如果使用 ThinkPHP 的依赖容器或单例，请通过 `Tree::instance($options)` 传入配置；`instance()` 只在首次调用时使用传入的参数。
:::
