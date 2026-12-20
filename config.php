<?php
// Konfigurasi utama. JANGAN isi API key di file ini.
// Isi API key & model di config.local.php (tidak ikut dikumpulkan) atau lewat environment variable.
if (!function_exists('env_or')) {
    function env_or(string $k, $default) {
        $v = getenv($k);
        return ($v !== false && $v !== '') ? $v : $default;
    }
}
$config = [
    'db' => [
        'host' => env_or('DB_HOST', '127.0.0.1'),
        'port' => (int) env_or('DB_PORT', 3306),
        'name' => env_or('DB_NAME', 'koperasi'),
        'user' => env_or('DB_USER', 'root'),
        'pass' => env_or('DB_PASS', ''),
    ],
    'ai' => [
        'url'     => 'https://omni.ib-center.com/v1/chat/completions',
        'key'     => env_or('OMNI_API_KEY', ''),
        'model'   => env_or('OMNI_MODEL', ''),
        'timeout' => 25, // detik; lewat dari ini dianggap AI gagal
    ],
    'token_ttl_jam' => 8,
];
if (is_file(__DIR__ . '/config.local.php')) {
    $config = array_replace_recursive($config, require __DIR__ . '/config.local.php');
}
return $config;
