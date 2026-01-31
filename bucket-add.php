<?php
session_start();
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: profile.php");
    exit;
}
require_once __DIR__ . "/auth.php";
require_login();
require __DIR__ . "/connection.php";
require_once __DIR__ . "/init-db.php";

$token = $_POST["csrf_token"] ?? "";
if (!hash_equals($_SESSION["csrf_token_profile"] ?? "", $token)) {
    header("Location: profile.php?error=invalid_request");
    exit;
}

$email = $_SESSION["user_email"];
$item = isset($_POST["item"]) ? trim(preg_replace("/\s+/", " ", $_POST["item"])) : "";
if (strlen($item) < 1 || strlen($item) > 500) {
    header("Location: profile.php?error=bucket");
    exit;
}

if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM bucket_list WHERE user_email = ?");
        $stmt->execute([$email]);
        $order = (int) $stmt->fetchColumn();
        $stmt = $conn->prepare("INSERT INTO bucket_list (user_email, item, sort_order) VALUES (?, ?, ?)");
        $stmt->execute([$email, $item, $order]);
    } catch (PDOException $e) {
        // ignore
    }
}
header("Location: profile.php");
exit;
