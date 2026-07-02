<?php
// Usa la variable de entorno DATABASE_URL si existe; si no, la cadena fija que me diste (pruebas locales)
$db_url = getenv('DATABASE_URL') ?: 'postgresql://gamehub_t2m0_user:KhbeB8dHES3lFFXlNbAuOObz15TQWP7s@dpg-d936aiojs32c73boer5g-a/gamehub_t2m0';

$db_parts = parse_url($db_url);
$host   = $db_parts['host'];
$port   = $db_parts['port'] ?? 5432;
$dbname = ltrim($db_parts['path'], '/');
$user   = $db_parts['user'];
$pass   = $db_parts['pass'];

try {
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}