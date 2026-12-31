<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree\Config;

/**
 * 树形结构不可变配置对象。
 *
 * 由 ThinkPHP 8 服务从 config/think-tree.php 构建，也可直接由数组创建。
 */
final readonly class TreeConfig
{
    public const string KEY = 'think-tree';

    /** @var list<string> */
    public const array DEFAULT_ICON = ['│', '├', '└'];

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
     * 从 ThinkPHP 配置文件数组构建配置对象（读取 default 段）。
     *
     * @param array<string, mixed> $config
     */
    public static function fromArray(array $config = []): self
    {
        /** @var array<string, mixed> $default */
        $default = is_array($config['default'] ?? null) ? $config['default'] : [];

        return self::resolve($default);
    }

    /**
     * 返回应用覆盖后的新配置实例。
     *
     * @param array<string, mixed> $overrides
     */
    public function with(array $overrides = []): self
    {
        return self::resolve($overrides, $this);
    }

    /**
     * 统一解析 fields 映射与基础配置选项。
     *
     * @param array<string, mixed> $source
     */
    private static function resolve(array $source, ?self $base = null): self
    {
        /** @var array<string, mixed> $fields */
        $fields = is_array($source['fields'] ?? null) ? $source['fields'] : [];
        $icon   = $source['icon'] ?? null;

        return new self(
            idname: is_string($fields['id'] ?? null) ? $fields['id'] : ($base?->idname ?? 'id'),
            pidname: is_string($fields['pid'] ?? null) ? $fields['pid'] : ($base?->pidname ?? 'pid'),
            title: is_string($fields['title'] ?? null) ? $fields['title'] : ($base?->title ?? 'title'),
            leafField: is_string($fields['is_last'] ?? null) ? $fields['is_last'] : ($base?->leafField ?? ''),
            onlyleaf: is_bool($source['onlyleaf'] ?? null) ? $source['onlyleaf'] : ($base?->onlyleaf ?? false),
            nbsp: is_string($source['nbsp'] ?? null) ? $source['nbsp'] : ($base?->nbsp ?? '&nbsp;'),
            icon: is_array($icon) && count($icon) === 3
                ? array_values(array_map(static fn (mixed $item): string => (string) $item, $icon))
                : ($base?->icon ?? self::DEFAULT_ICON),
        );
    }
}
