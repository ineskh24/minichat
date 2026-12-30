<?php
declare(strict_types=1);

// Valeurs locales courantes de XAMPP et WampServer. Adaptez-les si nécessaire.
$dbHost = '127.0.0.1';
$dbName = 'minichat';
$dbUser = 'root';
$dbPassword = '';

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $dbUser, $dbPassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $exception) {
    http_response_code(500);
    exit('Connexion à la base de données impossible. Vérifiez config/database.php et le service MySQL.');
}
