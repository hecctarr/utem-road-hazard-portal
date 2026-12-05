<?php
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/db.php";
session_start();

// Mesti login dulu
if (empty($_SESSION["user"]["id"])) {
    http_response_code(401);
    echo json_encode(["ok" => false, "message" => "Sila login dahulu."]);
    exit;
}

$method = $_SERVER["REQUEST_METHOD"] ?? "GET";

function read_json_body(): array {
    $raw = file_get_contents("php://input");
    if (!$raw) {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function decode_meta($rawDesc, string $fallbackText = ""): array {
    if (is_string($rawDesc) && $rawDesc !== "") {
        $decoded = json_decode($rawDesc, true);
        if (is_array($decoded) && array_key_exists("_utem_meta", $decoded) && is_array($decoded["_utem_meta"])) {
            $meta = $decoded["_utem_meta"];
            if (!array_key_exists("desc", $meta)) {
                $meta["desc"] = $decoded["desc"] ?? "";
            }
            return $meta;
        }
        if (is_array($decoded) && (array_key_exists("desc", $decoded) || array_key_exists("category", $decoded))) {
            return $decoded;
        }
    }
    return [
        "desc" => $fallbackText !== "" ? $fallbackText : (is_string($rawDesc) ? $rawDesc : "")
    ];
}

function encode_meta(array $meta): string {
    return json_encode([
        "_utem_meta" => $meta
    ], JSON_UNESCAPED_UNICODE);
}

function format_hazard_row(array $row): array {
    $meta = decode_meta($row["description"] ?? "", $row["title"] ?? "");
    $descText = $meta["desc"] ?? ($row["description"] ?? "");
    $zone = $meta["zone"] ?? ($row["location"] ?? "");
    $category = $meta["category"] ?? "Pothole / Road Surface Damage";
    $status = $row["status"] ?? ($meta["status"] ?? "Reported");

    $lat = ($row["lat"] !== null && $row["lat"] !== "") ? (float)$row["lat"] : ($meta["lat"] ?? null);
    $lng = ($row["lng"] !== null && $row["lng"] !== "") ? (float)$row["lng"] : ($meta["lng"] ?? null);

    $reportCode = $meta["reportCode"] ?? ("HR-DB-" . str_pad((string)$row["id"], 4, "0", STR_PAD_LEFT));
    $reporterId = $meta["reporterId"] ?? ($row["reporter_email"] ?? ($row["user_id"] !== null ? (string)$row["user_id"] : "USER"));
    $reporterName = $meta["reporterName"] ?? ($row["reporter_name"] ?? "Reporter");
    $created = $meta["created"] ?? ($row["created_at"] ?? date("c"));

    $history = (isset($meta["history"]) && is_array($meta["history"]) && count($meta["history"]) > 0)
        ? $meta["history"]
        : [[
            "at" => $created,
            "from" => null,
            "to" => $status,
            "by" => $reporterName,
            "note" => ""
        ]];

    return [
        "db_id"         => (int)$row["id"],
        "user_id"       => $row["user_id"] !== null ? (string)$row["user_id"] : null,
        "id"            => $reportCode,
        "title"         => $row["title"] ?? "",
        "location"      => $row["location"] ?? $zone,
        "zone"          => $zone,
        "category"      => $category,
        "desc"          => $descText,
        "description"   => $descText,
        "photo"         => $meta["photo"] ?? null,
        "photoName"     => $meta["photoName"] ?? "",
        "reporterId"    => $reporterId,
        "reporterName"  => $reporterName,
        "created"       => $created,
        "status"        => $status,
        "priority"      => $meta["priority"] ?? "",
        "contractorId"  => $meta["contractorId"] ?? "",
        "target"        => $meta["target"] ?? "",
        "adminRemarks"  => $meta["adminRemarks"] ?? "",
        "pinned"        => !empty($meta["pinned"]) ? 1 : 0,
        "lat"           => $lat,
        "lng"           => $lng,
        "caption"       => $meta["caption"] ?? "",
        "duplicate"     => !empty($meta["duplicate"]) ? 1 : 0,
        "rework"        => $meta["rework"] ?? "",
        "claim"         => $meta["claim"] ?? null,
        "history"       => $history
    ];
}

if ($method === "GET") {
    $sql = "SELECT h.id, h.user_id, h.title, h.location, h.lat, h.lng, h.description, h.status, h.created_at,
                   u.name AS reporter_name, u.email AS reporter_email
            FROM hazards h
            LEFT JOIN users u ON h.user_id = u.id
            WHERE h.deleted_at IS NULL
            ORDER BY h.id DESC";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(["ok" => false, "message" => "Failed to prepare query."]);
        exit;
    }

    $stmt->execute();
    $res = $stmt->get_result();

    $items = [];
    while ($row = $res->fetch_assoc()) {
        $items[] = format_hazard_row($row);
    }

    echo json_encode(["ok" => true, "hazards" => $items, "reports" => $items]);
    exit;
}

if ($method === "POST") {
    $data = read_json_body();
    if (empty($data)) {
        $data = $_POST;
    }

    $title = trim((string)($data["title"] ?? ""));
    $zone = trim((string)($data["zone"] ?? ($data["location"] ?? "")));
    $location = trim((string)($data["location"] ?? $zone));
    $category = trim((string)($data["category"] ?? "Pothole / Road Surface Damage"));
    $desc = trim((string)($data["desc"] ?? ($data["description"] ?? "")));
    $status = trim((string)($data["status"] ?? "Reported"));
    if ($status === "") {
        $status = "Reported";
    }

    if ($title === "") {
        $title = $category !== "" ? ($category . ($zone !== "" ? " - " . $zone : "")) : "Road Hazard Report";
    }
    if ($location === "") {
        $location = $zone !== "" ? $zone : "UTeM Main Campus";
    }

    $userId = (string)$_SESSION["user"]["id"];

    $lat = (isset($data["lat"]) && $data["lat"] !== "" && is_numeric($data["lat"])) ? (float)$data["lat"] : null;
    $lng = (isset($data["lng"]) && $data["lng"] !== "" && is_numeric($data["lng"])) ? (float)$data["lng"] : null;

    $meta = [
        "reportCode"   => trim((string)($data["id"] ?? "")),
        "zone"         => $zone !== "" ? $zone : $location,
        "category"     => $category,
        "desc"         => $desc,
        "photo"        => $data["photo"] ?? null,
        "photoName"    => trim((string)($data["photoName"] ?? "")),
        "reporterId"   => trim((string)($data["reporterId"] ?? ($userId ? (string)$userId : "USER"))),
        "reporterName" => trim((string)($data["reporterName"] ?? "Reporter")),
        "created"      => trim((string)($data["created"] ?? date("c"))),
        "status"       => $status,
        "priority"     => trim((string)($data["priority"] ?? "")),
        "contractorId" => trim((string)($data["contractorId"] ?? "")),
        "target"       => trim((string)($data["target"] ?? "")),
        "adminRemarks" => trim((string)($data["adminRemarks"] ?? "")),
        "pinned"       => !empty($data["pinned"]) ? 1 : 0,
        "lat"          => $lat,
        "lng"          => $lng,
        "caption"      => trim((string)($data["caption"] ?? "")),
        "duplicate"    => !empty($data["duplicate"]) ? 1 : 0,
        "rework"       => trim((string)($data["rework"] ?? "")),
        "claim"        => $data["claim"] ?? null,
        "history"      => (isset($data["history"]) && is_array($data["history"])) ? $data["history"] : []
    ];

    if ($meta["reportCode"] === "") {
        $meta["reportCode"] = "HR-2026-" . str_pad((string)random_int(200, 9999), 4, "0", STR_PAD_LEFT);
    }

    $storedDescription = encode_meta($meta);

    $stmt = $conn->prepare(
        "INSERT INTO hazards (user_id, title, location, lat, lng, description, status)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(["ok" => false, "message" => "Failed to prepare insert statement."]);
        exit;
    }

    $stmt->bind_param("sssddss", $userId, $title, $location, $lat, $lng, $storedDescription, $status);

    if (!$stmt->execute()) {
        http_response_code(500);
        echo json_encode(["ok" => false, "message" => "Failed to save hazard report."]);
        exit;
    }

    $insertId = (int)$conn->insert_id;
    $meta["db_id"] = $insertId;

    $fetchStmt = $conn->prepare(
        "SELECT h.id, h.user_id, h.title, h.location, h.lat, h.lng, h.description, h.status, h.created_at,
                u.name AS reporter_name, u.email AS reporter_email
         FROM hazards h
         LEFT JOIN users u ON h.user_id = u.id
         WHERE h.id = ?"
    );
    $fetchStmt->bind_param("i", $insertId);
    $fetchStmt->execute();
    $row = $fetchStmt->get_result()->fetch_assoc();

    $formatted = $row ? format_hazard_row($row) : null;

    echo json_encode([
        "ok"      => true,
        "message" => "Hazard report saved to MySQL.",
        "id"      => $insertId,
        "hazard"  => $formatted,
        "report"  => $formatted
    ]);
    exit;
}

if ($method === "PUT" || $method === "PATCH") {
    $data = read_json_body();
    $dbId = isset($data["db_id"]) ? (int)$data["db_id"] : 0;
    $reportCode = trim((string)($data["id"] ?? ""));

    if ($dbId <= 0 && $reportCode === "") {
        http_response_code(400);
        echo json_encode(["ok" => false, "message" => "Hazard identifier is required."]);
        exit;
    }

    if ($dbId > 0) {
        $sel = $conn->prepare("SELECT * FROM hazards WHERE id = ? AND deleted_at IS NULL");
        $sel->bind_param("i", $dbId);
    } else {
        $sel = $conn->prepare("SELECT * FROM hazards WHERE INSTR(description, ?) > 0 AND deleted_at IS NULL ORDER BY id DESC LIMIT 1");
        $needle = '"reportCode":' . json_encode($reportCode);
        $sel->bind_param("s", $needle);
    }

    $sel->execute();
    $existing = $sel->get_result()->fetch_assoc();

    if (!$existing) {
        http_response_code(404);
        echo json_encode(["ok" => false, "message" => "Hazard record not found in MySQL."]);
        exit;
    }

    $targetDbId = (int)$existing["id"];
    $currentItem = format_hazard_row($existing);

    $newStatus = array_key_exists("status", $data) ? trim((string)$data["status"]) : $currentItem["status"];
    $newZone = array_key_exists("zone", $data) ? trim((string)$data["zone"]) : $currentItem["zone"];
    $newLocation = array_key_exists("location", $data) ? trim((string)$data["location"]) : ($newZone !== "" ? $newZone : $currentItem["location"]);
    $newCategory = array_key_exists("category", $data) ? trim((string)$data["category"]) : $currentItem["category"];
    $newDesc = array_key_exists("desc", $data)
        ? trim((string)$data["desc"])
        : (array_key_exists("description", $data) ? trim((string)$data["description"]) : $currentItem["desc"]);

    $newLat = array_key_exists("lat", $data)
        ? (($data["lat"] === "" || $data["lat"] === null) ? null : (float)$data["lat"])
        : $currentItem["lat"];
    $newLng = array_key_exists("lng", $data)
        ? (($data["lng"] === "" || $data["lng"] === null) ? null : (float)$data["lng"])
        : $currentItem["lng"];

    $newTitle = array_key_exists("title", $data)
        ? trim((string)$data["title"])
        : ($newCategory !== "" ? ($newCategory . ($newLocation !== "" ? " - " . $newLocation : "")) : $currentItem["title"]);

    $meta = [
        "reportCode"   => $currentItem["id"],
        "zone"         => $newZone,
        "category"     => $newCategory,
        "desc"         => $newDesc,
        "photo"        => array_key_exists("photo", $data) ? $data["photo"] : $currentItem["photo"],
        "photoName"    => array_key_exists("photoName", $data) ? (string)$data["photoName"] : $currentItem["photoName"],
        "reporterId"   => array_key_exists("reporterId", $data) ? (string)$data["reporterId"] : $currentItem["reporterId"],
        "reporterName" => array_key_exists("reporterName", $data) ? (string)$data["reporterName"] : $currentItem["reporterName"],
        "created"      => $currentItem["created"],
        "status"       => $newStatus,
        "priority"     => array_key_exists("priority", $data) ? (string)$data["priority"] : $currentItem["priority"],
        "contractorId" => array_key_exists("contractorId", $data) ? (string)$data["contractorId"] : $currentItem["contractorId"],
        "target"       => array_key_exists("target", $data) ? (string)$data["target"] : $currentItem["target"],
        "adminRemarks" => array_key_exists("adminRemarks", $data) ? (string)$data["adminRemarks"] : $currentItem["adminRemarks"],
        "pinned"       => array_key_exists("pinned", $data) ? (!empty($data["pinned"]) ? 1 : 0) : $currentItem["pinned"],
        "lat"          => $newLat,
        "lng"          => $newLng,
        "caption"      => array_key_exists("caption", $data) ? (string)$data["caption"] : $currentItem["caption"],
        "duplicate"    => array_key_exists("duplicate", $data) ? (!empty($data["duplicate"]) ? 1 : 0) : $currentItem["duplicate"],
        "rework"       => array_key_exists("rework", $data) ? (string)$data["rework"] : $currentItem["rework"],
        "claim"        => array_key_exists("claim", $data) ? $data["claim"] : $currentItem["claim"],
        "history"      => (isset($data["history"]) && is_array($data["history"])) ? $data["history"] : $currentItem["history"]
    ];

    $encoded = encode_meta($meta);

    $upd = $conn->prepare(
        "UPDATE hazards
         SET title = ?, location = ?, lat = ?, lng = ?, description = ?, status = ?
         WHERE id = ?"
    );
    $upd->bind_param("ssddssi", $newTitle, $newLocation, $newLat, $newLng, $encoded, $newStatus, $targetDbId);

    if (!$upd->execute()) {
        http_response_code(500);
        echo json_encode(["ok" => false, "message" => "Failed to update hazard in MySQL."]);
        exit;
    }

    $sel->execute();
    $updatedRow = $sel->get_result()->fetch_assoc();
    $formatted = $updatedRow ? format_hazard_row($updatedRow) : null;

    echo json_encode([
        "ok"      => true,
        "message" => "Hazard updated in MySQL.",
        "hazard"  => $formatted,
        "report"  => $formatted
    ]);
    exit;
}

if ($method === "DELETE") {
    if (($_SESSION["user"]["role"] ?? "") !== "admin") {
        http_response_code(403);
        echo json_encode(["ok" => false, "message" => "Admin sahaja."]);
        exit;
    }

    $data = read_json_body();
    $dbId = isset($_GET["db_id"]) ? (int)$_GET["db_id"] : (isset($data["db_id"]) ? (int)$data["db_id"] : 0);
    $reportCode = trim((string)($_GET["id"] ?? ($data["id"] ?? "")));

    if ($dbId > 0) {
        $del = $conn->prepare("UPDATE hazards SET deleted_at = NOW() WHERE id = ?");
        $del->bind_param("i", $dbId);
    } elseif ($reportCode !== "") {
        $del = $conn->prepare("UPDATE hazards SET deleted_at = NOW() WHERE INSTR(description, ?) > 0");
        $needle = '"reportCode":' . json_encode($reportCode);
        $del->bind_param("s", $needle);
    } else {
        http_response_code(400);
        echo json_encode(["ok" => false, "message" => "Hazard ID is required for deletion."]);
        exit;
    }

    if (!$del->execute()) {
        http_response_code(500);
        echo json_encode(["ok" => false, "message" => "Failed to delete hazard."]);
        exit;
    }

    echo json_encode(["ok" => true, "message" => "Hazard deleted."]);
    exit;
}

http_response_code(405);
echo json_encode(["ok" => false, "message" => "Method not allowed."]);
