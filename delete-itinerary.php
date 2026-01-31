<?php
session_start();
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: my-itineraries.php");
    exit;
}
require_once __DIR__ . "/auth.php";
require_login();
require __DIR__ . "/connection.php";

$email = $_SESSION["user_email"];
$id = isset($_POST["id"]) ? (int) $_POST["id"] : 0;
$token = $_POST["csrf_token"] ?? "";
if ($id < 1 || !hash_equals($_SESSION["csrf_token_itinerary"] ?? "", $token)) {
    header("Location: my-itineraries.php");
    exit;
}

if ($conn) {
    try {
        $stmt = $conn->prepare("DELETE FROM itineraries WHERE id = ? AND owner_email = ?");
        $stmt->execute([$id, $email]);
    } catch (PDOException $e) {
        // ignore
    }
}
header("Location: my-itineraries.php");
exit;
