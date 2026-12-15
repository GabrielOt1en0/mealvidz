<?php
// Initialize session at the very top to track logged-in users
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
   GET USERNAME AND PASSWORD
-------------------------------- */

$username = trim($data["username"] ?? "");
$password = $data["password"] ?? "";


/* --------------------------------
   CHECK EMPTY VALUES
-------------------------------- */

if ($username === "" || $password === "") {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Username and password are required."
    ]);

    exit;
}


/* --------------------------------
   VALIDATE CREDENTIALS
-------------------------------- */

// Fetch the user ID and plain-text password from the database
$sql = "SELECT id, password FROM users WHERE username = ?";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Could not prepare database query."
    ]);

    exit;
}

$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();


// Check if user exists and verify password
if ($user = $result->fetch_assoc()) {

    $passwordMatches = false;

    // Verify hashed password, with fallback migration for legacy plain-text passwords
    if (password_verify($password, $user["password"])) {
        $passwordMatches = true;
    } elseif ($password === $user["password"]) {
        $passwordMatches = true;

        // Auto-upgrade legacy plain-text password to secure hash
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        if ($updateStmt) {
            $updateStmt->bind_param("si", $newHash, $user["id"]);
            $updateStmt->execute();
            $updateStmt->close();
        }
    }

    if ($passwordMatches) {
        // Regenerate session ID to prevent session fixation attacks
        session_regenerate_id(true);

        $_SESSION["user_id"] = $user["id"];
        $_SESSION["username"] = $username;
        
        echo json_encode([
            "success" => true,
            "message" => "Login successful.",
            "username" => $username
        ]);
        
        $stmt->close();
        $conn->close();
        exit;
    }
}


/* --------------------------------
   LOGIN FAILED
-------------------------------- */

http_response_code(401);

echo json_encode([
    "success" => false,
    "message" => "Invalid username or password."
]);


$stmt->close();
$conn->close();

?>