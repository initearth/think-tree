<?php

declare(strict_types=1);

namespace think {
    class Container
    {
        private static ?Container $instance = null;

        /** @var array<string, mixed> */
        private array $instances = [];

        public static function getInstance(): self
        {
            return self::$instance ??= new self();
        }

        public function bound(string $abstract): bool
        {
            return array_key_exists($abstract, $this->instances);
        }

        public function make(string $abstract, array $vars = [], bool $newInstance = false): mixed
        {
            return $this->instances[$abstract] ?? null;
        }

        public function instance(string $abstract, mixed $instance): void
        {
            $this->instances[$abstract] = $instance;
        }

        public static function reset(): void
        {
            self::$instance = null;
        }
    }

    class Service
    {
        public function __construct(public mixed $app)
        {
        }

        public function register(): void
        {
        }
    }
}

namespace think\facade {
    class Config
    {
        /** @var array<string, mixed> */
        public static array $data = [];

        public static function get(?string $name = null, mixed $default = null): mixed
        {
            if ($name === null) {
                return self::$data;
            }

            return self::$data[$name] ?? $default;
        }

        public static function set(array $config, ?string $name = null): void
        {
            if ($name === null) {
                self::$data = $config;
                return;
            }

            self::$data[$name] = $config;
        }

        public static function reset(): void
        {
            self::$data = [];
        }
    }

    class Request
    {
        /** @var array<string, mixed> */
        public static array $params = [];

        public static string $action = 'index';

        public static function param(string $name = '', mixed $default = null): mixed
        {
            return self::$params[$name] ?? $default;
        }

        public static function action(): string
        {
            return self::$action;
        }

        public static function reset(): void
        {
            self::$params = [];
            self::$action = 'index';
        }
    }

    class Route
    {
        public static function buildUrl(string $url = '', array $vars = []): string
        {
            return $url;
        }
    }
}

namespace Initearth\ThinkResponse\http {
    final class JsonResponse
    {
        /**
         * @param array<string, mixed> $headers
         * @param array<string, mixed> $options
         */
        public function __construct(
            public mixed $payload,
            public string $message,
            public \BackedEnum|int $code,
            public array $headers,
            public array $options,
        ) {
        }
    }
}

namespace Initearth\ThinkResponse {
    use Initearth\ThinkResponse\http\JsonResponse;

    final class Response
    {
        /**
         * @param array<string, mixed> $headers
         * @param array<string, mixed> $options
         */
        public function success(
            mixed $data = null,
            string $message = '',
            \BackedEnum|int $code = 200,
            array $headers = [],
            array $options = []
        ): JsonResponse {
            return new JsonResponse($data, $message, $code, $headers, $options);
        }
    }
}
