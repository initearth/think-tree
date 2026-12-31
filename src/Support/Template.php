<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree\Support;

/**
 * 模板占位符构建工具。
 */
final class Template
{
    /**
     * 将节点数组转换为 @字段名 => 字符串值 的占位符映射，并始终提供 @name 别名。
     *
     * @param array<string, mixed> $item
     * @param array<string, mixed> $extra 额外占位符（如 selected / disabled / spacer）
     * @param array<string, true>  $skip  跳过的字段名（同时作用于 $item 与 $extra）
     * @return array<string, string>
     */
    public static function placeholders(
        array $item,
        string $titleField,
        array $extra = [],
        array $skip = []
    ): array {
        $placeholders = [];
        foreach ($item as $key => $value) {
            if (!isset($skip[$key]) && (is_scalar($value) || $value === null)) {
                $placeholders['@' . $key] = (string) $value;
            }
        }

        foreach ($extra as $key => $value) {
            if (!isset($skip[$key])) {
                $placeholders['@' . $key] = (string) $value;
            }
        }

        if (!isset($skip[$titleField]) && array_key_exists($titleField, $item)) {
            $value = $item[$titleField];
            if (is_scalar($value) || $value === null) {
                $placeholders['@name'] = (string) $value;
            }
        }

        return $placeholders;
    }
}
