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
$address = isset($_POST["address"]) ? trim($_POST["address"]) : null;
if ($address !== null && strlen($address) > 500) $address = substr($address, 0, 500);
$birthdate = isset($_POST["birthdate"]) ? trim($_POST["birthdate"]) : null;
if ($birthdate === "") $birthdate = null;

if ($conn) {
    try {
        $stmt = $conn->prepare("UPDATE userinfo SET address = ?, birthdate = ? WHERE email = ?");
        $stmt->execute([$address, $birthdate, $email]);
    } catch (PDOException $e) {
        if (defined("DB_DEBUG") && DB_DEBUG) {
            header("Location: profile.php?error=save");
            exit;
        }
    }
}
header("Location: profile.php?saved=1");
exit;
