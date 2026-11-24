<?php
$servername = getenv('DB_HOST');
$dbname = getenv('DB_NAME');
$dbusername = getenv('DB_USER');
$dbpassword = getenv('DB_PASSWORD');

if (
    !is_string($servername) || $servername === ''
    || !is_string($dbname) || $dbname === ''
    || !is_string($dbusername) || $dbusername === ''
    || !is_string($dbpassword) || $dbpassword === ''
) {
    error_log('Database connection failed: required environment variables are missing.');
    http_response_code(500);
    exit('No se pudo conectar con la base de datos.');
}

try {
    $conn = new PDO(
        "mysql:host=$servername;dbname=$dbname;charset=utf8mb4",
        $dbusername,
        $dbpassword
    );
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $exception) {
    error_log('Database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('No se pudo conectar con la base de datos.');
}
