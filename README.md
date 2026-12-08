# think-tree

[![Latest Version](https://img.shields.io/packagist/v/initearth/think-tree.svg)](https://packagist.org/packages/initearth/think-tree)
[![PHP Version](https://img.shields.io/packagist/php-v/initearth/think-tree.svg)](https://packagist.org/packages/initearth/think-tree)
[![License](https://img.shields.io/packagist/l/initearth/think-tree.svg)](https://packagist.org/packages/initearth/think-tree)

ThinkPHP 通用的树型结构生成类，支持无限级分类、树形下拉框、UL 菜单、树形数组等。

- 文档站：<https://initearth.github.io/think-tree/>
- 仓库地址：<https://github.com/initearth/think-tree>

## 特性

- 基于 `id` / `pid` 字段构建任意层级的树型结构
- 支持树形下拉框、UL 列表、后台菜单 HTML 和树形数组
- 可配置主键字段、父级字段、空格占位符和修饰符号
- 提供子级、父级、全部子孙节点及 ID 集合等查询方法

## 环境要求

- PHP >= 7.1
- ThinkPHP 5.1 / 6.x / 8.x

## 安装

```bash
composer require initearth/think-tree
```

## 快速开始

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
$treeData = $tree->getTreeArray(0);

// 树形数组转二维数组（name 字段带层级缩进）
$list = $tree->getTreeList($treeData);
```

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

| 配置项 | 类型 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `idname` | string | `id` | 主键字段名称，修改后模板占位符需对应改为 `@新字段名` |
| `pidname` | string | `pid` | 父级字段名称 |
| `nbsp` | string | `&nbsp;` | 树形结构输出的空格占位符 |
| `icon` | array | `['│', '├', '└']` | 树型结构修饰符号，依次为竖线、分支、末枝 |

运行时配置优先级高于配置文件：

```php
use InitEarth\ThinkTree\Tree;

$tree = new Tree([
    'idname'  => 'cid',
    'pidname' => 'parent_id',
    'nbsp'    => '&nbsp;&nbsp;',
]);

// 也可以在 init() 中指定父级字段与空格占位符
$tree->init($data, 'parent_id', '&nbsp;');
```

## 主要方法

| 方法 | 说明 | 返回 |
| --- | --- | --- |
| `instance($options)` | 获取单例实例 | `Tree` |
| `init($arr, $pidname, $nbsp)` | 初始化树型数据 | `Tree` |
| `getChild($myid)` | 获取直属子级，键为子级 ID | `array` |
| `getChildren($myid, $withself)` | 获取所有子孙节点 | `array` |
| `getChildrenIds($myid, $withself)` | 获取所有子孙节点 ID | `array` |
| `getParent($myid)` | 获取直属父级 | `array` |
| `getParents($myid, $withself)` | 获取所有父级，从根节点开始 | `array` |
| `getParentsIds($myid, $withself)` | 获取所有父级 ID | `array` |
| `getTree(...)` | 生成树形下拉框 HTML | `string` |
| `getTreeUl(...)` | 生成树形 UL HTML | `string` |
| `getTreeMenu(...)` | 生成后台菜单 HTML | `string` |
| `getTreeSpecial(...)` | 按禁用状态使用不同模板生成 HTML | `string` |
| `getTreeArray($myid)` | 生成带 `childlist` 的树形数组 | `array` |
| `getTreeList($data, $field)` | 将树形数组转换为二维数组 | `array` |

## 常用示例

### 选中与禁用节点

```php
$options = $tree->getTree(
    0,
    '<option value=@id @selected @disabled>@spacer@name</option>',
    [3],  // 选中
    [4]   // 禁用
);
```

### 查询父级与子级

```php
// 从根节点到直属父级
$parents = $tree->getParents(6);

// 包含自身
$path = $tree->getParents(6, true);

// 仅获取 ID
$parentIds = $tree->getParentsIds(6, true);

// 获取某节点的所有子孙 ID
$childrenIds = $tree->getChildrenIds(1, true);
```

### 模板占位符

渲染方法使用 `strtr()` 替换占位符，节点数组中的每个字段都会生成对应的 `@字段名`，例如 `@id`、`@name`、`@url`。此外还提供：

| 占位符 | 说明 |
| --- | --- |
| `@selected` | 选中状态标记（`getTree` / `getTreeUl`） |
| `@disabled` | 禁用状态标记（`getTree` / `getTreeUl`） |
| `@spacer` | 树形缩进符号（`getTree` / `getTreeSpecial`） |
| `@childlist` | 子级列表 HTML（`getTreeUl` / `getTreeMenu`） |

完整参数与返回值说明请查看 [API 文档](https://initearth.github.io/think-tree/api.html)。

## 兼容说明

本包与常见的 `ba\Tree` 用法保持一致，仅命名空间不同。迁移时将：

```php
use ba\Tree;
```

替换为：

```php
use InitEarth\ThinkTree\Tree;
```

## License

MIT
