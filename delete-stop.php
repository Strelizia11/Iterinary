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
$stopId = isset($_POST["id"]) ? (int) $_POST["id"] : 0;
$itineraryId = isset($_POST["itinerary_id"]) ? (int) $_POST["itinerary_id"] : 0;
$token = $_POST["csrf_token"] ?? "";
if ($stopId < 1 || $itineraryId < 1 || !hash_equals($_SESSION["csrf_token_itinerary"] ?? "", $token)) {
    header("Location: my-itineraries.php");
    exit;
}

if ($conn) {
    try {
        $stmt = $conn->prepare("DELETE s FROM itinerary_stops s INNER JOIN itineraries i ON s.itinerary_id = i.id LEFT JOIN itinerary_collaborators c ON c.itinerary_id = i.id AND c.user_email = ? WHERE s.id = ? AND (i.owner_email = ? OR c.user_email = ?)");
        $stmt->execute([$email, $stopId, $email, $email]);
    } catch (PDOException $e) {
        // ignore
    }
}
header("Location: edit-itinerary.php?id=" . $itineraryId);
exit;
