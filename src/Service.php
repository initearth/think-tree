<?php

declare(strict_types=1);

namespace InitEarth\ThinkTree;

use InitEarth\ThinkTree\Config\TreeConfig;
use think\Service as ThinkService;

/**
 * ThinkPHP 8.1 服务注册入口。
 *
 * 合并包默认配置与应用配置，并向容器注册不可变配置对象。
 */
final class Service extends ThinkService
{
    public function register(): void
    {
        /** @var array<string, mixed> $defaults */
        $defaults = require __DIR__ . '/../config/think-tree.php';
        $raw      = $this->app->config->get(TreeConfig::KEY, []);
        $config   = array_replace_recursive($defaults, is_array($raw) ? $raw : []);

        $this->app->config->set($config, TreeConfig::KEY);
        $this->app->instance(TreeConfig::class, TreeConfig::fromArray($config));
    }
}
