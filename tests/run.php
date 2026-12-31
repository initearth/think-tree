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
    same('title', $defaults->title);
    same('is_last', $defaults->leafField);
    same(['│', '├', '└'], $defaults->icon);

    $custom = $defaults->with(['fields' => ['id' => 'cid', 'is_last' => ''], 'onlyleaf' => true]);
    same('cid', $custom->idname);
    same(true, $custom->onlyleaf);
    same('', $custom->leafField);
    same('id', $defaults->idname, 'original config stays immutable');
});

test('fields mapping and init config overrides', static function (): void {
    $config = TreeConfig::fromArray([
        'default' => [
            'fields' => ['id' => 'cid', 'pid' => 'parent_id', 'title' => 'name', 'is_last' => 'leaf'],
        ],
    ]);
    same('cid', $config->idname);
    same('parent_id', $config->pidname);
    same('name', $config->title);
    same('leaf', $config->leafField);

    $merged = $config->with(['fields' => ['id' => 'key', 'is_last' => '']]);
    same('key', $merged->idname);
    same('parent_id', $merged->pidname);
    same('', $merged->leafField);
    same('cid', $config->idname, 'original config stays immutable');

    Request::reset();
    Config::reset();
    $tree = (new Tree($config))->init([
        ['cid' => 1, 'parent_id' => 0, 'name' => 'Root', 'leaf' => 0],
        ['cid' => 2, 'parent_id' => 1, 'name' => 'Child', 'leaf' => 1],
    ]);
    same([2], array_keys($tree->getChild(1)));
    same('Root', $tree->getParents(2)[0]['name']);
    contains('<option value=2  >&nbsp;└Child</option>', $tree->getTree(0, '<option value=@cid @selected @disabled>@spacer@name</option>'));

    $tree->init(sampleData(), ['fields' => ['id' => 'id', 'pid' => 'pid', 'title' => 'title', 'is_last' => '']]);
    same('id', $tree->getConfig()->idname);
    same('', $tree->getConfig()->leafField);
    same([3, 4], array_keys($tree->getChild(1)));
});

test('Service merges app config and registers TreeConfig', static function (): void {
    Config::reset();
    Config::set(['default' => ['fields' => ['id' => 'cid']]], TreeConfig::KEY);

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
        same('is_last', $resolved->leafField, 'package defaults remain merged');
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
    $tree = (new Tree(['fields' => ['id' => 'cid', 'pid' => 'parent_id', 'title' => 'name']]))->init([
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
    $cyclic = $tree->getTreeArray(1);
    same(1, count($cyclic), 'renderers terminate on cycles');
    same(1, count($cyclic[0]['childlist']));
    same(2, substr_count($tree->getTree(1), '<option'));
    same(2, substr_count($tree->getTreeUl(1, '<li>@name@childlist</li>'), '<li'));
    same(2, substr_count($tree->getTreeMenu(1, '<li>@name@childlist</li>'), '<li'));
    same(2, substr_count($tree->getTreeSpecial(1, '<a>@name</a>', '<s>@name</s>'), '<a>') + substr_count($tree->getTreeSpecial(1, '<a>@name</a>', '<s>@name</s>'), '<s>'));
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

    $onlyLeaf = makeTree(['onlyleaf' => true, 'fields' => ['is_last' => '']]);
    $html = $onlyLeaf->getTree(0);
    contains('<option value=1  disabled>', $html);
    contains('<option value=3  disabled>', $html, 'node with children disabled when is_last is empty');
    contains('<option value=6  >', $html);

    $byField = makeTree(['onlyleaf' => true, 'fields' => ['is_last' => 'is_last']]);
    contains('<option value=1  disabled>', $byField->getTree(0));
    notContains('<option value=3  disabled>', $byField->getTree(0));
});

test('getCurrentId merges into selection', static function (): void {
    $tree = makeTree();
    Request::$params = ['id' => '3'];
    same(3, $tree->getCurrentId());
    contains('<option value=3 selected >', $tree->getTree(0));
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

    $arr = $tree->getTreeArray(0, [3], [4]);
    same(2, count($arr));
    same(2, count($arr[0]['childlist']));
    same('&nbsp;├', $arr[0]['childlist'][0]['spacer']);
    same(true, $arr[0]['childlist'][0]['selected']);
    same(false, $arr[0]['childlist'][0]['disabled']);
    same(false, $arr[0]['childlist'][1]['selected']);
    same(true, $arr[0]['childlist'][1]['disabled']);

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

test('render supports html, json data and json string', static function (): void {
    $tree = makeTree();

    $html = $tree->render(InitEarth\ThinkTree\OutputMode::Html, 0, [3], [4]);
    same(true, is_string($html));
    contains('<option value=3 selected >&nbsp;├二级栏目一</option>', $html);
    contains('<option value=4  disabled>&nbsp;└二级栏目二</option>', $html);

    $data = $tree->render('json', 0, [3], [4]);
    same($tree->getTreeArray(0, [3], [4]), $data);
    same(true, $data[0]['childlist'][0]['selected']);
    same(true, $data[0]['childlist'][1]['disabled']);

    $json = $tree->render('json_string', 0, [3], [4]);
    same(true, is_string($json));
    same($data, json_decode($json, true, 512, JSON_THROW_ON_ERROR));
    contains('"selected":true', $json);

    $custom = $tree->render(InitEarth\ThinkTree\OutputMode::JsonString, 0, [3], [4], ['json_flags' => JSON_THROW_ON_ERROR]);
    same(true, is_string($custom));
    same($data, json_decode($custom, true, 512, JSON_THROW_ON_ERROR));

    try {
        $tree->render('unknown');
        throw new RuntimeException('expected ValueError for unknown output mode');
    } catch (ValueError) {
        // 非法输出模式应报错
    }
});

test('OutputMode::fromInput and Template placeholders', static function (): void {
    same(InitEarth\ThinkTree\OutputMode::Json, InitEarth\ThinkTree\OutputMode::fromInput(' JSON '));
    same(InitEarth\ThinkTree\OutputMode::JsonString, InitEarth\ThinkTree\OutputMode::fromInput(InitEarth\ThinkTree\OutputMode::JsonString));

    $placeholders = InitEarth\ThinkTree\Support\Template::placeholders(
        ['id' => 3, 'title' => '栏目', 'childlist' => []],
        'title',
        ['selected' => 'selected', 'spacer' => '└'],
        ['childlist' => true]
    );
    same(['@id' => '3', '@title' => '栏目', '@selected' => 'selected', '@spacer' => '└', '@name' => '栏目'], $placeholders);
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

        $treeRes = $res->tree(0, [3], [4], '栏目树', 200, ['X-Test' => '1'], ['pretty' => true]);
        same(2, count($treeRes->payload));
        same(true, $treeRes->payload[0]['childlist'][0]['selected']);
        same(true, $treeRes->payload[0]['childlist'][1]['disabled']);
        same('栏目树', $treeRes->message);
        same(200, $treeRes->code);
        same(['X-Test' => '1'], $treeRes->headers);
        same(['pretty' => true], $treeRes->options);

        $listRes = $res->list(0, 'title', [3], [4]);
        same(7, count($listRes->payload));
        same(' 一级栏目一', $listRes->payload[0]['title']);
        same(true, $listRes->payload[1]['selected']);
        same(true, $listRes->payload[4]['disabled']);

        $custom = $res->success(['ok' => true], '自定义');
        same(['ok' => true], $custom->payload);
        same('自定义', $custom->message);
    } finally {
        Container::reset();
    }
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
