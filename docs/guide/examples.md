# 常用示例

以下示例共用同一份测试数据，可先初始化后按需调用不同方法。

## 准备数据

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
```

## 树形下拉框

默认模板输出 `<option>` 标签，`@spacer` 会根据层级生成缩进：

```php
$options = $tree->getTree(0);

// 指定选中与禁用的节点
$options = $tree->getTree(
    0,
    "<option value=@id @selected @disabled>@spacer@name</option>",
    [3],
    [4]
);
```

使用顶级栏目独立模板，例如给顶级栏目加上 `【顶级】` 前缀：

```php
$options = $tree->getTree(
    0,
    "<option value=@id @selected @disabled>@spacer@name</option>",
    '',
    '',
    '',
    "<option value=@id @selected @disabled>【顶级】@name</option>"
);
```

## 只允许选择最终栏目

某些场景下，上级栏目只用于分组，不能作为实际数据被选中。将 `onlyleaf` 配置为 `true` 后，包含子级的节点会输出 `disabled`，只有叶子节点可选。

### 通过配置数组启用

```php
use InitEarth\ThinkTree\Tree;

$tree = new Tree(['onlyleaf' => true]);
$tree->init($data);

echo $tree->getTree(0);
```

### 完整示例

```php
$data = [
    ['id' => 1, 'pid' => 0, 'title' => '新闻中心'],
    ['id' => 2, 'pid' => 1, 'title' => '公司新闻'],
    ['id' => 3, 'pid' => 1, 'title' => '行业新闻'],
    ['id' => 4, 'pid' => 0, 'title' => '关于我们'],
];

$tree = new Tree(['onlyleaf' => true]);
$tree->init($data);

echo $tree->getTree(0);
```

输出结果中，`新闻中心` 包含子级，因此带有 `disabled` 属性；`公司新闻`、`行业新闻`、`关于我们` 均为叶子节点，可以正常选中。

```html
<option value=1 disabled>新闻中心</option>
<option value=2>├─公司新闻</option>
<option value=3>└─行业新闻</option>
<option value=4>关于我们</option>
```

### 在配置文件中启用

```php
// config/think-tree.php（服务自动合并，只需覆盖的键）
return [
    'default' => [
        'onlyleaf' => true,
    ],
];
```

配置后无需再向 `getTree()` 传入额外参数，所有树形下拉框都会自动应用该规则。模板需包含 `@disabled` 占位符（默认模板已包含）。

### 使用 is_last 字段判断

如果数据中已有表示最终栏目的字段（如 `is_last`），可配置 `leaf_field` 优先使用该字段，而不再依赖是否存在子级：

```php
$tree = new Tree([
    'onlyleaf'   => true,
    'leaf_field' => 'is_last',
]);

$tree->init($data);
echo $tree->getTree(0);
```

此时 `is_last = 1` 的节点可选，`is_last = 0` 的节点输出 `disabled`。

::: warning 注意
`is_last` 需要在新增、删除、移动子级时由业务层同步维护，否则会出现判断错误。若无法保证该字段的一致性，建议留空 `leaf_field`，使用结构自动判断。
:::

### 完整增删改查示例 {#leaf-field-crud}

以下示例使用 `category` 表维护 `is_last` 字段，并结合 `leaf_field` 实现「内容只能挂到最终栏目，子栏目只能挂在非最终栏目」的业务规则。

#### 1. 数据表结构

```sql
CREATE TABLE `category` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `pid` int unsigned NOT NULL DEFAULT 0,
  `title` varchar(100) NOT NULL DEFAULT '',
  `is_last` tinyint(1) NOT NULL DEFAULT 1 COMMENT '是否最终栏目：1是 0否',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### 2. 读取：生成树形下拉框

```php
use app\model\Category;
use InitEarth\ThinkTree\Tree;

$data = Category::field('id,pid,title,is_last')->select()->toArray();

$tree = new Tree([
    'onlyleaf'   => true,
    'leaf_field' => 'is_last',
]);
$tree->init($data);

// 只有 is_last = 1 的栏目可选
echo $tree->getTree(
    0,
    '<option value=@id @selected @disabled>@spacer@name</option>',
    [$selectedId]
);
```

#### 3. 新增栏目

新增栏目只能挂在非最终栏目下；新增成功后，父栏目需要更新为非最终栏目。

```php
public function create(array $input): void
{
    $pid = (int) $input['pid'];

    if ($pid > 0) {
        $parent = Category::find($pid);
        if (!$parent) {
            throw new \RuntimeException('父栏目不存在');
        }
        if ($parent->is_last) {
            throw new \RuntimeException('最终栏目下不能再添加子栏目');
        }
    }

    Category::create([
        'pid'     => $pid,
        'title'   => $input['title'],
        'is_last' => 1, // 新栏目前默认为最终栏目
    ]);

    // 父栏目增加子级后变为非最终栏目
    if ($pid > 0) {
        Category::where('id', $pid)->update(['is_last' => 0]);
    }
}
```

#### 4. 修改栏目

修改父级时，需要同时刷新旧父级和新父级的 `is_last`，并禁止移动到自己的子孙节点下。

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

    // 刷新旧父级与新父级的 is_last
    if ($oldPid !== $newPid) {
        if ($oldPid > 0) {
            $this->refreshLast($oldPid);
        }
        if ($newPid > 0) {
            Category::where('id', $newPid)->update(['is_last' => 0]);
        }
    }
}

// 判断目标栏目是否为当前栏目的子孙节点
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

#### 5. 删除栏目

存在子栏目时不允许直接删除；删除最后一个子栏目后，父栏目恢复为最终栏目。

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

// 根据是否还有子级刷新 is_last
private function refreshLast(int $id): void
{
    $hasChild = Category::where('pid', $id)->count() > 0;
    Category::where('id', $id)->update(['is_last' => $hasChild ? 0 : 1]);
}
```

#### 6. 添加内容

发布内容时校验所选栏目必须是最终栏目：

```php
public function createArticle(int $categoryId, string $title): void
{
    $category = Category::find($categoryId);

    if (!$category || !$category->is_last) {
        throw new \RuntimeException('只能向最终栏目添加内容');
    }

    // Article::create([
    //     'category_id' => $categoryId,
    //     'title'       => $title,
    // ]);
}
```

::: tip 建议
如果无法保证 `is_last` 在每次增删改后都被正确维护，建议不要配置 `leaf_field`，直接让 Tree 按是否存在子级自动判断。
:::

## 树形 UL 列表

模板中的 `@childlist` 会输出子级列表，没有子级时为空：

```php
echo $tree->getTreeUl(0, '<li value=@id>@name@childlist</li>');

// 自定义包裹标签与属性
echo $tree->getTreeUl(
    0,
    '<li value=@id>@name@childlist</li>',
    '',
    '',
    'div',
    'class="tree-child"'
);
```

## 后台菜单

`getTreeMenu()` 会自动处理有子级节点的链接、图标与 class：

```php
echo $tree->getTreeMenu(0, '<li class="@class">
    <a href="@url">@name @caret</a>
    @childlist
</li>');
```

节点的 `url` 字段需为可被 `think\facade\Route::buildUrl()` 解析的地址，含子级时链接会变为 `javascript:;`。

## Layui 导航

`getLayuiNav()` 只输出循环项 `<li>` / `<dd>`，外层导航容器由调用方包裹。节点数据的 `url` 字段用于链接，`badge` 字段用于徽章（值为 `dot` 时输出小圆点）。

```php
$data = [
    ['id' => 1, 'pid' => 0, 'title' => '控制台', 'url' => '/admin/index'],
    ['id' => 2, 'pid' => 0, 'title' => '内容管理', 'url' => ''],
    ['id' => 3, 'pid' => 2, 'title' => '文章管理', 'url' => '/admin/article'],
    ['id' => 4, 'pid' => 2, 'title' => '分类管理', 'url' => '/admin/category', 'badge' => 'dot'],
];

$tree = Tree::instance()->init($data);
?>

<?= $tree->getLayuiNav(0, [3]) ?>
```

垂直导航（侧边栏）可在配置中启用 `layuinav.tree = true` 追加 `layui-nav-tree` 类，然后再补充 `layui-nav-side`：

```html
<ul class="layui-nav layui-nav-tree layui-nav-side">
    <?= $tree->getLayuiNav(0, [3], [4]) ?>
</ul>
```

生成的循环项类似：

```html
<li class="layui-nav-item"><a href="/admin/index">控制台</a></li>
<li class="layui-nav-item layui-nav-itemed">
  <a href="javascript:;">内容管理</a>
  <dl class="layui-nav-child">
    <dd class="layui-this"><a href="/admin/article">文章管理</a></dd>
    <dd class="layui-disabled">
      <a href="javascript:;">分类管理<span class="layui-badge-dot"></span></a>
    </dd>
  </dl>
</li>
```

- 选中节点追加 `layui-this`，其所有父级自动追加 `layui-nav-itemed` 展开
- 含子级的节点链接自动输出 `javascript:;`
- 禁用节点输出 `layui-disabled`，链接同样不可点击

渲染后按 layui 的用法调用 `layui.element.render('nav')`。

## Layui 基础菜单

`getLayuiMenu()` 只输出循环项 `<li>`，外层菜单容器由调用方包裹。含子级的节点默认渲染为纵向菜单组，节点 `menu_type` 设为 `parent` 时渲染为横向子菜单面板。

```php
$data = [
    ['id' => 1, 'pid' => 0, 'title' => '控制台', 'url' => '/admin/index', 'badge' => 8],
    ['id' => 2, 'pid' => 0, 'title' => '内容管理', 'url' => ''],
    ['id' => 3, 'pid' => 2, 'title' => '文章管理', 'url' => '/admin/article'],
    ['id' => 4, 'pid' => 2, 'title' => '分类管理', 'url' => '/admin/category', 'badge' => 'dot'],
    ['id' => 5, 'pid' => 0, 'title' => '系统设置', 'url' => '', 'menu_type' => 'parent'],
    ['id' => 6, 'pid' => 5, 'title' => '站点配置', 'url' => '/admin/config'],
];

$tree = Tree::instance()->init($data);
?>

<div class="layui-panel" style="width: 260px;">
    <?= $tree->getLayuiMenu(0, [3]) ?>
</div>
```

生成的循环项类似：

```html
<li lay-options="{&quot;id&quot;:1}">
  <div class="layui-menu-body-title">
    <a href="/admin/index">控制台<span class="layui-badge">8</span></a>
  </div>
</li>
<li class="layui-menu-item-group layui-menu-item-down" lay-options="{&quot;id&quot;:2,&quot;type&quot;:&quot;group&quot;}">
  <div class="layui-menu-body-title">
    <a href="javascript:;">内容管理</a><i class="layui-icon layui-icon-up"></i>
  </div>
  <ul>
    <li class="layui-menu-item-checked" lay-options="{&quot;id&quot;:3}">
      <div class="layui-menu-body-title"><a href="/admin/article">文章管理</a></div>
    </li>
    <li lay-options="{&quot;id&quot;:4}">
      <div class="layui-menu-body-title">
        <a href="/admin/category">分类管理<span class="layui-badge-dot"></span></a>
      </div>
    </li>
  </ul>
</li>
```

常用节点字段：

| 字段 | 说明 |
| --- | --- |
| `url` | 链接地址，处理规则与 `getLayuiNav()` 一致。 |
| `badge` | 徽章内容，值为 `dot` 时输出小圆点。 |
| `menu_type` | `group`（默认）纵向菜单组，`parent` 横向子菜单面板。 |
| `spread` | 为真时默认展开纵向菜单组。 |
| `allow_spread` | 为 `false` 时输出 `isAllowSpread: false`，禁止展开收缩。 |

大尺寸或手风琴效果直接加在容器上：

```html
<ul class="layui-menu layui-menu-lg">...</ul>
<ul class="layui-menu" lay-accordion>...</ul>
```

## Layui 树组件

`getLayuiTree()` 只返回 layui tree 所需的嵌套节点数据，节点自动映射为 layui tree 所需字段：

```php
$data = $tree->getLayuiTree(0, [3], [4]);
```

```html
<div id="category-tree"></div>
<script>
layui.use('tree', function () {
  layui.tree.render({
    elem: '#category-tree',
    data: <?= json_encode($data, JSON_UNESCAPED_UNICODE) ?>,
    showCheckbox: true
  });
});
</script>
```

节点 `spread` / `checked` / `disabled` / `href` 会同步到数据中。节点数据自带的 `checked`、`disabled` 字段会与 `$selectedids`、`$disabledids` 合并：

```php
$data = [
    ['id' => 1, 'pid' => 0, 'title' => '已选中栏目', 'checked' => true],
    ['id' => 2, 'pid' => 0, 'title' => '禁用栏目', 'disabled' => true],
];
```

## Layui 树表

`getLayuiTreeTable()` 只返回 layui treeTable 所需的嵌套节点数据，表格容器、`cols` 与初始化脚本由调用方实现：

```php
$data = $tree->getLayuiTreeTable(0);

layui.treeTable.render({
    elem: '#category-table',
    data: <?= json_encode($data, JSON_UNESCAPED_UNICODE) ?>,
    cols: [[
        {field: 'title', title: '名称', minWidth: 200},
        {field: 'id', title: 'ID', width: 80}
    ]]
});
```

## Layui 下拉菜单

`getLayuiDropdown()` 只返回 layui dropdown 所需的嵌套节点数据，触发元素与初始化脚本由调用方实现：

```php
$data = $tree->getLayuiDropdown(0);

layui.dropdown.render({
    elem: '#category-dropdown',
    data: <?= json_encode($data, JSON_UNESCAPED_UNICODE) ?>
});
```

- 含子级的节点自动输出 `type: 'group'`
- `menu_type = 'parent'` 的节点输出 `type: 'parent'`
- 徽章自动写入 `templet`，`url` 映射为 `href`

## 树形数组

`getTreeArray()` 返回嵌套数组，每个节点带有 `spacer` 与 `childlist`：

```php
$treeData = $tree->getTreeArray(0);

/*
[
    [
        'id'        => 1,
        'pid'       => 0,
        'title'     => '一级栏目一',
        'spacer'    => '',
        'childlist' => [
            ['id' => 3, 'pid' => 1, 'title' => '二级栏目一', ...],
        ],
    ],
]
*/
```

再将嵌套数组展开为带层级前缀的二维数组：

```php
$list = $tree->getTreeList($treeData);

foreach ($list as $item) {
    echo $item['title'];    // 已包含缩进前缀
    echo $item['haschild']; // 是否包含子级
}
```

## 父级与子级查询

构建面包屑时获取从根到当前节点的完整路径：

```php
// 获取所有父级（从根到直属父级）
$parents = $tree->getParents(6);

// 包含自身
$path = $tree->getParents(6, true);

// 仅获取 ID
$parentIds = $tree->getParentsIds(6, true);
```

删除分类时批量获取所有子孙节点：

```php
$childrenIds = $tree->getChildrenIds(1, true);

// 例如：Category::destroy($childrenIds);
```

::: tip 性能建议
建议先从数据库一次性取出全部分类数据并缓存，再交给 `init()` 使用，避免在递归过程中反复查询数据库。
:::

## 统一响应

在控制器中通过 `toResponse()` 直接返回 `initearth/think-response` 的统一 JSON 结构：

```php
public function index()
{
    $data = Db::name('category')->select()->toArray();
    $tree = Tree::instance()->init($data);

    return $tree->toResponse()->tree(0, '栏目树');
}

public function options()
{
    $tree = Tree::instance()->init($data);

    // index 场景禁用非最终栏目；返回 {"status":"success","code":200,"data":{"html":"<option ...>"},...}
    return $tree->toResponse()->select(0, '', '', 'index');
}

public function layuiTree()
{
    $tree = Tree::instance()->init($data);

    return $tree->toResponse()->layui('tree', 0, [3]);
}
```

`layui()` 支持 `tree`、`treeTable`、`dropdown`（返回节点数组）以及 `nav`、`menu`（返回 `['html' => ...]`）；非法组件名抛出 `InvalidArgumentException`。需要自定义响应数据时可调用 `success()`，各方法的 `message`、`code`、`headers`、`options` 参数均透传给 `think-response`。

## layui 组件三种输出模式

六个 `getLayui*()` 方法均可通过 `OutputMode` 指定输出形态：

```php
use InitEarth\ThinkTree\Layui\OutputMode;

$tree = Tree::instance()->init($data);

// 1. 符合 think-response 的统一响应（data 为 layui JSON 结构）
return $tree->getLayuiTree(0, [3], '', OutputMode::Response);
return $tree->getLayuiSelect(0, '', '', 'index', 'response');

// 2. 符合 layui 规范的 JSON 结构
$treeData = $tree->getLayuiTree(0, [3], '', OutputMode::Json);
$menuData = $tree->getLayuiMenu(0, [3], '', '', 0, 'json');

// 3. 符合 layui 规范的完整 HTML 结构（容器 + 循环项 + 渲染脚本）
$treeHtml = $tree->getLayuiTree(0, [3], '', OutputMode::Html);
$navHtml  = $tree->getLayuiNav(0, [3]);
$selectHtml = $tree->getLayuiSelect(0, '', '', 'index');
```

| 组件 | `Json` | `Html` |
| --- | --- | --- |
| `getLayuiNav` | 归一化嵌套节点数组 | `<ul class="layui-nav">` + `<li>/<dd>` + `element.render('nav')` |
| `getLayuiMenu` | 含 `type` / `templet` 的嵌套节点数组 | `<ul class="layui-menu">` + `<li>` |
| `getLayuiSelect` | `{value, title, selected, disabled, children}` 层级选项 | `<select>` + `<option>` |
| `getLayuiTree` | layui tree 节点数组 | `<div>` 容器 + `layui.tree.render()` |
| `getLayuiTreeTable` | layui treeTable 节点数组 | `<table>` 容器 + `layui.treeTable.render()` |
| `getLayuiDropdown` | layui dropdown 节点数组 | 触发 `<button>` + `layui.dropdown.render()` |

HTML 模式中的容器 ID、`lay-filter`、按钮文本、表格列等可通过 `config/think-tree.php` 各模块配置覆盖；脚本内 JSON 使用 `JSON_HEX_*` 转义，避免节点内容破坏 `<script>`。
