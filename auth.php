<?php
/**
 * Auth helpers. Call require_once 'auth.php'; then use require_login() or is_logged_in().
 */
function is_logged_in() {
    return !empty($_SESSION["signed_in"]) && !empty($_SESSION["user_email"]);
}

function require_login($redirect_to = "signIn/signInForm.php") {
    if (!is_logged_in()) {
        header("Location: " . $redirect_to);
        exit;
    }
}

function generate_share_code($conn, $length = 8) {
    $chars = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789";
    for ($i = 0; $i < 20; $i++) {
        $code = "";
        for ($j = 0; $j < $length; $j++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }
        $stmt = $conn->prepare("SELECT 1 FROM itineraries WHERE share_code = ? LIMIT 1");
        $stmt->execute([$code]);
        if (!$stmt->fetch()) {
            return $code;
        }
    }
    return bin2hex(random_bytes(4));
}
