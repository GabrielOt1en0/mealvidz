<?php
session_start();

header("Content-Type: application/json");

if (!empty($_SESSION["user_id"])) {
    echo json_encode([
        "logged_in" => true,
        "user_id" => (int)$_SESSION["user_id"],
        "username" => $_SESSION["username"] ?? "User"
    ]);
    exit;
}

echo json_encode([
    "logged_in" => false
]);
