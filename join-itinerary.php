<?php
session_start();
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: my-itineraries.php");
    exit;
}
require_once __DIR__ . "/auth.php";
require_login();
require __DIR__ . "/connection.php";
require_once __DIR__ . "/init-db.php";

$token = $_POST["csrf_token"] ?? "";
if (!hash_equals($_SESSION["csrf_token_itinerary"] ?? "", $token)) {
    header("Location: my-itineraries.php?error=invalid_request");
    exit;
}

$email = $_SESSION["user_email"];
$code = isset($_POST["code"]) ? trim(strtoupper(preg_replace("/\s+/", "", $_POST["code"]))) : "";
if (strlen($code) < 4) {
    header("Location: my-itineraries.php?error=invalid_code");
    exit;
}

if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT id, owner_email FROM itineraries WHERE share_code = ? LIMIT 1");
        $stmt->execute([$code]);
        $it = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$it) {
            header("Location: my-itineraries.php?error=not_found");
            exit;
        }
        if (strcasecmp($it["owner_email"], $email) === 0) {
            header("Location: my-itineraries.php?error=already_owner");
            exit;
        }
        $stmt = $conn->prepare("INSERT IGNORE INTO itinerary_collaborators (itinerary_id, user_email) VALUES (?, ?)");
        $stmt->execute([$it["id"], $email]);
        if ($stmt->rowCount() > 0) {
            header("Location: my-itineraries.php?joined=1");
        } else {
            header("Location: my-itineraries.php?error=already_joined");
        }
        exit;
    } catch (PDOException $e) {
        if (defined("DB_DEBUG") && DB_DEBUG) {
            header("Location: my-itineraries.php?error=save");
        } else {
            header("Location: my-itineraries.php?error=save");
        }
        exit;
    }
}
header("Location: my-itineraries.php");
exit;
