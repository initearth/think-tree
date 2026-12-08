# think-tree

ThinkPHP 通用的树型结构生成类，支持无限级分类、树形下拉框、UL 菜单、树形数组等。

## 安装

```bash
composer require initearth/think-tree
```

## 使用

```php
use InitEarth\ThinkTree\Tree;

$data = [
    ['id' => 1, 'pid' => 0, 'name' => '一级栏目一'],
    ['id' => 2, 'pid' => 0, 'name' => '一级栏目二'],
    ['id' => 3, 'pid' => 1, 'name' => '二级栏目一'],
    ['id' => 4, 'pid' => 1, 'name' => '二级栏目二'],
    ['id' => 5, 'pid' => 2, 'name' => '二级栏目三'],
    ['id' => 6, 'pid' => 3, 'name' => '三级栏目一'],
    ['id' => 7, 'pid' => 3, 'name' => '三级栏目二'],
];

$tree = Tree::instance()->init($data);

// 树形下拉框
echo $tree->getTree(0);

// 树形 UL
echo $tree->getTreeUl(0, '<li value=@id>@name@childlist</li>');

// 树形数组
$list = $tree->getTreeArray(0);
```

## 主要方法

| 方法 | 说明 |
| --- | --- |
| `init($arr, $pidname, $nbsp)` | 初始化数据 |
| `getChild($myid)` | 获取子级数组 |
| `getChildren($myid, $withself)` | 获取所有子孙节点 |
| `getChildrenIds($myid, $withself)` | 获取所有子孙节点 ID |
| `getParent($myid)` | 获取直属父级 |
| `getParents($myid, $withself)` | 获取所有父级 |
| `getParentsIds($myid, $withself)` | 获取所有父级 ID |
| `getTree(...)` | 生成树形下拉框 HTML |
| `getTreeUl(...)` | 生成树形 UL HTML |
| `getTreeMenu(...)` | 生成菜单 HTML |
| `getTreeSpecial(...)` | 按禁用状态使用不同模板生成 HTML |
| `getTreeArray($myid)` | 生成带 `childlist` 的树形数组 |
| `getTreeList($data, $field)` | 将树形数组转换为二维数组 |

## 配置

将包内 [config/think-tree.php](config/think-tree.php) 复制到项目的 `config/` 目录，即可通过 `Config::get('think-tree')` 读取默认配置：

```php
<?php

return [
    // 主键字段名称
    'idname' => 'id',

    // 父级字段名称
    'pidname' => 'pid',

    // 空格占位符
    'nbsp'    => '&nbsp;',

    // 树型结构修饰符号，依次为：竖线、分支、末枝，可以换成图片
    'icon'    => ['│', '├', '└'],
];
```

## License

MIT
