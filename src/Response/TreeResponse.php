<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree\Response;

use BackedEnum;
use Initearth\ThinkResponse\http\JsonResponse;
use Initearth\ThinkResponse\Response as ThinkResponse;
use InitEarth\ThinkTree\Tree;
use InvalidArgumentException;

/**
 * 树形数据统一响应封装。
 *
 * 将 Tree 的各类输出经 think-response 渲染为统一的 JSON 响应结构。
 * 通常通过 `$tree->toResponse()` 获取，以复用已初始化的数据与配置。
 */
final readonly class TreeResponse
{
    /**
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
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
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function tree(
        int|string $myid = 0,
        string $message = '',
        BackedEnum|int $code = 200,
        array $headers = [],
        array $options = []
    ): JsonResponse {
        return $this->success($this->tree->getTreeArray($myid), $message, $code, $headers, $options);
    }

    /**
     * 返回带层级缩进的二维数组响应。
     *
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $options
     */
    public function list(
        int|string $myid = 0,
        ?string $field = null,
        string $message = '',
        BackedEnum|int $code = 200,
        array $headers = [],
        array $options = []
    ): JsonResponse {
        return $this->success(
            $this->tree->getTreeList($this->tree->getTreeArray($myid), $field),
            $message,
            $code,
            $headers,
            $options
        );
    }

    /**
     * 返回场景化的树形下拉选项 HTML 响应。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     * @param array<string, mixed>            $headers
     * @param array<string, mixed>            $options
     */
    public function select(
        int|string $myid = 0,
        mixed $selectedids = '',
        mixed $disabledids = '',
        ?string $scene = null,
        string $message = '',
        BackedEnum|int $code = 200,
        array $headers = [],
        array $options = []
    ): JsonResponse {
        return $this->success(
            ['html' => $this->tree->getLayuiSelect($myid, $selectedids, $disabledids, $scene)],
            $message,
            $code,
            $headers,
            $options
        );
    }

    /**
     * 返回指定 layui 组件的数据或 HTML 响应。
     *
     * 支持 `tree`、`treeTable`、`dropdown`（返回节点数据）以及 `nav`、`menu`（返回 `['html' => ...]`）。
     *
     * @param array<int|string, mixed>|string $selectedids
     * @param array<int|string, mixed>|string $disabledids
     * @param array<string, mixed>            $headers
     * @param array<string, mixed>            $options
     */
    public function layui(
        string $component,
        int|string $myid = 0,
        mixed $selectedids = '',
        mixed $disabledids = '',
        string $message = '',
        BackedEnum|int $code = 200,
        array $headers = [],
        array $options = []
    ): JsonResponse {
        $data = match ($component) {
            'tree'      => $this->tree->getLayuiTree($myid, $selectedids, $disabledids),
            'treeTable' => $this->tree->getLayuiTreeTable($myid, $selectedids, $disabledids),
            'dropdown'  => $this->tree->getLayuiDropdown($myid, $selectedids, $disabledids),
            'nav'       => ['html' => $this->tree->getLayuiNav($myid, $selectedids, $disabledids)],
            'menu'      => ['html' => $this->tree->getLayuiMenu($myid, $selectedids, $disabledids)],
            default     => throw new InvalidArgumentException(sprintf('不支持的 layui 组件：%s', $component)),
        };

        return $this->success($data, $message, $code, $headers, $options);
    }
}
