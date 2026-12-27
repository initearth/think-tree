# 配置

## 服务自动注册

`InitEarth\ThinkTree\Service` 在 ThinkPHP 8.1 启动时读取包内 `config/think-tree.php`，与应用的 `config/think-tree.php` 执行 `array_replace_recursive` 合并，并向容器注册不可变配置对象 `InitEarth\ThinkTree\Config\TreeConfig`。

应用只需在 `config/think-tree.php` 中覆盖需要的键：

```php
<?php

return [
    'default' => [
        'onlyleaf'   => true,
        'leaf_field' => 'is_last',
    ],
    'layuiselect' => [
        'name' => 'pid',
    ],
];
```

完整默认配置如下（也可执行 `php think vendor:publish` 发布）：

```php
<?php

declare(strict_types=1);

return [
    'default' => [
        'idname'     => 'id',
        'pidname'    => 'pid',
        'title'      => 'title',
        'leaf_field' => '',
        'onlyleaf'   => false,
        'nbsp'       => '&nbsp;',
        'icon'       => ['│', '├', '└'],
    ],

    'layuinav'       => ['itemtpl' => '<a href="@url">@name@badge</a>'],
    'layuimenu'      => ['itemtpl' => '<a href="@url">@name@badge</a>'],
    'layuitree'      => ['children' => 'children'],
    'layuitreetable' => ['children' => 'children'],
    'layuidropdown'  => ['children' => 'child'],
    'layuiselect'    => [
        'itemtpl'    => '<option value=@id @selected @disabled>@spacer@name</option>',
        'leaf_field' => 'is_last',
    ],
];
```

## `default` 配置项

| 键 | 类型 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `idname` | string | `id` | 主键字段名；修改后模板占位符需对应改为 `@新字段名` |
| `pidname` | string | `pid` | 父级字段名 |
| `title` | string | `title` | 名称字段名，模板中始终可使用 `@name` 输出该字段 |
| `leaf_field` | string | `''` | 最终栏目判断字段，如 `is_last`；留空时按是否存在子级判断，配置后优先读取该字段（值为真视为最终栏目） |
| `onlyleaf` | bool | `false` | 为 `true` 时 `getTree()` 中非最终栏目输出 `disabled` |
| `nbsp` | string | `&nbsp;` | 树形缩进空格占位符 |
| `icon` | array | `['│', '├', '└']` | 竖线、分支、末枝修饰符，可替换为图片标签 |

## layui 模块配置

| 模块 | 键 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `layuinav` | `itemtpl` | `<a href="@url">@name@badge</a>` | 导航项模板 |
| `layuimenu` | `itemtpl` | `<a href="@url">@name@badge</a>` | 菜单标题模板 |
| `layuitree` | `children` | `children` | 树组件子级字段名 |
| `layuitreetable` | `children` | `children` | 树表组件子级字段名 |
| `layuidropdown` | `children` | `child` | 下拉菜单子级字段名 |
| `layuiselect` | `itemtpl` / `leaf_field` | `<option ...>` / `is_last` | 树形下拉模板与最终栏目字段名 |

HTML 模式还可按模块配置容器与渲染参数（均为可选）：

| 模块 | 可选键 | 说明 |
| --- | --- | --- |
| `layuinav` | `id`、`tree` | 容器 `id` / `lay-filter`；`tree = true` 追加 `layui-nav-tree` 类 |
| `layuimenu` | `id`、`size`、`accordion` | `size = 'lg'` 追加 `layui-menu-lg`；`accordion = true` 输出 `lay-accordion` |
| `layuitree` | `id`、`showCheckbox`、`showLine`、`accordion`、`onlyIconControl`、`isJump`、`edit` | 透传至 `layui.tree.render()` |
| `layuitreetable` | `id`、`cols` | 透传至 `layui.treeTable.render()`，默认列为名称与 ID |
| `layuidropdown` | `id`、`text` | 触发按钮文本，默认 `菜单` |
| `layuiselect` | `id`、`name`、`class`、`filter` | `<select>` 容器属性 |

## 不可变配置对象

`TreeConfig` 是 `final readonly` 值对象：`TreeConfig::fromArray()` 从数组构建，`with()` 返回覆盖后的新实例，不会修改原对象。

```php
use InitEarth\ThinkTree\Config\TreeConfig;
use InitEarth\ThinkTree\Tree;

$config = app(TreeConfig::class);
$custom = $config->with(['idname' => 'cid', 'layuiselect' => ['name' => 'parent_id']]);

$tree = new Tree($custom);
$tree->getLayuiConfig('nav', 'itemtpl');
```

## 运行时覆盖

构造参数优先级高于配置文件；`init()` 可按固定顺序覆盖字段配置：

```php
use InitEarth\ThinkTree\Tree;

$tree = new Tree([
    'idname'   => 'cid',
    'pidname'  => 'parent_id',
    'title'    => 'name',
    'onlyleaf' => true,
    'nbsp'     => '&nbsp;&nbsp;',
]);

$tree->init(
    $data,
    'cid',          // idname
    'parent_id',    // pidname
    'name',         // title
    'is_last',      // leaf_field
    true,           // onlyleaf
    '&nbsp;',       // nbsp
    ['│', '├', '└'] // icon
);
```

也可直接通过容器解析 `Tree`：`app(Tree::class)` 会自动注入 `TreeConfig`。使用 `Tree::instance($config)` 时，仅首次调用传入的配置生效。
