<?php
$host = "localhost";
$user = "root";
$pass = "Gedeon123";
$db   = "printer_db";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("❌ Conexión fallida: " . $conn->connect_error);
}