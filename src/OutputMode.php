<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree;

/**
 * 树形结构输出模式。
 */
enum OutputMode: string
{
    /** 树形下拉 HTML 字符串（getTree） */
    case Html = 'html';

    /** 树形结构 PHP 数组（getTreeArray，可直接作为 JSON 数据） */
    case Json = 'json';

    /** 树形结构 JSON 字符串 */
    case JsonString = 'json_string';

    /**
     * 将枚举或字符串解析为输出模式，非法模式抛出 ValueError。
     */
    public static function fromInput(self|string $mode): self
    {
        return $mode instanceof self ? $mode : self::from(strtolower(trim($mode)));
    }
}
