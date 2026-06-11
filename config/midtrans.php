<?php
if (!function_exists('loadEnv')) {
    function loadEnv($path) {
        if (!file_exists($path)) {
            return;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) {
                continue;
            }
            if (strpos($line, '=') === false) {
                continue;
            }
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            $value = trim($value, '"\'');
            if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
                putenv("{$name}={$value}");
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}

loadEnv(__DIR__ . '/../.env');

return [
    // Ganti dengan Server Key Sandbox Midtrans Anda
    'server_key' => $_ENV['MIDTRANS_SERVER_KEY'] ?? 'SB-Mid-server-sIonvtRigaUxYKGmK5d2lSIJ',
    // Ganti dengan Client Key Sandbox Midtrans Anda
    'client_key' => $_ENV['MIDTRANS_CLIENT_KEY'] ?? 'SB-Mid-client-UJJ5E4EsMLKNW-Ly',
    // Gunakan sandbox base URL untuk testing
    'api_base_url' => 'https://api.sandbox.midtrans.com',
    // Jika ingin memaksa redirect terhadap callback lokal, sesuaikan host Anda
    'callback_base_url' => null,
];
