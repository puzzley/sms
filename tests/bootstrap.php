<?php

require_once __DIR__ . '/Support/LangStub.php';
require_once __DIR__ . '/Support/ModelNotFoundExceptionStub.php';

spl_autoload_register(function ($class) {
    $prefix = 'Puzzley\\SMS\\';
    if (strpos($class, $prefix) !== 0) {
        return;
    }

    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $srcPath = dirname(__DIR__) . '/src/' . $relative . '.php';
    if (is_file($srcPath)) {
        require $srcPath;
        return;
    }

    if (strpos($relative, 'Tests/') === 0) {
        $testPath = dirname(__DIR__) . '/tests/' . substr($relative, strlen('Tests/')) . '.php';
        if (is_file($testPath)) {
            require $testPath;
        }
    }
});

if (!function_exists('config')) {
    function config($key = null, $default = null)
    {
        $config = $GLOBALS['sms_test_config'] ?? [];

        if ($key === null) {
            return $config;
        }

        $segments = explode('.', $key);
        $value = $config;
        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }
}

if (!class_exists('Illuminate\\Support\\Facades\\Lang')) {
    class_alias('Puzzley\\SMS\\Tests\\Support\\LangStub', 'Illuminate\\Support\\Facades\\Lang');
}

if (!class_exists('Illuminate\\Database\\Eloquent\\ModelNotFoundException')) {
    class_alias('Puzzley\\SMS\\Tests\\Support\\ModelNotFoundExceptionStub', 'Illuminate\\Database\\Eloquent\\ModelNotFoundException');
}
