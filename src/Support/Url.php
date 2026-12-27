<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree\Support;

use think\facade\Route;
use Throwable;

/**
 * 菜单链接解析工具。
 */
final class Url
{
    /**
     * 解析节点链接：空链接、含子级或禁用时返回占位地址；
     * 绝对地址、根路径、锚点和 javascript: 链接原样输出，其余交给 ThinkPHP 路由生成。
     */
    public static function resolve(string $url = '', bool $placeholder = false): string
    {
        $url = trim($url);
        if ($placeholder || $url === '') {
            return 'javascript:;';
        }

        if (
            str_contains($url, '://')
            || str_starts_with($url, '/')
            || str_starts_with($url, '#')
            || stripos($url, 'javascript:') === 0
        ) {
            return $url;
        }

        try {
            return (string) Route::buildUrl($url);
        } catch (Throwable) {
            return $url;
        }
    }
}
