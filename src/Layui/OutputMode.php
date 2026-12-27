<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree\Layui;

/**
 * layui 组件输出模式。
 */
enum OutputMode: string
{
    /** 符合 layui 规范的数据结构（数组） */
    case Json = 'json';

    /** 符合 layui 规范的完整 HTML 结构（字符串） */
    case Html = 'html';

    /** 符合 think-response 规范的统一 JSON 响应（JsonResponse） */
    case Response = 'response';
}
