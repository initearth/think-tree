<?php

// +----------------------------------------------------------------------
// | think-tree 配置文件
// +----------------------------------------------------------------------

return [
    // 全局默认配置
    'default' => [
        // 主键字段名称
        'idname' => 'id',

        // 父级字段名称
        'pidname' => 'pid',

        // 名称字段名称，也可以是 name
        'title' => 'title',

        // 最终栏目判断字段，如 is_last；留空时按是否存在子级判断
        'leaf_field' => '',

        // 是否只允许选择最终栏目（叶子节点）
        'onlyleaf' => false,

        // 空格占位符
        'nbsp' => '&nbsp;',

        // 树型结构修饰符号，依次为：竖线、分支、末枝，可以换成图片
        'icon' => ['│ ', '├ ', '└ '],
    ],

    // layui 导航菜单
    'layuinav' => [
        // 菜单项模板
        'itemtpl' => '<a href="@url">@name@badge</a>',
    ],

    // layui 基础菜单
    'layuimenu' => [
        // 菜单标题模板
        'itemtpl' => '<a href="@url">@name@badge</a>',
    ],

    // layui 树组件
    'layuitree' => [
        // 子级字段名称
        'children' => 'children',
    ],

    // layui 树表组件
    'layuitreetable' => [
        // 子级字段名称
        'children' => 'children',
    ],

    // layui 下拉菜单
    'layuidropdown' => [
        // 子级字段名称
        'children' => 'child',
    ],

    // layui 树形下拉
    'layuiselect' => [
        // 条目模板
        'itemtpl' => '<option value=@id @selected @disabled>@spacer@name</option>',

        // 最终栏目字段名：index 禁用值为 0 的节点，add/edit 禁用值为 1 的节点
        'leaf_field' => 'is_last',
    ],
];
