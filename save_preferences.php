<?php
session_start();

header("Content-Type: application/json");

require_once "db_connect.php";



/* --------------------------------
   CHECK REQUEST METHOD
-------------------------------- */

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {

    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Only POST requests are permitted."
    ]);

    exit;
}


/* --------------------------------
   READ JSON DATA
-------------------------------- */

$rawData = file_get_contents("php://input");

$data = json_decode($rawData, true);

if (!is_array($data)) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid JSON data."
    ]);

    exit;
}


/* --------------------------------
   CHECK USER AUTHENTICATION
-------------------------------- */

$userId = $_SESSION["user_id"] ?? null;

if (!$userId) {

    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "User is not logged in. Please log in to save preferences."
    ]);

    exit;
}


/* --------------------------------
   GET USER PREFERENCES
-------------------------------- */

$genre = trim($data["genre"] ?? "");
$duration = trim($data["duration"] ?? "");


/* --------------------------------
   ALLOWED VALUES
-------------------------------- */

$allowedGenres = [
    "gaming",
    "food",
    "video essay",
    "commentary",
    "podcast"
];

$allowedDurations = [
    "short",
    "medium",
    "long"
];


/* --------------------------------
   VALIDATE GENRE
-------------------------------- */

if (!in_array($genre, $allowedGenres, true)) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid genre."
    ]);

    exit;
}


/* --------------------------------
   VALIDATE DURATION
-------------------------------- */

if (!in_array($duration, $allowedDurations, true)) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid duration."
    ]);

    exit;
}


/* --------------------------------
   INSERT INTO DATABASE
-------------------------------- */

$sql = "
    INSERT INTO user_preferences
    (user_id, genre, duration)
    VALUES (?, ?, ?)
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


/* --------------------------------
   BIND VALUES
-------------------------------- */

$stmt->bind_param(
    "iss",
    $userId,
    $genre,
    $duration
);


/* --------------------------------
   EXECUTE
-------------------------------- */

try {
    if ($stmt->execute()) {

        $preferenceId = $stmt->insert_id;

        echo json_encode([
            "success" => true,
            "message" => "Preferences saved successfully.",
            "preference_id" => $preferenceId,
            "user_id" => $userId,
            "genre" => $genre,
            "duration" => $duration
        ]);

    } else {

        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => "Could not save preferences.",
            "error" => $stmt->error
        ]);
    }
} catch (mysqli_sql_exception $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Database error saving preferences.",
        "error" => $e->getMessage()
    ]);
}


$stmt->close();
$conn->close();

?>