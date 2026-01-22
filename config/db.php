<?php
$host = getenv('DB_HOST') ?: 'localhost';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';
$dbname = getenv('DB_NAME') ?: 'pariwisata_db';

$conn = new mysqli($host, $user, $pass, $dbname);
$db_connected = !$conn->connect_error;
?>
