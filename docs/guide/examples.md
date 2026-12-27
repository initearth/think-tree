# 常用示例

以下示例共用同一份数据；可根据场景选择通用渲染、layui 三态输出或统一响应。

## 准备数据

```php
use InitEarth\ThinkTree\Tree;

$data = [
    ['id' => 1, 'pid' => 0, 'title' => '新闻中心', 'url' => '', 'is_last' => 0],
    ['id' => 2, 'pid' => 1, 'title' => '公司新闻', 'url' => '/admin/article', 'is_last' => 1],
    ['id' => 3, 'pid' => 1, 'title' => '行业新闻', 'url' => '/admin/article/industry', 'is_last' => 1],
    ['id' => 4, 'pid' => 0, 'title' => '关于我们', 'url' => '/admin/about', 'is_last' => 1],
];

$tree = Tree::instance()->init($data);
```

## 树形下拉框

```php
echo $tree->getTree(0);

// 指定选中与禁用节点
echo $tree->getTree(
    0,
    '<option value=@id @selected @disabled>@spacer@name</option>',
    [3],
    [4]
);

// 顶级栏目使用独立模板
echo $tree->getTree(
    0,
    '<option value=@id @selected @disabled>@spacer@name</option>',
    '',
    '',
    '',
    '<option value=@id @selected @disabled>【顶级】@name</option>'
);
```

输出为带层级缩进的 `<option>`：

```html
<option value=1 disabled>新闻中心</option>
<option value=2  >&nbsp;├公司新闻</option>
<option value=3  >&nbsp;└行业新闻</option>
<option value=4  >关于我们</option>
```

## 只允许选择最终栏目

`onlyleaf = true` 时，非最终栏目在 `getTree()` 中输出 `disabled`。默认按是否存在子级判断；配置 `leaf_field`（如 `is_last`）后优先读取该字段。

```php
$tree = new Tree([
    'onlyleaf'   => true,
    'leaf_field' => 'is_last',
]);
$tree->init($data);

// 仅 is_last = 1 的栏目可选
echo $tree->getTree(0);
```

也可以在 `config/think-tree.php` 中全局启用（服务启动时自动合并）：

```php
return [
    'default' => [
        'onlyleaf'   => true,
        'leaf_field' => 'is_last',
    ],
];
```

::: warning 维护 `is_last`
`is_last` 需要在新增、删除、移动子级时由业务层同步维护。若无法保证一致性，建议留空 `leaf_field`，让 Tree 按树结构自动判断。
:::

### 维护 is_last 的增删改查示例 {#leaf-field-crud}

表结构：

```sql
CREATE TABLE `category` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `pid` int unsigned NOT NULL DEFAULT 0,
  `title` varchar(100) NOT NULL DEFAULT '',
  `is_last` tinyint(1) NOT NULL DEFAULT 1 COMMENT '是否最终栏目：1是 0否',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

读取并生成下拉框（内容只能挂到最终栏目）：

```php
use app\model\Category;

$data = Category::field('id,pid,title,is_last')->select()->toArray();

$tree = new Tree(['onlyleaf' => true, 'leaf_field' => 'is_last']);
$tree->init($data);

echo $tree->getTree(0, '<option value=@id @selected @disabled>@spacer@name</option>', [$selectedId]);
```

新增栏目：父级必须为非最终栏目，新增后父级变为非最终栏目。

```php
public function create(array $input): void
{
    $pid = (int) $input['pid'];

    if ($pid > 0) {
        $parent = Category::find($pid);
        if (!$parent || $parent->is_last) {
            throw new \RuntimeException('父栏目不存在或已是最终栏目');
        }
    }

    Category::create([
        'pid'     => $pid,
        'title'   => $input['title'],
        'is_last' => 1,
    ]);

    if ($pid > 0) {
        Category::where('id', $pid)->update(['is_last' => 0]);
    }
}
```

修改栏目：禁止移动到自身或子孙节点下，并刷新旧父级与新父级的 `is_last`。

```php
public function update(int $id, array $input): void
{
    $category = Category::find($id);
    if (!$category) {
        throw new \RuntimeException('栏目不存在');
    }

    $oldPid = (int) $category->pid;
    $newPid = isset($input['pid']) ? (int) $input['pid'] : $oldPid;

    if ($newPid === $id || $this->isDescendant($id, $newPid)) {
        throw new \RuntimeException('不能将栏目移动到自身或子孙节点下');
    }

    if ($newPid > 0) {
        $parent = Category::find($newPid);
        if (!$parent || $parent->is_last) {
            throw new \RuntimeException('目标父栏目不存在或已是最终栏目');
        }
    }

    Category::where('id', $id)->update([
        'title' => $input['title'] ?? $category->title,
        'pid'   => $newPid,
    ]);

    if ($oldPid !== $newPid) {
        if ($oldPid > 0) {
            $this->refreshLast($oldPid);
        }
        if ($newPid > 0) {
            Category::where('id', $newPid)->update(['is_last' => 0]);
        }
    }
}

private function isDescendant(int $id, int $targetId): bool
{
    $pid = $targetId;
    while ($pid > 0) {
        if ($pid === $id) {
            return true;
        }
        $pid = (int) Category::where('id', $pid)->value('pid');
    }

    return false;
}
```

删除栏目：仅允许删除叶子栏目，删除后刷新父级状态。

```php
public function delete(int $id): void
{
    $category = Category::find($id);
    if (!$category) {
        return;
    }
    if (Category::where('pid', $id)->count() > 0) {
        throw new \RuntimeException('请先删除子栏目');
    }

    $pid = (int) $category->pid;
    $category->delete();

    if ($pid > 0) {
        $this->refreshLast($pid);
    }
}

private function refreshLast(int $id): void
{
    $hasChild = Category::where('pid', $id)->count() > 0;
    Category::where('id', $id)->update(['is_last' => $hasChild ? 0 : 1]);
}
```

## 树形 UL 与后台菜单

```php
// 嵌套 UL，@childlist 输出子级列表
echo $tree->getTreeUl(0, '<li value=@id>@name@childlist</li>');

// 自定义包裹标签
echo $tree->getTreeUl(0, '<li value=@id>@name@childlist</li>', '', '', 'div', 'class="tree-child"');

// 后台菜单，@url / @caret / @class / @addtabs 自动处理
echo $tree->getTreeMenu(0, '<li class="@class">
    <a href="@url">@name @caret</a>
    @childlist
</li>');
```

## 树形数组与查询结果

```php
$treeData = $tree->getTreeArray(0);        // 带 spacer 与 childlist 的嵌套数组
$list     = $tree->getTreeList($treeData); // 展开为带缩进的二维数组

$parents     = $tree->getParents(3);        // 从根到父级的路径
$parentIds   = $tree->getParentsIds(3, true);
$childrenIds = $tree->getChildrenIds(1);    // 获取某节点的全部子孙 ID
```

::: tip 性能建议
先从数据库一次性取出全部分类数据并缓存，再交给 `init()` 使用，避免在递归过程中反复查询数据库。
:::

## layui 组件三种输出

六个 `getLayui*()` 方法均支持 `OutputMode`（`'json'` / `'html'` / `'response'`），默认模式为 `tree`、`treeTable`、`dropdown` 返回 JSON，`nav`、`menu`、`select` 返回完整 HTML。

### 统一的用法

```php
use InitEarth\ThinkTree\Layui\OutputMode;

$tree = Tree::instance()->init($data);

// 1. think-response 统一响应（data 为 layui JSON 结构）
return $tree->getLayuiTree(0, [3], '', OutputMode::Response);
return $tree->getLayuiSelect(0, '', '', 'index', 'response');

// 2. 符合 layui 规范的 JSON 结构
$treeData = $tree->getLayuiTree(0, [3], '', OutputMode::Json);
$menuData = $tree->getLayuiMenu(0, [3], '', '', 0, mode: OutputMode::Json);

// 3. 符合 layui 规范的完整 HTML（容器 + 循环项 + 渲染脚本）
echo $tree->getLayuiTree(0, [3], '', OutputMode::Html);
echo $tree->getLayuiNav(0, [3]);
echo $tree->getLayuiSelect(0, '', '', 'index');
```

| 组件 | `Json` | `Html` |
| --- | --- | --- |
| `getLayuiNav` | 归一化嵌套节点数组 | `<ul class="layui-nav">` + `<li>/<dd>` + `element.render('nav')` |
| `getLayuiMenu` | 含 `type` / `templet` 的节点数组 | `<ul class="layui-menu">` + `<li>` |
| `getLayuiSelect` | `{value, title, selected, disabled, children}` | `<select>` + `<option>` |
| `getLayuiTree` | layui tree 节点数组 | `<div>` 容器 + `layui.tree.render()` |
| `getLayuiTreeTable` | layui treeTable 节点数组 | `<table>` 容器 + `layui.treeTable.render()` |
| `getLayuiDropdown` | layui dropdown 节点数组 | 触发 `<button>` + `layui.dropdown.render()` |

容器 ID、`lay-filter`、按钮文本、表格列等可通过 `config/think-tree.php` 的对应模块配置覆盖。

### 导航菜单与基础菜单

```php
$menu = [
    ['id' => 1, 'pid' => 0, 'title' => '控制台', 'url' => '/admin/index', 'badge' => 8],
    ['id' => 2, 'pid' => 0, 'title' => '内容管理', 'url' => ''],
    ['id' => 3, 'pid' => 2, 'title' => '文章管理', 'url' => '/admin/article'],
    ['id' => 4, 'pid' => 2, 'title' => '分类管理', 'url' => '/admin/category', 'badge' => 'dot'],
    ['id' => 5, 'pid' => 0, 'title' => '系统设置', 'url' => '', 'menu_type' => 'parent'],
    ['id' => 6, 'pid' => 5, 'title' => '站点配置', 'url' => '/admin/config'],
];
$tree = Tree::instance()->init($menu);

// 默认输出完整 HTML，直接放到页面即可
echo $tree->getLayuiNav(0, [3]);

// 侧边栏导航：配置 nav.tree = true 时追加 layui-nav-tree
echo $tree->getLayuiNav(0, [3]);

// 基础菜单，支持 menu.size = 'lg' / menu.accordion = true
echo '<div class="layui-panel" style="width: 260px;">' . $tree->getLayuiMenu(0, [3]) . '</div>';
```

选中节点自动高亮（`layui-this` / `layui-menu-item-checked`），含选中子孙的父级自动展开；`badge` 为 `dot` 时输出小圆点。节点还可使用 `menu_type`、`spread`、`allow_spread` 等字段控制菜单组行为。

### 树形下拉

```php
// 默认输出完整 <select>，name/id/class/lay-filter 由 layuiselect 配置决定
echo $tree->getLayuiSelect(0, [3], '', 'index');

// 需要自定义前端组件时使用层级选项 JSON
$options = $tree->getLayuiSelect(0, [3], '', 'index', OutputMode::Json);
```

`index` 场景禁用 `is_last = 0`（只能选最终栏目）；`add` / `edit` / `create` / `update` 场景禁用 `is_last = 1`（只能选非最终栏目）。省略场景时由当前请求 action 推断，CLI 按 `index` 处理。

### tree / treeTable / dropdown

```php
// 默认返回 JSON 数据，自行传给 layui 渲染
$treeData = $tree->getLayuiTree(0, [3], [4]);
$tableData = $tree->getLayuiTreeTable(0);
$dropdownData = $tree->getLayuiDropdown(0);

// 或直接输出包含容器与渲染脚本的完整 HTML
echo $tree->getLayuiTree(0, [3], [4], OutputMode::Html);
echo $tree->getLayuiTreeTable(0, '', '', OutputMode::Html);
echo $tree->getLayuiDropdown(0, '', '', OutputMode::Html);
```

HTML 模式生成的代码可直接用于页面，脚本内的 JSON 经 `JSON_HEX_*` 转义，避免节点文本破坏 `<script>` 标签。需要由前端接管渲染时，可只用 `Json` 模式：

```html
<div id="category-tree"></div>
<script>
layui.use('tree', function () {
  layui.tree.render({
    elem: '#category-tree',
    data: <?= json_encode($treeData, JSON_UNESCAPED_UNICODE) ?>,
    showCheckbox: true
  });
});
</script>
```

节点数据自带的 `checked`、`disabled` 字段会与 `$selectedids`、`$disabledids` 合并；`dropdown` 中徽章写入 `templet`，`url` 映射为 `href`。

## 统一响应

控制器中可通过 `toResponse()` 直接返回 `initearth/think-response` 的统一 JSON 结构（宿主需注册 `Initearth\ThinkResponse\Service`）：

```php
use InitEarth\ThinkTree\Tree;

public function index()
{
    $tree = Tree::instance()->init($data);

    return $tree->toResponse()->tree(0, '栏目树');
}

public function options()
{
    $tree = Tree::instance()->init($data);

    // data.html 为下拉选项 HTML
    return $tree->toResponse()->select(0, '', '', 'index');
}

public function layuiTree()
{
    $tree = Tree::instance()->init($data);

    return $tree->toResponse()->layui('tree', 0, [3]);
}
```

`toResponse()` 还提供 `list()`、`success()`；所有方法均支持 `message`、`code`（`BackedEnum|int`）、`headers`、`options` 并透传给 `think-response`。六种 layui 组件也可直接返回统一响应：

```php
return $tree->getLayuiDropdown(0, '', '', 'response');
```
