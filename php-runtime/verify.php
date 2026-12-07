<?php

declare(strict_types=1);

function requireCapability(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

requireCapability(PHP_MAJOR_VERSION === 8 && PHP_MINOR_VERSION === 3, 'Expected PHP 8.3');

foreach ([
    'bcmath', 'ctype', 'curl', 'dom', 'fileinfo', 'gd', 'iconv', 'intl',
    'json', 'libxml', 'mbstring', 'mysqli', 'openssl', 'pdo_mysql', 'session',
    'SimpleXML', 'sodium', 'xml', 'xmlreader', 'xmlwriter', 'Zend OPcache',
    'zip', 'zlib',
] as $extension) {
    requireCapability(extension_loaded($extension), "Missing PHP extension: $extension");
}

$gd = gd_info();
foreach (['JPEG Support', 'PNG Support', 'FreeType Support'] as $feature) {
    requireCapability($gd[$feature] ?? false, "Missing GD feature: $feature");
}
requireCapability(! ($gd['WebP Support'] ?? false), 'GD WebP support changed');
requireCapability(in_array('mysql', PDO::getAvailableDrivers(), true), 'Missing PDO MySQL driver');
requireCapability(str_starts_with(mysqli_get_client_info(), 'mysqlnd'), 'Expected mysqli to use mysqlnd');
requireCapability(posix_geteuid() !== 0, 'Expected PHP to run as a non-root user');

requireCapability((bool) ini_get('opcache.enable'), 'OPcache is disabled');
requireCapability(! (bool) ini_get('opcache.validate_timestamps'), 'Unexpected production OPcache timestamp checks');
requireCapability(! (bool) ini_get('opcache.enable_cli'), 'CLI OPcache should be disabled');
requireCapability((string) ini_get('opcache.jit_buffer_size') === '0', 'JIT should be disabled');
if (PHP_SAPI === 'fpm-fcgi') {
    requireCapability((opcache_get_status(false)['opcache_enabled'] ?? false), 'FPM OPcache is inactive');
}

$bundle = '/etc/ssl/certs/ca-certificates.crt';
requireCapability(is_readable($bundle) && filesize($bundle) > 0, 'Missing CA certificate bundle');
foreach (['openssl.cafile', 'curl.cainfo'] as $setting) {
    requireCapability(ini_get($setting) === $bundle, "$setting does not use the runtime CA bundle");
}

if (PHP_SAPI === 'cli' && getenv('PHP_RUNTIME_VERIFY_HTTPS') === '1') {
    $request = curl_init('https://example.com/');
    curl_setopt_array($request, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FAILONERROR => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
    ]);
    requireCapability(curl_exec($request) !== false, 'Verified HTTPS request failed: ' . curl_error($request));
    echo 'Verified outbound HTTPS', PHP_EOL;
}

echo 'PHP ', PHP_VERSION, ' (', PHP_SAPI, ') runtime verification passed', PHP_EOL;
