# 介绍与安装

`think-tree` 是一个 ThinkPHP 通用的树型结构生成类，将包含主键字段与父级字段的二维数组转换为树型结构，支持无限级分类、树形下拉框、UL 列表、后台菜单和树形数组。

- 文档站：<https://initearth.github.io/think-tree/>
- 仓库地址：<https://github.com/initearth/think-tree>

## 特性

- 基于 `id` / `pid` 字段构建任意层级的树型结构
- 支持树形下拉框、UL 列表、后台菜单 HTML 和树形数组
- 支持生成 layui nav、menu、timeline 循环结构及 tree、treeTable、dropdown 数据
- 自动读取当前请求 URL 中 `id` 的数值，高亮当前栏目
- 配置按 `default`、`layuinav`、`layuimenu` 等模块拆分
- 可配置主键字段、父级字段、名称字段、空格占位符和修饰符号
- 提供子级、父级、全部子孙节点及 ID 集合等查询方法
- 支持只允许选择最终栏目（叶子节点），可按子级结构或 `is_last` 字段判断

## 环境要求

- PHP >= 8.4
- ThinkPHP 8.1+

## 安装

```bash
composer require initearth/think-tree
```

## 数据表

树型数据通常来自分类表，至少包含主键、父级字段和名称字段。以下是一个示例：

```sql
CREATE TABLE `category` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `pid` int unsigned NOT NULL DEFAULT 0 COMMENT '父级 ID，顶级为 0',
  `title` varchar(100) NOT NULL DEFAULT '' COMMENT '栏目名称',
  `is_last` tinyint(1) NOT NULL DEFAULT 1 COMMENT '是否最终栏目：1是 0否',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

| 字段 | 类型 | 说明 |
| --- | --- | --- |
| `id` | int unsigned | 主键，对应 `idname` 配置 |
| `pid` | int unsigned | 父级 ID，顶级为 `0`，对应 `pidname` 配置 |
| `title` | varchar(100) | 栏目名称，对应 `title` 配置 |
| `is_last` | tinyint(1) | 是否最终栏目，可选，配合 `leaf_field` 使用 |

查询后可直接将二维数组传入 `init()`：

```php
$data = Db::name('category')->field('id,pid,title,is_last')->select()->toArray();
```

> ThinkPHP 8.1 返回 Collection，使用 `toArray()` 转为数组。

## 快速开始

```php
use InitEarth\ThinkTree\Tree;

$data = [
    ['id' => 1, 'pid' => 0, 'title' => '一级栏目一'],
    ['id' => 2, 'pid' => 0, 'title' => '一级栏目二'],
    ['id' => 3, 'pid' => 1, 'title' => '二级栏目一'],
    ['id' => 4, 'pid' => 1, 'title' => '二级栏目二'],
    ['id' => 5, 'pid' => 2, 'title' => '二级栏目三'],
    ['id' => 6, 'pid' => 3, 'title' => '三级栏目一'],
    ['id' => 7, 'pid' => 3, 'title' => '三级栏目二'],
];

$tree = Tree::instance()->init($data);

// 树形下拉框
echo $tree->getTree(0);

// 树形 UL
echo $tree->getTreeUl(0, '<li value=@id>@name@childlist</li>');

// 树形数组
$treeData = $tree->getTreeArray(0);

// 树形数组转二维数组（名称字段带层级缩进）
$list = $tree->getTreeList($treeData);
```

`getTree(0)` 生成的 HTML 类似：

```html
<option value=1 >一级栏目一</option>
<option value=3 >├─二级栏目一</option>
<option value=6 >│&nbsp;&nbsp;└─三级栏目一</option>
```

## 下一步

- [配置](./config.md)：自定义主键、父级字段、占位符和修饰符号。
- [API 参考](./api.md)：查看所有可用方法、参数与返回值。
- [常用示例](./examples.md)：下拉框、UL 列表、后台菜单、数组转换与增删改查。
