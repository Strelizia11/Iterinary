<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: signForm.php");
    exit;
}

// CSRF
$token = $_POST["csrf_token"] ?? "";
if (!hash_equals($_SESSION["csrf_token"] ?? "", $token)) {
    header("Location: signForm.php?error=invalid_request");
    exit;
}

require __DIR__ . "/../connection.php";
if (!$conn) {
    header("Location: signForm.php?error=invalid_input");
    exit;
}

function isValidPassword($password) {
    return is_string($password)
        && strlen($password) >= 8
        && strlen($password) <= 72
        && preg_match("/[A-Z]/", $password)
        && preg_match("/[a-z]/", $password)
        && preg_match("/[0-9]/", $password)
        && preg_match("/[\W_]/", $password);
}

$fname = isset($_POST["fname"]) ? trim($_POST["fname"]) : "";
$lname = isset($_POST["lname"]) ? trim($_POST["lname"]) : "";
$age = isset($_POST["age"]) ? (int) $_POST["age"] : 0;
$email = isset($_POST["email"]) ? trim($_POST["email"]) : "";
$password = $_POST["password"] ?? "";
$password2 = $_POST["password2"] ?? "";

// Validation
$fname = preg_replace("/\s+/", " ", $fname);
$lname = preg_replace("/\s+/", " ", $lname);
if (strlen($fname) < 1 || strlen($fname) > 50) {
    header("Location: signForm.php?error=invalid_input");
    exit;
}
if (strlen($lname) < 1 || strlen($lname) > 50) {
    header("Location: signForm.php?error=invalid_input");
    exit;
}
if ($age < 13 || $age > 120) {
    header("Location: signForm.php?error=invalid_input");
    exit;
}
$email = filter_var($email, FILTER_SANITIZE_EMAIL);
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
    header("Location: signForm.php?error=invalid_input");
    exit;
}
if (!isValidPassword($password)) {
    header("Location: signForm.php?error=weak_password");
    exit;
}
if ($password !== $password2) {
    header("Location: signForm.php?error=password_mismatch");
    exit;
}

// Duplicate email check: must not match any existing email (case-insensitive)
try {
    $stmt = $conn->prepare("SELECT 1 FROM userinfo WHERE LOWER(email) = LOWER(?) LIMIT 1");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        header("Location: signForm.php?error=email_taken");
        exit;
    }
} catch (PDOException $e) {
    if (defined("DB_DEBUG") && DB_DEBUG) {
        echo "Error: " . htmlspecialchars($e->getMessage());
    } else {
        header("Location: signForm.php?error=invalid_input");
    }
    exit;
}

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
if ($hashedPassword === false) {
    header("Location: signForm.php?error=invalid_input");
    exit;
}

try {
    $sql = "INSERT INTO userinfo (fname, lname, age, email, password) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$fname, $lname, $age, $email, $hashedPassword]);
    header("Location: signForm.php?success=1");
    exit;
} catch (PDOException $e) {
    if (defined("DB_DEBUG") && DB_DEBUG) {
        echo "Error: " . htmlspecialchars($e->getMessage());
    } else {
        header("Location: signForm.php?error=invalid_input");
    }
    exit;
}
