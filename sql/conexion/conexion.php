<?php
$host = '127.0.0.1';
$database = 'gestio_notes';
$dbUsername = 'root';
$dbPassword = '';

try {
    // Las consultas fallidas lanzan excepciones y los resultados se devuelven como arrays asociativos.
    $conn = new PDO(
        "mysql:host=$host;dbname=$database;charset=utf8mb4",
        $dbUsername,
        $dbPassword,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    error_log('Database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('No se pudo conectar con la base de datos. Comprueba que MySQL está iniciado y la configuración es correcta.');
}
