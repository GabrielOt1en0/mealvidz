<?php
session_start();

header("Content-Type: application/json");

require_once "db_connect.php";

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "GET") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Only GET requests are permitted."
    ]);
    exit;
}

$userId = $_SESSION["user_id"] ?? null;

if (!$userId) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "User is not logged in."
    ]);
    exit;
}

$sql = "
    SELECT id, genre, duration, created_at
    FROM user_preferences
    WHERE user_id = ?
    ORDER BY created_at DESC, id DESC
    LIMIT 5
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Could not prepare database query."
    ]);
    exit;
}

$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$preferences = [];
while ($row = $result->fetch_assoc()) {
    $preferences[] = [
        "id" => (int)$row["id"],
        "genre" => $row["genre"],
        "duration" => $row["duration"],
        "created_at" => $row["created_at"]
    ];
}

echo json_encode([
    "success" => true,
    "preferences" => $preferences
]);

$stmt->close();
$conn->close();
