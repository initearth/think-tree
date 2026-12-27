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

    /** @var array<string, string> 组件模块名 => 配置文件键名 */
    private const array LAYUI_MODULES = [
        'nav'        => 'layuinav',
        'menu'       => 'layuimenu',
        'tree'       => 'layuitree',
        'tree_table' => 'layuitreetable',
        'dropdown'   => 'layuidropdown',
        'select'     => 'layuiselect',
    ];

    /**
     * @param array<string, array<string, mixed>> $layui
     * @param list<string>                        $icon
     */
    public function __construct(
        public string $idname = 'id',
        public string $pidname = 'pid',
        public string $title = 'title',
        public string $leafField = '',
        public bool $onlyleaf = false,
        public string $nbsp = '&nbsp;',
        public array $icon = self::DEFAULT_ICON,
        public array $layui = [],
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

        $layui = [];
        foreach (self::LAYUI_MODULES as $module => $key) {
            $layui[$module] = is_array($config[$key] ?? null) ? $config[$key] : [];
        }

        $icon = $default['icon'] ?? null;
        if (!is_array($icon) || count($icon) !== 3) {
            $icon = self::DEFAULT_ICON;
        }

        return new self(
            idname: is_string($default['idname'] ?? null) ? $default['idname'] : 'id',
            pidname: is_string($default['pidname'] ?? null) ? $default['pidname'] : 'pid',
            title: is_string($default['title'] ?? null) ? $default['title'] : 'title',
            leafField: is_string($default['leaf_field'] ?? null) ? $default['leaf_field'] : '',
            onlyleaf: is_bool($default['onlyleaf'] ?? null) ? $default['onlyleaf'] : false,
            nbsp: is_string($default['nbsp'] ?? null) ? $default['nbsp'] : '&nbsp;',
            icon: array_values(array_map(static fn (mixed $item): string => (string) $item, $icon)),
            layui: $layui,
        );
    }

    /**
     * 返回应用覆盖后的新配置实例。
     *
     * @param array<string, mixed> $overrides
     */
    public function with(array $overrides = []): self
    {
        $layui = $this->layui;
        foreach (self::LAYUI_MODULES as $module => $key) {
            $override = $overrides[$module] ?? $overrides[$key] ?? null;
            if (is_array($override)) {
                $layui[$module] = array_replace_recursive($layui[$module] ?? [], $override);
            }
        }

        $icon = isset($overrides['icon']) && is_array($overrides['icon']) && count($overrides['icon']) === 3
            ? array_values(array_map(static fn (mixed $item): string => (string) $item, $overrides['icon']))
            : $this->icon;

        return new self(
            idname: is_string($overrides['idname'] ?? null) ? $overrides['idname'] : $this->idname,
            pidname: is_string($overrides['pidname'] ?? null) ? $overrides['pidname'] : $this->pidname,
            title: is_string($overrides['title'] ?? null) ? $overrides['title'] : $this->title,
            leafField: is_string($overrides['leaf_field'] ?? null) ? $overrides['leaf_field'] : $this->leafField,
            onlyleaf: is_bool($overrides['onlyleaf'] ?? null) ? $overrides['onlyleaf'] : $this->onlyleaf,
            nbsp: is_string($overrides['nbsp'] ?? null) ? $overrides['nbsp'] : $this->nbsp,
            icon: $icon,
            layui: $layui,
        );
    }

    /**
     * 获取 layui 模块配置。
     *
     * @return mixed $key 为空时返回整个模块配置数组
     */
    public function getLayuiConfig(string $module, ?string $key = null, mixed $default = null): mixed
    {
        $config = $this->layui[$module] ?? [];

        if ($key === null) {
            return $config;
        }

        return array_key_exists($key, $config) ? $config[$key] : $default;
    }
}
