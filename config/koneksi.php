<?php

$localConfigPath = __DIR__ . '/database.local.php';
$localConfig = is_file($localConfigPath) ? require $localConfigPath : [];
$localConfig = is_array($localConfig) ? $localConfig : [];

$host = getenv('DB_HOST') ?: ($localConfig['host'] ?? '127.0.0.1');
$user = getenv('DB_USER') ?: ($localConfig['user'] ?? 'root');
$passwordFromEnvironment = getenv('DB_PASSWORD');
$password = $passwordFromEnvironment === false
    ? (string) ($localConfig['password'] ?? '')
    : $passwordFromEnvironment;
$database = getenv('DB_NAME') ?: ($localConfig['database'] ?? 'tubesbasdat');

try {
    $conn = mysqli_connect($host, $user, $password, $database);
} catch (mysqli_sql_exception $exception) {
    error_log('Database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Database tidak terhubung. Periksa server MySQL dan konfigurasi DB_HOST, DB_USER, DB_PASSWORD, serta DB_NAME.');
}

mysqli_set_charset($conn, "utf8mb4");

?>