# 配置

## 服务自动注册

`InitEarth\ThinkTree\Service` 在 ThinkPHP 8.1 启动时读取包内 `config/think-tree.php`，与应用的 `config/think-tree.php` 执行 `array_replace_recursive` 合并，并向容器注册不可变配置对象 `InitEarth\ThinkTree\Config\TreeConfig`。

应用只需在 `config/think-tree.php` 中覆盖需要的键：

```php
<?php

return [
    'default' => [
        'fields' => [
            'id'      => 'cid',
            'pid'     => 'parent_id',
            'is_last' => 'is_last',
        ],
        'onlyleaf'   => true,
    ],
];
```

完整默认配置如下（也可执行 `php think vendor:publish` 发布）：

```php
<?php

declare(strict_types=1);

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

## `default` 配置项

| 键 | 类型 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `fields` | array | `['id' => 'id', 'pid' => 'pid', 'title' => 'title', 'is_last' => 'is_last']` | 数据字段映射：`id` 主键、`pid` 父级、`title` 名称（模板始终可用 `@name`）、`is_last` 最终栏目字段（留空时按是否存在子级判断，配置后优先读取该字段） |
| `onlyleaf` | bool | `false` | 为 `true` 时 `getTree()` 中非最终栏目输出 `disabled` |
| `nbsp` | string | `&nbsp;` | 树形缩进空格占位符 |
| `icon` | array | `['│', '├', '└']` | 竖线、分支、末枝修饰符，可替换为图片标签 |

旧版 `idname`、`pidname`、`title`、`leaf_field` 键名仍兼容，显式设置时优先于 `fields` 映射；修改字段名后模板占位符需对应改为 `@新字段名`。

## 不可变配置对象

`TreeConfig` 是 `final readonly` 值对象：`TreeConfig::fromArray()` 从数组构建，`with()` 返回覆盖后的新实例，不会修改原对象。

```php
use InitEarth\ThinkTree\Config\TreeConfig;
use InitEarth\ThinkTree\Tree;

$config = app(TreeConfig::class);
$custom = $config->with(['fields' => ['id' => 'cid'], 'onlyleaf' => true]);

$tree = new Tree($custom);
$tree->getConfig()->idname;
```

## 运行时覆盖

构造参数优先级高于配置文件；`init()` 可按固定顺序覆盖字段配置：

```php
use InitEarth\ThinkTree\Tree;

$tree = new Tree([
    'fields'   => ['id' => 'cid', 'pid' => 'parent_id', 'title' => 'name', 'is_last' => 'is_last'],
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
