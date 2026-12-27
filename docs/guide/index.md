# 介绍与安装

`think-tree` 将包含主键与父级字段的二维数组转换为无限级树，提供通用 HTML 渲染、六个 layui 组件的三态输出，以及基于 `initearth/think-response` 的统一响应。

- 文档站：<https://initearth.github.io/think-tree/>
- 仓库：<https://github.com/initearth/think-tree>

## 环境要求

- PHP `^8.4`
- `topthink/framework` `^8.1`
- `initearth/think-response` `^9.0`（随本包自动安装）

## 安装

```bash
composer require initearth/think-tree
```

包通过 `InitEarth\ThinkTree\Service` 接入 ThinkPHP 8.1 服务发现。宿主应用执行 `php think service:discover` 后，配置自动合并、不可变 `TreeConfig` 自动注册到容器，无需手动复制配置文件。需要完整配置模板时可执行 `php think vendor:publish`。

## 数据准备

树型数据至少包含主键、父级与名称字段；`is_last` 可选，用于精确标记最终栏目：

```sql
CREATE TABLE `category` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `pid` int unsigned NOT NULL DEFAULT 0 COMMENT '父级 ID，顶级为 0',
  `title` varchar(100) NOT NULL DEFAULT '' COMMENT '栏目名称',
  `is_last` tinyint(1) NOT NULL DEFAULT 1 COMMENT '是否最终栏目：1是 0否',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

```php
$data = Db::name('category')->field('id,pid,title,is_last')->select()->toArray();
```

> ThinkPHP 8.1 查询返回 Collection，使用 `toArray()` 转为数组后传入 `init()`。

## 快速开始

```php
use InitEarth\ThinkTree\Tree;
use InitEarth\ThinkTree\Layui\OutputMode;

$data = [
    ['id' => 1, 'pid' => 0, 'title' => '一级栏目一', 'is_last' => 0],
    ['id' => 2, 'pid' => 0, 'title' => '一级栏目二', 'is_last' => 0],
    ['id' => 3, 'pid' => 1, 'title' => '二级栏目一', 'is_last' => 1],
    ['id' => 4, 'pid' => 1, 'title' => '二级栏目二', 'is_last' => 1],
    ['id' => 5, 'pid' => 2, 'title' => '二级栏目三', 'is_last' => 1],
];

$tree = Tree::instance()->init($data);

// 通用 HTML / 数组
echo $tree->getTree(0);
echo $tree->getTreeUl(0, '<li value=@id>@name@childlist</li>');
$treeData = $tree->getTreeArray(0);
$list     = $tree->getTreeList($treeData);

// layui 组件：JSON 结构 / 完整 HTML / 统一响应
$data     = $tree->getLayuiTree(0, [3], '', OutputMode::Json);
$html     = $tree->getLayuiTree(0, [3], '', OutputMode::Html);
$response = $tree->getLayuiTree(0, [3], '', OutputMode::Response);

// 通过 TreeResponse 返回统一响应
return $tree->toResponse()->tree(0, '栏目树');
```

`getTree(0)` 输出带层级缩进的 `<option>`：

```html
<option value=1  >一级栏目一</option>
<option value=3  >&nbsp;├二级栏目一</option>
<option value=4  >&nbsp;└二级栏目二</option>
<option value=2  >一级栏目二</option>
<option value=5  >&nbsp;└二级栏目三</option>
```

## 下一步

- [配置](./config.md)：模块配置项、不可变 `TreeConfig` 与运行时覆盖
- [API 参考](./api.md)：完整方法签名、输出模式与占位符
- [常用示例](./examples.md)：下拉框、叶子节点控制、layui 三态输出、统一响应与完整增删改查
