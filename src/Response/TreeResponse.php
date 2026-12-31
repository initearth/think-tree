<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree\Response;

use BackedEnum;
use Initearth\ThinkResponse\http\JsonResponse;
use Initearth\ThinkResponse\Response as ThinkResponse;
use InitEarth\ThinkTree\Tree;

/**
 * 树形数据统一响应封装。
 *
 * 将 Tree 的各类输出经 think-response 渲染为统一的 JSON 响应结构。
 * 通常通过 `$tree->toResponse()` 获取，以复用已初始化的数据与配置。
 */
final readonly class TreeResponse
{
    public function __construct(
        private Tree $tree,
        private ThinkResponse $response,
    ) {
    }

    /**
     * 统一成功响应入口，可透传 think-response 的全部参数。
     *
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function success(
        mixed $data,
        string $message = '',
        BackedEnum|int $code = 200,
        array $headers = [],
        array $options = []
    ): JsonResponse {
        return $this->response->success($data, $message, $code, $headers, $options);
    }

    /**
     * 返回树形数组响应。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     * @param array<string, mixed>            $headers
     * @param array<string, mixed>            $options
     */
    public function tree(
        int|string $myid = 0,
        mixed $selectedids = '',
        mixed $disabledids = '',
        string $message = '',
        BackedEnum|int $code = 200,
        array $headers = [],
        array $options = []
    ): JsonResponse {
        return $this->success(
            $this->tree->getTreeArray($myid, $selectedids, $disabledids),
            $message,
            $code,
            $headers,
            $options
        );
    }

    /**
     * 返回带层级缩进的二维数组响应。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     * @param array<string, mixed>            $headers
     * @param array<string, mixed>            $options
     */
    public function list(
        int|string $myid = 0,
        ?string $field = null,
        mixed $selectedids = '',
        mixed $disabledids = '',
        string $message = '',
        BackedEnum|int $code = 200,
        array $headers = [],
        array $options = []
    ): JsonResponse {
        return $this->success(
            $this->tree->getTreeList($this->tree->getTreeArray($myid, $selectedids, $disabledids), $field),
            $message,
            $code,
            $headers,
            $options
        );
    }
}
