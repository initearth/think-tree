<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree\Support;

/**
 * 节点 ID 归一化与集合判断工具。
 *
 * 统一将整数、字符串 ID 归一化为数组键，避免 "3" 与 3 在匹配时产生歧义。
 */
final class Ids
{
    /**
     * 将节点 ID 转换为数组键。
     */
    public static function key(int|string|float|bool|null $id): int|string
    {
        return is_int($id) ? $id : (string) $id;
    }

    /**
     * 将数组或逗号分隔字符串统一为 O(1) 查询的 ID 集合。
     *
     * @return array<int|string, true>
     */
    public static function normalize(mixed $ids): array
    {
        if (is_array($ids)) {
            $values = $ids;
        } elseif (is_string($ids)) {
            $values = $ids === '' ? [] : explode(',', $ids);
        } elseif (is_scalar($ids)) {
            $values = [$ids];
        } else {
            return [];
        }

        $set = [];
        foreach ($values as $key => $value) {
            if ($value === true) {
                $id = (string) $key;
            } elseif (is_scalar($value)) {
                $id = trim((string) $value);
            } else {
                continue;
            }

            if ($id !== '') {
                $set[self::key($id)] = true;
            }
        }

        return $set;
    }

    /**
     * 判断指定 ID 是否属于集合。
     *
     * @param array<int|string, true> $set
     */
    public static function contains(int|string $id, array $set): bool
    {
        return isset($set[self::key($id)]);
    }
}
