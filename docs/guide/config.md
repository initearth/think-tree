# 配置

包内提供了默认配置文件 `config/think-tree.php`。PHP 不会自动加载 vendor 目录中的配置文件，需要将其复制到项目的 `config/` 目录后生效。

## 配置文件

复制后的文件位于项目 `config/think-tree.php`，按模块划分：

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

::: tip 兼容说明
仍兼容旧版扁平配置；当配置中不存在 `default` 键时，整个数组会作为 `default` 配置读取。
:::

## 运行时配置

配置文件的优先级低于实例化时传入的参数。可以在创建实例时直接覆盖：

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
