<?php

declare(strict_types=1);

return [
    // 全局默认配置
    'default' => [
        // 数据字段映射：主键、父级、名称、最终栏目字段名
        'fields' => [
            'id'      => 'id',
            'pid'     => 'pid',
            'title'   => 'title',
            'is_last' => 'is_last',
        ],

        // 是否只允许选择最终栏目（叶子节点）
        'onlyleaf' => false,

        // 空格占位符
        'nbsp' => '&nbsp;',

        // 树型结构修饰符号，依次为：竖线、分支、末枝，可以换成图片
        'icon' => ['│', '├', '└'],
    ],
];