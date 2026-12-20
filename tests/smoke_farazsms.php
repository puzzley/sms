<?php

$root = dirname(__DIR__);
$failures = [];

$phpFiles = [];
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);
foreach ($iterator as $file) {
    $path = $file->getPathname();
    if (strpos($path, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR) !== false) {
        continue;
    }
    if (strpos($path, DIRECTORY_SEPARATOR . '.git' . DIRECTORY_SEPARATOR) !== false) {
        continue;
    }
    if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
        $phpFiles[] = $path;
    }
}

foreach ($phpFiles as $phpFile) {
    exec('php -l ' . escapeshellarg($phpFile) . ' 2>&1', $output, $code);
    if ($code !== 0) {
        $failures[] = 'php -l failed for ' . $phpFile . ': ' . implode(' ', $output);
    }
    $output = [];
}

$driver = file_get_contents($root . '/src/Farazsms/Farazsms.php');
$required = [
    'https://api.iranpayamak.com',
    'Api-Key:',
    'Content-Type: application/json',
    'Accept: application/json',
    '/ws/v1/sms/simple',
    '/ws/v1/sms/pattern',
    'FARAZSMS' => null,
];
unset($required['FARAZSMS']);

foreach ($required as $needle) {
    if (strpos($driver, $needle) === false) {
        $failures[] = 'Farazsms driver is missing: ' . $needle;
    }
}

foreach (["'uname'", "'pass'", 'username=', 'password='] as $legacy) {
    if (strpos($driver, $legacy) !== false) {
        $failures[] = 'Farazsms driver still contains legacy authentication: ' . $legacy;
    }
}

$config = file_get_contents($root . '/src/config/sms.php');
foreach (['FARAZSMS_API_KEY', 'FARAZSMS_LINE_NUMBER', 'FARAZSMS_BASE_URL'] as $envKey) {
    if (strpos($config, $envKey) === false) {
        $failures[] = 'Config is missing env key: ' . $envKey;
    }
}

$readme = file_get_contents($root . '/README.md');
foreach (['FARAZSMS_API_KEY', 'Api-Key', 'https://docs.farazsms.com', 'https://api.iranpayamak.com'] as $needle) {
    if (strpos($readme, $needle) === false) {
        $failures[] = 'README is missing: ' . $needle;
    }
}

if ($failures) {
    fwrite(STDERR, "FarazSMS smoke verification failed:\n- " . implode("\n- ", $failures) . "\n");
    exit(1);
}

echo "FarazSMS smoke verification passed.\n";
