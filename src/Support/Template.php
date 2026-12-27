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
     * @return array<string, string>
     */
    public static function placeholders(array $item, string $titleField): array
    {
        $placeholders = [];
        foreach ($item as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $placeholders['@' . $key] = (string) $value;
            }
        }

        if (array_key_exists($titleField, $item) && (is_scalar($item[$titleField]) || $item[$titleField] === null)) {
            $placeholders['@name'] = (string) $item[$titleField];
        }

        return $placeholders;
    }
}
