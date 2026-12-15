<?php
session_start();

if (!empty($_SESSION["user_id"])) {
    header("Location: index.html");
    exit;
}

header("Location: login.html");
exit;
