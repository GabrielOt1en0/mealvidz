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
   HASH PASSWORD & INSERT USER
-------------------------------- */

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

$sql = "INSERT INTO users (username, password) VALUES (?, ?)";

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
   BIND VALUES & EXECUTE
-------------------------------- */

$stmt->bind_param("ss", $username, $hashedPassword);

try {
    if ($stmt->execute()) {

        session_regenerate_id(true);

        // Log the user into the session automatically upon registration
        $_SESSION["user_id"] = $stmt->insert_id;
        $_SESSION["username"] = $username;

        echo json_encode([
            "success" => true,
            "message" => "Account created successfully."
        ]);

    } else {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Username already exists or could not save user."
        ]);
    }
} catch (mysqli_sql_exception $e) {

    http_response_code(409);

    echo json_encode([
        "success" => false,
        "message" => "Username already exists."
    ]);
}


$stmt->close();
$conn->close();

?>