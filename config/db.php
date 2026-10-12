<?php

$host = getenv('DB_HOST') ?: 'localhost';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS') ?: '';
$database = getenv('DB_NAME') ?: 'lingualink_db';
$port = (int) (getenv('DB_PORT') ?: 3306);

$conn = new mysqli($host, $username, $password, $database, $port);

if ($conn->connect_error) {
    http_response_code(500);
    die('Database connection failed. Please check the database environment variables.');
}

$conn->set_charset('utf8mb4');
?>
