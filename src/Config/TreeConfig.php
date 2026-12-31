<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree\Config;

/**
 * 树形结构不可变配置对象。
 *
 * 由 ThinkPHP 8 服务在启动时从 config/think-tree.php 构建，也可直接由数组创建。
 */
final readonly class TreeConfig
{
    public const string KEY = 'think-tree';

    /** @var list<string> */
    public const array DEFAULT_ICON = ['│', '├', '└'];

    /** @var array<string, string> 字段映射键 => 默认字段名 */
    private const array DEFAULT_FIELDS = [
        'id'      => 'id',
        'pid'     => 'pid',
        'title'   => 'title',
        'is_last' => '',
    ];

    /** @var array<string, string> 字段映射键 => 旧版配置键名 / 属性名 */
    private const array FIELD_ALIASES = [
        'id'      => 'idname',
        'pid'     => 'pidname',
        'title'   => 'title',
        'is_last' => 'leaf_field',
    ];

    /** @param list<string> $icon */
    public function __construct(
        public string $idname = 'id',
        public string $pidname = 'pid',
        public string $title = 'title',
        public string $leafField = '',
        public bool $onlyleaf = false,
        public string $nbsp = '&nbsp;',
        public array $icon = self::DEFAULT_ICON,
    ) {
    }

    /**
     * 从 ThinkPHP 配置文件数组构建配置对象。
     *
     * @param array<string, mixed> $config
     */
    public static function fromArray(array $config = []): self
    {
        /** @var array<string, mixed> $default */
        $default = is_array($config['default'] ?? null) ? $config['default'] : [];

        $fields = self::resolveFields($default);
        $icon   = $default['icon'] ?? null;
        if (!is_array($icon) || count($icon) !== 3) {
            $icon = self::DEFAULT_ICON;
        }

        return new self(
            idname: $fields['id'],
            pidname: $fields['pid'],
            title: $fields['title'],
            leafField: $fields['is_last'],
            onlyleaf: is_bool($default['onlyleaf'] ?? null) ? $default['onlyleaf'] : false,
            nbsp: is_string($default['nbsp'] ?? null) ? $default['nbsp'] : '&nbsp;',
            icon: array_values(array_map(static fn (mixed $item): string => (string) $item, $icon)),
        );
    }

    /**
     * 返回应用覆盖后的新配置实例。
     *
     * @param array<string, mixed> $overrides
     */
    public function with(array $overrides = []): self
    {
        $fields = self::resolveFields($overrides, $this);
        $icon   = isset($overrides['icon']) && is_array($overrides['icon']) && count($overrides['icon']) === 3
            ? array_values(array_map(static fn (mixed $item): string => (string) $item, $overrides['icon']))
            : $this->icon;

        return new self(
            idname: $fields['id'],
            pidname: $fields['pid'],
            title: $fields['title'],
            leafField: $fields['is_last'],
            onlyleaf: is_bool($overrides['onlyleaf'] ?? null) ? $overrides['onlyleaf'] : $this->onlyleaf,
            nbsp: is_string($overrides['nbsp'] ?? null) ? $overrides['nbsp'] : $this->nbsp,
            icon: $icon,
        );
    }

    /**
     * 解析 fields 映射，并兼容旧版 idname / pidname / title / leaf_field 键名；
     * 旧版键名显式设置时优先于 fields 映射。
     *
     * @param array<string, mixed> $source
     * @return array<string, string>
     */
    private static function resolveFields(array $source, ?self $base = null): array
    {
        $fields = $base === null
            ? self::DEFAULT_FIELDS
            : [
                'id'      => $base->idname,
                'pid'     => $base->pidname,
                'title'   => $base->title,
                'is_last' => $base->leafField,
            ];

        $map = is_array($source['fields'] ?? null) ? $source['fields'] : [];
        foreach (self::FIELD_ALIASES as $field => $key) {
            $value = $map[$field] ?? $map[$key] ?? null;
            if (is_string($value) && $value !== '') {
                $fields[$field] = $value;
            }
        }

        foreach (self::FIELD_ALIASES as $field => $key) {
            $value = $source[$key] ?? null;
            if (is_string($value)) {
                $fields[$field] = $value;
            }
        }

        return $fields;
    }
}
