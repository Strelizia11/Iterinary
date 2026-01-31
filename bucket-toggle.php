<?php
session_start();
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: profile.php");
    exit;
}
require_once __DIR__ . "/auth.php";
require_login();
require __DIR__ . "/connection.php";

$token = $_POST["csrf_token"] ?? "";
if (!hash_equals($_SESSION["csrf_token_profile"] ?? "", $token)) {
    header("Location: profile.php");
    exit;
}

$email = $_SESSION["user_email"];
$id = isset($_POST["id"]) ? (int) $_POST["id"] : 0;
if ($id < 1) {
    header("Location: profile.php");
    exit;
}

if ($conn) {
    try {
        $stmt = $conn->prepare("UPDATE bucket_list SET checked = NOT checked WHERE id = ? AND user_email = ?");
        $stmt->execute([$id, $email]);
    } catch (PDOException $e) {
        // ignore
    }
}
header("Location: profile.php");
exit;
