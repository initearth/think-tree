<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use InitEarth\ThinkTree\Config\TreeConfig;
use InitEarth\ThinkTree\Service;
use InitEarth\ThinkTree\Tree;
use think\Container;
use think\facade\Config;
use think\facade\Request;

/** @var list<array{string, callable}> $tests */
$tests = [];
function test(string $name, callable $callback): void
{
    global $tests;
    $tests[] = [$name, $callback];
}

function same(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(
            ($message !== '' ? $message . ': ' : '')
            . 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)
        );
    }
}

function contains(string $needle, string $haystack, string $message = ''): void
{
    if (!str_contains($haystack, $needle)) {
        throw new RuntimeException(($message !== '' ? $message . ': ' : '') . 'missing "' . $needle . '" in "' . $haystack . '"');
    }
}

function notContains(string $needle, string $haystack, string $message = ''): void
{
    if (str_contains($haystack, $needle)) {
        throw new RuntimeException(($message !== '' ? $message . ': ' : '') . 'unexpected "' . $needle . '" in "' . $haystack . '"');
    }
}

/**
 * @return list<array<string, mixed>>
 */
function sampleData(): array
{
    return [
        ['id' => 1, 'pid' => 0, 'title' => '一级栏目一', 'is_last' => 0],
        ['id' => 2, 'pid' => 0, 'title' => '一级栏目二', 'is_last' => 0],
        ['id' => 3, 'pid' => 1, 'title' => '二级栏目一', 'is_last' => 1],
        ['id' => 4, 'pid' => 1, 'title' => '二级栏目二', 'is_last' => 1],
        ['id' => 5, 'pid' => 2, 'title' => '二级栏目三', 'is_last' => 1],
        ['id' => 6, 'pid' => 3, 'title' => '三级栏目一', 'is_last' => 1],
        ['id' => 7, 'pid' => 3, 'title' => '三级栏目二', 'is_last' => 1],
    ];
}

function makeTree(array $options = []): Tree
{
    Request::reset();
    Config::reset();
    return (new Tree($options))->init(sampleData());
}

test('TreeConfig defaults and overrides', static function (): void {
    $defaults = TreeConfig::fromArray(require dirname(__DIR__) . '/config/think-tree.php');
    same('id', $defaults->idname);
    same('pid', $defaults->pidname);
    same(['│', '├', '└'], $defaults->icon);
    same('<a href="@url">@name@badge</a>', $defaults->getLayuiConfig('nav', 'itemtpl'));
    same('child', $defaults->getLayuiConfig('dropdown', 'children'));
    same('fallback', $defaults->getLayuiConfig('unknown', 'key', 'fallback'));

    $custom = $defaults->with(['idname' => 'cid', 'onlyleaf' => true, 'layuiselect' => ['leaf_field' => 'leaf']]);
    same('cid', $custom->idname);
    same(true, $custom->onlyleaf);
    same('id', $defaults->idname, 'original config stays immutable');
    same('leaf', $custom->getLayuiConfig('select', 'leaf_field'));
    same('<option value=@id @selected @disabled>@spacer@name</option>', $custom->getLayuiConfig('select', 'itemtpl'));
});

test('Service merges app config and registers TreeConfig', static function (): void {
    Config::reset();
    Config::set(['default' => ['idname' => 'cid'], 'layuinav' => ['itemtpl' => '<a>@name</a>']], TreeConfig::KEY);

    $app = new class {
        public object $config;
        public function __construct()
        {
            $this->config = new class {
                public function get(string $name, mixed $default = null): mixed
                {
                    return Config::get($name, $default);
                }
                public function set(array $config, string $name): void
                {
                    Config::set($config, $name);
                }
            };
        }
        public function instance(string $class, mixed $object): void
        {
            Container::getInstance()->instance($class, $object);
        }
    };

    try {
        (new Service($app))->register();
        $resolved = Container::getInstance()->make(TreeConfig::class);
        same(true, $resolved instanceof TreeConfig);
        same('cid', $resolved->idname);
        same('<a>@name</a>', $resolved->getLayuiConfig('nav', 'itemtpl'));
        same('children', $resolved->getLayuiConfig('tree', 'children'));
    } finally {
        Container::reset();
        Config::reset();
    }
});

test('indexed queries', static function (): void {
    $tree = makeTree();
    same([1, 2], array_keys($tree->getChild(0)));
    same([3, 4], array_keys($tree->getChild(1)));
    same([], $tree->getChild(99));
    same([3, 6, 7, 4], $tree->getChildrenIds(1));
    same([1, 3, 6, 7, 4], $tree->getChildrenIds(1, true));
    same([1], array_column($tree->getParent(3), 'id'));
    same([], $tree->getParent(1));
    same([1, 3], $tree->getParentsIds(6));
    same([1, 3, 6], $tree->getParentsIds(6, true));
    same('二级栏目一', $tree->getParents(6)[1]['title']);
});

test('custom field names and string/int ID normalization', static function (): void {
    Request::reset();
    Config::reset();
    $tree = (new Tree(['idname' => 'cid', 'pidname' => 'parent_id', 'title' => 'name']))->init([
        ['cid' => '10', 'parent_id' => '0', 'name' => 'Root'],
        ['cid' => '20', 'parent_id' => '10', 'name' => 'Child'],
    ]);
    same([10], array_keys($tree->getChild(0)));
    same([20], array_keys($tree->getChild('10')));
    same(['10'], $tree->getParentsIds('20'));
    same(['20'], $tree->getChildrenIds(10));
    contains('>&nbsp;└Child</option>', $tree->getTree(0, '<option value=@cid @selected @disabled>@spacer@name</option>', ['20']));
    contains('value=20 selected', $tree->getTree(0, '<option value=@cid @selected @disabled>@spacer@name</option>', [20]));
});

test('cycle protection', static function (): void {
    $tree = makeTree();
    $tree->init([
        ['id' => 1, 'pid' => 2, 'title' => 'A'],
        ['id' => 2, 'pid' => 1, 'title' => 'B'],
        ['id' => 3, 'pid' => 3, 'title' => 'Self'],
    ]);
    same([], $tree->getChild(3));
    same([1, 2], $tree->getChildrenIds(1, true));
    same([2], $tree->getParentsIds(1), 'stops when cycle returns to visited ancestor');
});

test('getTree render, spacer, selection, onlyleaf', static function (): void {
    $tree = makeTree();
    $html = $tree->getTree(0, '<option value=@id @selected @disabled>@spacer@name</option>', [3], [4]);
    contains('<option value=1  >一级栏目一</option>', $html);
    contains('<option value=3 selected >&nbsp;├二级栏目一</option>', $html);
    contains('<option value=4  disabled>&nbsp;└二级栏目二</option>', $html);
    contains('<option value=6  >&nbsp;│&nbsp;├三级栏目一</option>', $html);
    contains('<option value=7  >&nbsp;│&nbsp;└三级栏目二</option>', $html);

    $topTpl = $tree->getTree(0, '<option>@name</option>', '', '', '', '<option>【顶级】@name</option>');
    contains('<option>【顶级】一级栏目一</option>', $topTpl);
    contains('<option>【顶级】二级栏目一</option>', $topTpl, 'parent node uses toptpl');
    contains('<option>二级栏目三</option>', $topTpl, 'leaf child uses itemtpl');

    $onlyLeaf = makeTree(['onlyleaf' => true]);
    $html = $onlyLeaf->getTree(0);
    contains('<option value=1  disabled>', $html);
    contains('<option value=3  disabled>', $html, 'node with children disabled when no leaf_field');
    contains('<option value=6  >', $html);

    $byField = makeTree(['onlyleaf' => true, 'leaf_field' => 'is_last']);
    contains('<option value=1  disabled>', $byField->getTree(0));
    notContains('<option value=3  disabled>', $byField->getTree(0));
});

test('getCurrentId merges into selection', static function (): void {
    $tree = makeTree();
    Request::$params = ['id' => '3'];
    same(3, $tree->getCurrentId());
    contains('<option value=3 selected >', $tree->getTree(0));
    contains('layui-this', $tree->getLayuiNav(0));
    Request::$params = ['id' => 'abc'];
    same(null, $tree->getCurrentId());
});

test('getTreeUl nested childlist', static function (): void {
    $tree = makeTree();
    $html = $tree->getTreeUl(0, '<li data-id=@id>@name@childlist</li>', [3]);
    contains('<li data-id=1>一级栏目一<ul><li data-id=3>二级栏目一', $html);
    contains('<li data-id=6>三级栏目一</li>', $html);
    notContains('@childlist', $html);
});

test('getTreeMenu placeholders and URL resolution', static function (): void {
    Request::reset();
    $tree = (new Tree())->init([
        ['id' => 1, 'pid' => 0, 'title' => 'A', 'url' => 'admin/a'],
        ['id' => 2, 'pid' => 0, 'title' => 'B', 'url' => '', 'badge' => 'new'],
        ['id' => 3, 'pid' => 2, 'title' => 'C', 'url' => '/admin/c'],
    ]);
    $tpl = '<li class="@class"><a href="@url@addtabs">@name@caret@badge</a>@childlist</li>';
    $html = $tree->getTreeMenu(0, $tpl, [3]);
    contains('<a href="admin/a?ref=addtabs">A</a>', $html);
    contains('<a href="javascript:;">Bnew</a>', $html);
    contains('class=" treeview"', $html);
    contains('<a href="/admin/c?ref=addtabs">C</a>', $html);
    notContains('@class', $html);
    notContains('@url', $html);
});

test('getTreeSpecial and array helpers', static function (): void {
    $tree = makeTree();
    $html = $tree->getTreeSpecial(0, '<a>@name</a>', '<s>@name</s>', '', [2]);
    contains('<a>一级栏目一</a>', $html);
    contains('<s>一级栏目二</s>', $html);

    $arr = $tree->getTreeArray(0);
    same(2, count($arr));
    same(2, count($arr[0]['childlist']));
    same('&nbsp;├', $arr[0]['childlist'][0]['spacer']);

    $list = $tree->getTreeList($arr);
    same(7, count($list));
    same(' 一级栏目一', $list[0]['title']);
    same(1, $list[0]['haschild']);
    same(0, $list[4]['haschild']);

    $zero = (new Tree())->init([
        ['id' => 1, 'pid' => 0, 'title' => 'Root'],
        ['id' => 0, 'pid' => 1, 'title' => 'Zero'],
    ]);
    same(2, count($zero->getTreeList($zero->getTreeArray(0))), 'id=0 node is preserved');
});

test('LayuiNav output', static function (): void {
    $tree = (new Tree())->init([
        ['id' => 1, 'pid' => 0, 'title' => '控制台', 'url' => '/admin/index'],
        ['id' => 2, 'pid' => 0, 'title' => '内容管理', 'url' => ''],
        ['id' => 3, 'pid' => 2, 'title' => '文章管理', 'url' => '/admin/article'],
        ['id' => 4, 'pid' => 2, 'title' => '分类管理', 'url' => '/admin/category', 'badge' => 'dot'],
        ['id' => 5, 'pid' => 0, 'title' => '禁用项', 'url' => '/admin/disabled'],
    ]);
    $html = $tree->getLayuiNav(0, [3], [5]);
    contains('<li class="layui-nav-item"><a href="/admin/index">控制台</a></li>', $html);
    contains('<li class="layui-nav-item layui-nav-itemed"><a href="javascript:;">内容管理</a>', $html);
    contains('<dd class="layui-this"><a href="/admin/article">文章管理</a></dd>', $html);
    contains('<dd><a href="/admin/category">分类管理<span class="layui-badge-dot"></span></a></dd>', $html);
    contains('<li class="layui-nav-item layui-disabled"><a href="javascript:;">禁用项</a></li>', $html);
});

test('LayuiMenu output and safe lay-options', static function (): void {
    $tree = (new Tree())->init([
        ['id' => 1, 'pid' => 0, 'title' => '控制台', 'url' => '/admin/index', 'badge' => '<b>8</b>'],
        ['id' => 2, 'pid' => 0, 'title' => '内容管理', 'url' => '', 'allow_spread' => false],
        ['id' => 3, 'pid' => 2, 'title' => '文章管理', 'url' => '/admin/article'],
        ['id' => 5, 'pid' => 0, 'title' => '系统', 'url' => '', 'menu_type' => 'parent'],
        ['id' => 6, 'pid' => 5, 'title' => '配置', 'url' => '/admin/config'],
    ]);
    $html = $tree->getLayuiMenu(0, [3]);
    contains('lay-options="{&quot;id&quot;:1}"', $html);
    contains('<span class="layui-badge">&lt;b&gt;8&lt;/b&gt;</span>', $html);
    contains('lay-options="{&quot;id&quot;:2,&quot;type&quot;:&quot;group&quot;,&quot;isAllowSpread&quot;:false}"', $html);
    contains('layui-menu-item-down', $html);
    contains('layui-menu-item-checked', $html);
    contains('layui-menu-item-parent', $html);
    contains('&quot;isAllowSpread&quot;:false', $html);
    notContains('<b>8</b>', $html);
});

test('Layui data components', static function (): void {
    $tree = makeTree(['layuidropdown' => ['children' => 'child']]);
    $treeData = $tree->getLayuiTree(0, [3], [4]);
    same(2, count($treeData));
    same(true, $treeData[0]['spread'], 'parent expands when descendant selected');
    same(true, $treeData[0]['children'][0]['checked']);
    same(true, $treeData[0]['children'][1]['disabled']);

    $tableData = $tree->getLayuiTreeTable(0, [6]);
    same(true, $tableData[0]['spread'], 'parent expands when descendant selected');

    $dropdown = $tree->getLayuiDropdown(0);
    same('group', $dropdown[0]['type']);
    same('二级栏目一', $dropdown[0]['child'][0]['title']);
});

test('LayuiSelect scene rules', static function (): void {
    $tree = makeTree();
    $index = $tree->getLayuiSelect(0, '', '', 'index');
    contains('<option value=1  disabled>', $index);
    contains('<option value=3  >', $index);

    Request::$action = 'add';
    $form = $tree->getLayuiSelect(0, '', '', null);
    contains('<option value=1  >', $form);
    contains('<option value=3  disabled>', $form);
});

test('unified response via think-response', static function (): void {
    $tree = makeTree();
    try {
        $tree->toResponse();
        throw new RuntimeException('expected LogicException when think-response service is missing');
    } catch (LogicException) {
        // 未注册服务时应明确报错
    }

    Container::getInstance()->instance(
        Initearth\ThinkResponse\Response::class,
        new Initearth\ThinkResponse\Response()
    );

    try {
        $res = $tree->toResponse();
        same(true, $res instanceof InitEarth\ThinkTree\Response\TreeResponse);

        $treeRes = $res->tree(0, '栏目树', 200, ['X-Test' => '1'], ['pretty' => true]);
        same(2, count($treeRes->payload));
        same('栏目树', $treeRes->message);
        same(200, $treeRes->code);
        same(['X-Test' => '1'], $treeRes->headers);
        same(['pretty' => true], $treeRes->options);

        $listRes = $res->list(0, 'title');
        same(7, count($listRes->payload));
        same(' 一级栏目一', $listRes->payload[0]['title']);

        $selectRes = $res->select(0, '', '', 'index');
        contains('<option value=1  disabled>', $selectRes->payload['html']);

        $layuiRes = $res->layui('tree', 0, [3]);
        same(true, $layuiRes->payload[0]['children'][0]['checked']);

        $navRes = $res->layui('nav', 0);
        same(true, is_string($navRes->payload['html']));

        $custom = $res->success(['ok' => true], '自定义');
        same(['ok' => true], $custom->payload);
        same('自定义', $custom->message);

        try {
            $res->layui('unknown');
            throw new RuntimeException('expected InvalidArgumentException for unsupported component');
        } catch (InvalidArgumentException) {
            // 非法组件名应明确报错
        }
    } finally {
        Container::reset();
    }
});

test('three output modes for all six layui components', static function (): void {
    Container::getInstance()->instance(
        Initearth\ThinkResponse\Response::class,
        new Initearth\ThinkResponse\Response()
    );

    try {
        $tree = makeTree(['layuiselect' => ['name' => 'pid']]);

        // LayuiNav
        $navJson = $tree->getLayuiNav(0, [3], '', '', 0, InitEarth\ThinkTree\Layui\OutputMode::Json);
        same(1, $navJson[0]['id']);
        same('二级栏目一', $navJson[0]['children'][0]['title']);
        $navHtml = $tree->getLayuiNav(0, [3], '', '', 0, 'html');
        contains('<ul class="layui-nav" lay-filter="nav-0">', $navHtml);
        contains('layui-nav-itemed', $navHtml);
        contains('</ul><script>layui.use("element", function(){ layui.element.render("nav", "nav-0"); });</script>', $navHtml);
        $navRes = $tree->getLayuiNav(0, [3], '', '', 0, 'response');
        same(true, $navRes instanceof Initearth\ThinkResponse\http\JsonResponse);
        same($navJson, $navRes->payload);

        // LayuiMenu
        $menuJson = $tree->getLayuiMenu(0, [3], '', '', 0, 'json');
        same('group', $menuJson[0]['type']);
        $menuHtml = $tree->getLayuiMenu(0, [3], '', '', 0, 'html');
        contains('<ul class="layui-menu" lay-filter="menu-0">', $menuHtml);
        contains('lay-options=', $menuHtml);
        contains('</ul><script>layui.use("dropdown");</script>', $menuHtml);
        $menuRes = $tree->getLayuiMenu(0, [3], '', '', 0, 'response');
        same($menuJson, $menuRes->payload);

        // LayuiTree
        $treeJson = $tree->getLayuiTree(0, [3], '', 'json');
        same(true, $treeJson[0]['children'][0]['checked']);
        $treeHtml = $tree->getLayuiTree(0, [3], '', 'html');
        contains('<div id="tree-0" class="layui-tree-container" lay-filter="tree-0"></div>', $treeHtml);
        contains('layui.use("tree", function(){ layui.tree.render(', $treeHtml);
        contains('"checked":true', $treeHtml);
        $treeRes = $tree->getLayuiTree(0, [3], '', 'response');
        same($treeJson, $treeRes->payload);

        // LayuiTreeTable
        $tableJson = $tree->getLayuiTreeTable(0, [3], '', 'json');
        same(2, count($tableJson));
        $tableHtml = $tree->getLayuiTreeTable(0, [3], '', 'html');
        contains('<table id="tree_table-0" lay-filter="tree_table-0"></table>', $tableHtml);
        contains('layui.use("treeTable", function(){ layui.treeTable.render(', $tableHtml);
        contains('"cols":[{"field":"title"', $tableHtml);
        $tableRes = $tree->getLayuiTreeTable(0, [3], '', 'response');
        same($tableJson, $tableRes->payload);

        // LayuiDropdown
        $dropdownJson = $tree->getLayuiDropdown(0, [3], '', 'json');
        same('group', $dropdownJson[0]['type']);
        same('二级栏目一', $dropdownJson[0]['child'][0]['title']);
        $dropdownHtml = $tree->getLayuiDropdown(0, [3], '', 'html');
        contains('<button id="dropdown-0" type="button" class="layui-btn layui-btn-primary" lay-filter="dropdown-0">菜单</button>', $dropdownHtml);
        contains('layui.use("dropdown", function(){ layui.dropdown.render(', $dropdownHtml);
        $dropdownRes = $tree->getLayuiDropdown(0, [3], '', 'response');
        same($dropdownJson, $dropdownRes->payload);

        // LayuiSelect
        $selectJson = $tree->getLayuiSelect(0, '', '', 'index', 'json');
        same(true, $selectJson[0]['disabled']);
        same(false, $selectJson[0]['children'][0]['disabled']);
        same('二级栏目一', $selectJson[0]['children'][0]['title']);
        $selectHtml = $tree->getLayuiSelect(0, '', '', 'index', 'html');
        contains('<select name="pid" id="select-0">', $selectHtml);
        contains('<option value=1  disabled>', $selectHtml);
        contains('</select>', $selectHtml);
        $selectRes = $tree->getLayuiSelect(0, '', '', 'index', 'response');
        same($selectJson, $selectRes->payload);

        try {
            $tree->getLayuiTree(0, '', '', 'unknown');
            throw new RuntimeException('expected ValueError for unknown output mode');
        } catch (ValueError) {
            // 非法输出模式应报错
        }
    } finally {
        Container::reset();
    }
});

test('layui html scripts escape dangerous node content', static function (): void {
    $tree = (new Tree())->init([
        ['id' => 1, 'pid' => 0, 'title' => '</script><img src=x onerror=alert(1)>', 'url' => '/admin/index'],
    ]);
    $html = $tree->getLayuiTree(0, '', '', 'html');
    notContains('</script><img', $html);
    contains('\\u003C/script\\u003E', $html);
});

test('large dataset stays fast', static function (): void {
    $rows = [['id' => 0, 'pid' => 0, 'title' => 'Root']];
    for ($i = 1; $i <= 2000; $i++) {
        $rows[] = ['id' => $i, 'pid' => intdiv($i - 1, 10), 'title' => 'Node ' . $i];
    }
    $start = microtime(true);
    $tree = (new Tree())->init($rows);
    $html = $tree->getTree(0);
    $elapsed = microtime(true) - $start;
    same(2000, substr_count($html, '<option'));
    if ($elapsed > 2.0) {
        throw new RuntimeException(sprintf('rendering 2000 nodes took %.3fs', $elapsed));
    }
});

$failed = 0;
foreach ($tests as [$name, $callback]) {
    try {
        $callback();
        echo '[PASS] ' . $name . PHP_EOL;
    } catch (Throwable $e) {
        $failed++;
        echo '[FAIL] ' . $name . ': ' . $e->getMessage() . PHP_EOL;
    }
}

echo PHP_EOL . sprintf('%d/%d passed', count($tests) - $failed, count($tests)) . PHP_EOL;
exit($failed === 0 ? 0 : 1);
