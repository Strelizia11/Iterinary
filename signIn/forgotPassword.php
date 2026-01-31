<?php
session_start();
require __DIR__ . "/../connection.php";

$message = null;
$messageType = null;
$emailPrefill = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    if (!hash_equals($_SESSION["csrf_token_forgot"] ?? "", $token)) {
        header("Location: forgotPassword.php?error=invalid_request");
        exit;
    }
    if (!$conn) {
        header("Location: forgotPassword.php?error=invalid_input");
        exit;
    }

    $email = isset($_POST["email"]) ? trim($_POST["email"]) : "";
    $email = filter_var($email, FILTER_SANITIZE_EMAIL);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        header("Location: forgotPassword.php?error=invalid_input");
        exit;
    }

    // Check if email exists in database (case-insensitive)
    try {
        $stmt = $conn->prepare("SELECT email FROM userinfo WHERE LOWER(email) = LOWER(?) LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
    } catch (PDOException $e) {
        if (defined("DB_DEBUG") && DB_DEBUG) {
            echo "Error: " . htmlspecialchars($e->getMessage());
        } else {
            header("Location: forgotPassword.php?error=invalid_input");
        }
        exit;
    }

    if (!$user) {
        header("Location: forgotPassword.php?error=email_not_found&email=" . urlencode($email));
        exit;
    }

    $emailForDb = $user["email"]; // use stored casing for consistency

    // Create password_resets table if not exists
    try {
        $conn->exec("
            CREATE TABLE IF NOT EXISTS password_resets (
                email VARCHAR(255) NOT NULL,
                code VARCHAR(10) NOT NULL,
                expires_at DATETIME NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (email),
                INDEX idx_expires (expires_at)
            )
        ");
    } catch (PDOException $e) {
        if (defined("DB_DEBUG") && DB_DEBUG) {
            echo "Error creating table: " . htmlspecialchars($e->getMessage());
        } else {
            header("Location: forgotPassword.php?error=invalid_input");
        }
        exit;
    }

    $code = (string) random_int(100000, 999999);
    $expiresAt = date("Y-m-d H:i:s", time() + 15 * 60); // 15 minutes

    try {
        $stmt = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
        $stmt->execute([$emailForDb]);
        $stmt = $conn->prepare("INSERT INTO password_resets (email, code, expires_at) VALUES (?, ?, ?)");
        $stmt->execute([$emailForDb, $code, $expiresAt]);
    } catch (PDOException $e) {
        if (defined("DB_DEBUG") && DB_DEBUG) {
            echo "Error: " . htmlspecialchars($e->getMessage());
        } else {
            header("Location: forgotPassword.php?error=invalid_input");
        }
        exit;
    }

    $subject = "Your password reset code - Iterinary";
    $body = "Your password reset code is: " . $code . "\n\nThis code expires in 15 minutes.\n\nIf you did not request this, please ignore this email.";
    $headers = "From: noreply@iterinary.local\r\nReply-To: noreply@iterinary.local\r\nContent-Type: text/plain; charset=UTF-8\r\n";

    $sent = @mail($emailForDb, $subject, $body, $headers);

    $_SESSION["reset_email"] = $emailForDb;
    $_SESSION["reset_email_expires"] = time() + 900; // 15 min to complete reset
    if ($sent) {
        header("Location: resetPassword.php?sent=1");
    } else {
        header("Location: resetPassword.php?sent=0");
    }
    exit;
}

$_SESSION["csrf_token_forgot"] = $_SESSION["csrf_token_forgot"] ?? bin2hex(random_bytes(32));

if (isset($_GET["error"])) {
    $messageType = "error";
    switch ($_GET["error"]) {
        case "email_not_found":
            $message = "No account found with this email address.";
            $emailPrefill = isset($_GET["email"]) ? htmlspecialchars($_GET["email"]) : "";
            break;
        case "expired":
            $message = "Your reset session expired. Please request a new code.";
            break;
        case "invalid_request":
            $message = "Invalid request. Please try again.";
            break;
        default:
            $message = "Please enter a valid email address.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot password · Iterinary</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #0f0f0f;
            --surface: #1a1a1a;
            --border: #2a2a2a;
            --text: #f0f0f0;
            --text-muted: #888;
            --accent: #c9a962;
            --accent-hover: #d4b872;
            --error: #e07a7a;
            --success: #7ac97a;
        }
        * { box-sizing: border-box; }
        body {
            font-family: "Outfit", sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            margin: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 40px;
            width: 100%;
            max-width: 400px;
        }
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 14px;
            margin-bottom: 24px;
            transition: color 0.2s;
        }
        .back-link:hover { color: var(--accent); }
        h1 { font-family: "DM Serif Display", serif; font-size: 1.75rem; font-weight: 400; margin: 0 0 8px; }
        .subtitle { color: var(--text-muted); font-size: 14px; margin-bottom: 28px; }
        form { display: flex; flex-direction: column; gap: 20px; }
        .field { display: flex; flex-direction: column; gap: 6px; }
        label { font-size: 13px; font-weight: 500; color: var(--text-muted); }
        input {
            font-family: inherit;
            font-size: 15px;
            padding: 12px 14px;
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: 8px;
            color: var(--text);
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        input::placeholder { color: var(--text-muted); opacity: 0.7; }
        input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(201, 169, 98, 0.15);
        }
        button[type="submit"] {
            font-family: inherit;
            font-size: 15px;
            font-weight: 500;
            padding: 14px;
            background: var(--accent);
            color: #0f0f0f;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            margin-top: 8px;
            transition: background 0.2s;
        }
        button[type="submit"]:hover { background: var(--accent-hover); }
        .sign-in-prompt { text-align: center; margin-top: 24px; font-size: 14px; color: var(--text-muted); }
        .sign-in-prompt a { color: var(--accent); text-decoration: none; font-weight: 500; }
        .sign-in-prompt a:hover { text-decoration: underline; }
        dialog {
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 24px;
            max-width: 360px;
            background: var(--surface);
            color: var(--text);
        }
        dialog::backdrop { background: rgba(0, 0, 0, 0.7); }
        dialog h2 { font-family: "DM Serif Display", serif; font-size: 1.25rem; margin: 0 0 12px; }
        dialog p { margin: 0 0 20px; color: var(--text-muted); font-size: 14px; }
        .dialog-error h2 { color: var(--error); }
        .dialog-actions { display: flex; justify-content: flex-end; }
        .dialog-actions button {
            font-family: inherit;
            padding: 10px 20px;
            background: var(--accent);
            color: #0f0f0f;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
        }
        .dialog-actions button:hover { background: var(--accent-hover); }
    </style>
</head>
<body>
    <div class="card">
        <a href="signInForm.php" class="back-link">← Back to sign in</a>
        <h1>Forgot password</h1>
        <p class="subtitle">Enter your email and we'll send you a code to reset your password.</p>

        <form action="forgotPassword.php" method="post">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token_forgot"]); ?>">
            <div class="field">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" required maxlength="255" placeholder="you@example.com" autocomplete="email" value="<?php echo htmlspecialchars($emailPrefill); ?>">
            </div>
            <button type="submit" name="forgot">Send reset code</button>
        </form>

        <p class="sign-in-prompt"><a href="signInForm.php">Back to sign in</a></p>
    </div>

    <?php if ($message): ?>
    <dialog id="msg-modal" class="dialog-error">
        <h2>Error</h2>
        <p><?php echo htmlspecialchars($message); ?></p>
        <div class="dialog-actions">
            <button id="close-msg-btn">OK</button>
        </div>
    </dialog>
    <?php endif; ?>

    <?php if ($message): ?>
    <script>
        (function () {
            var modal = document.getElementById("msg-modal");
            if (modal) {
                modal.showModal();
                document.getElementById("close-msg-btn").addEventListener("click", function () { modal.close(); });
            }
        })();
    </script>
    <?php endif; ?>
</body>
</html>
