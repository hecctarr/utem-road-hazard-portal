<?php
header("Content-Type: application/json; charset=utf-8");

$host = "127.0.0.1";
$user = "root";
$pass = "1234"; // <-- tukar ikut password MySQL root anda
$db   = "utem_hazard_db";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["ok" => false, "message" => "Database connection failed."]);
    exit;
}

$conn->set_charset("utf8mb4");