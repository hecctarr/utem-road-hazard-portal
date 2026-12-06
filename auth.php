<?php
require_once "db.php";
session_start();

$raw = file_get_contents("php://input");
$data = json_decode($raw, true) ?? [];
$action = $data["action"] ?? "";

// Seed 3 akaun awal jika jadual users kosong (untuk ujian pantas)
$countRes = $conn->query("SELECT COUNT(*) AS total FROM users");
$totalUsers = (int)($countRes->fetch_assoc()["total"] ?? 0);

if ($totalUsers === 0) {
    $seeds = [
        ["D032510226", "Muhammad Ammar Hariz Bin Yazid Hamdi", "d032510226@student.utem.edu.my", "012-3456789", "reporter",   password_hash("password123", PASSWORD_DEFAULT), 1],
        ["PPP-PIC-01", "Ir. Ts. Hjh Azlianor / PPP PIC",        "ppp.admin@utem.edu.my",          "06-2702000",  "admin",      password_hash("admin12345",  PASSWORD_DEFAULT), 1],
        ["CON-UTEM-01", "Syarikat Pembinaan Jalan Melaka Sdn. Bhd.", "dispatch@spjmelaka.com.my",  "06-2882211",  "contractor", password_hash("vendor12345", PASSWORD_DEFAULT), 1],
    ];
    $seedStmt = $conn->prepare("INSERT IGNORE INTO users (id, name, email, phone, role, password_hash, active) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($seeds as $s) {
        $seedStmt->bind_param("ssssssi", $s[0], $s[1], $s[2], $s[3], $s[4], $s[5], $s[6]);
        $seedStmt->execute();
    }
    $seedStmt->close();
}

if ($action === "logout") {
    $_SESSION = [];
    session_destroy();
    echo json_encode(["ok" => true]);
    exit;
}

if ($action === "register") {
    $name   = strtoupper(trim($data["name"] ?? ""));
    $matric = strtoupper(trim($data["matric_no"] ?? ($data["matric"] ?? ($data["id"] ?? ""))));
    $phone  = trim($data["phone"] ?? "");
    $email  = strtolower(trim($data["email"] ?? ""));
    $pw     = $data["password"] ?? "";

    if (!$name || !$matric || !$phone || !$email || !$pw) {
        http_response_code(400);
        echo json_encode(["ok" => false, "message" => "All fields marked * are required."]);
        exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(["ok" => false, "message" => "Please enter a valid email address."]);
        exit;
    }
    if (strlen($pw) < 8) {
        http_response_code(400);
        echo json_encode(["ok" => false, "message" => "Password must be at least 8 characters."]);
        exit;
    }

    $check = $conn->prepare("SELECT id, email FROM users WHERE LOWER(email) = ? OR UPPER(id) = ? LIMIT 1");
    $check->bind_param("ss", $email, $matric);
    $check->execute();
    $dup = $check->get_result()->fetch_assoc();
    $check->close();

    if ($dup) {
        http_response_code(409);
        $msg = (strtolower($dup["email"]) === $email)
            ? "This email is already registered (email must be unique)."
            : "This Matric / Staff No. is already registered.";
        echo json_encode(["ok" => false, "message" => $msg]);
        exit;
    }

    $hash = password_hash($pw, PASSWORD_DEFAULT);
    $role = "reporter";
    $active = 1;

    $ins = $conn->prepare("INSERT INTO users (id, name, email, phone, role, password_hash, active) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $ins->bind_param("ssssssi", $matric, $name, $email, $phone, $role, $hash, $active);

    if ($ins->execute()) {
        echo json_encode(["ok" => true, "message" => "Account created! Redirecting you to Sign In…"]);
    } else {
        http_response_code(500);
        echo json_encode(["ok" => false, "message" => "Failed to register account."]);
    }
    $ins->close();
    exit;
}

if ($action === "login") {
    $email = strtolower(trim($data["email"] ?? ""));
    $pw    = $data["password"] ?? "";

    if (!$email || !$pw) {
        http_response_code(400);
        echo json_encode(["ok" => false, "message" => "Please enter your email and password."]);
        exit;
    }

    $stmt = $conn->prepare("SELECT id, name, email, phone, role, password_hash, active FROM users WHERE LOWER(email) = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user || !password_verify($pw, $user["password_hash"])) {
        http_response_code(401);
        echo json_encode(["ok" => false, "message" => "Invalid email or password."]);
        exit;
    }

    if ((int)$user["active"] !== 1) {
        http_response_code(403);
        echo json_encode(["ok" => false, "message" => "This account has been deactivated. Contact PPP Admin."]);
        exit;
    }

    $sessionUser = [
        "id"    => $user["id"],
        "name"  => $user["name"],
        "email" => $user["email"],
        "phone" => $user["phone"],
        "role"  => $user["role"],
        "last"  => time() * 1000
    ];
    $_SESSION["user"] = $sessionUser;

    echo json_encode(["ok" => true, "user" => $sessionUser]);
    exit;
}

http_response_code(400);
echo json_encode(["ok" => false, "message" => "Invalid action."]);
