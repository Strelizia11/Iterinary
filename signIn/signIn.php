<?php
session_start();

// Prevent redirect issues: no output before headers
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: signInForm.php");
    exit;
}

$token = $_POST["csrf_token"] ?? "";
if (!hash_equals($_SESSION["csrf_token_signin"] ?? "", $token)) {
    header("Location: signInForm.php?error=invalid_request");
    exit;
}

require __DIR__ . "/../connection.php";
if (!$conn) {
    header("Location: signInForm.php?error=invalid_input");
    exit;
}

$email = isset($_POST["email"]) ? trim($_POST["email"]) : "";
$password = $_POST["password"] ?? "";

$email = filter_var($email, FILTER_SANITIZE_EMAIL);
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
    header("Location: signInForm.php?error=invalid_input");
    exit;
}
if (!is_string($password) || strlen($password) < 1) {
    header("Location: signInForm.php?error=invalid_input");
    exit;
}

// Check if email exists and get stored hash (case-insensitive)
try {
    $stmt = $conn->prepare("SELECT email, password FROM userinfo WHERE LOWER(email) = LOWER(?) LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    if (defined("DB_DEBUG") && DB_DEBUG) {
        echo "Error: " . htmlspecialchars($e->getMessage());
    } else {
        header("Location: signInForm.php?error=invalid_input");
    }
    exit;
}

if (!$user || !password_verify($password, $user["password"])) {
    header("Location: signInForm.php?error=invalid_credentials");
    exit;
}

// Sign in successful
session_regenerate_id(true);
$_SESSION["user_email"] = $user["email"];
$_SESSION["signed_in"] = true;
header("Location: ../dashboard.php");
exit;
