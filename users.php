<?php
header("Content-Type: application/json; charset=utf-8");
session_start();

// Hanya PPP Admin yang dah login boleh tengok senarai akaun
if (($_SESSION["user"]["role"] ?? "") !== "admin") {
    http_response_code(403);
    echo json_encode(["ok" => false, "message" => "Admin sahaja."]);
    exit;
}

require_once __DIR__ . "/db.php";

// password_hash sengaja tak dihantar ke browser
$res = $conn->query("SELECT id, name, email, phone, role, active FROM users ORDER BY role, id");
if (!$res) {
    http_response_code(500);
    echo json_encode(["ok" => false, "message" => "Failed to load users."]);
    exit;
}

$users = [];
while ($row = $res->fetch_assoc()) {
    $row["active"] = (int)$row["active"];
    $users[] = $row;
}

echo json_encode(["ok" => true, "users" => $users]);
