<?php
session_start();
require __DIR__ . "/../connection.php";

$message = null;
$messageType = null;
$showForm = true;

// Must have reset_email in session (set by forgotPassword.php)
if (empty($_SESSION["reset_email"])) {
    header("Location: signInForm.php?error=invalid_request");
    exit;
}
if (isset($_SESSION["reset_email_expires"]) && time() > $_SESSION["reset_email_expires"]) {
    unset($_SESSION["reset_email"], $_SESSION["reset_email_expires"]);
    header("Location: forgotPassword.php?error=expired");
    exit;
}

$resetEmail = $_SESSION["reset_email"];
$maskedEmail = preg_replace_callback("/^(.)(.*)(@.*)$/", function ($m) {
    return $m[1] . str_repeat("*", min(strlen($m[2]), 8)) . $m[3];
}, $resetEmail);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    if (!hash_equals($_SESSION["csrf_token_reset"] ?? "", $token)) {
        header("Location: resetPassword.php?error=invalid_request");
        exit;
    }
    if (!$conn) {
        header("Location: resetPassword.php?error=invalid_input");
        exit;
    }

    $code = isset($_POST["code"]) ? trim(preg_replace("/\D/", "", $_POST["code"])) : "";
    $password = $_POST["password"] ?? "";
    $password2 = $_POST["password2"] ?? "";

    if (strlen($code) !== 6) {
        header("Location: resetPassword.php?error=invalid_code");
        exit;
    }

    function isValidPassword($p) {
        return is_string($p) && strlen($p) >= 8 && strlen($p) <= 72
            && preg_match("/[A-Z]/", $p) && preg_match("/[a-z]/", $p)
            && preg_match("/[0-9]/", $p) && preg_match("/[\W_]/", $p);
    }
    if (!isValidPassword($password)) {
        header("Location: resetPassword.php?error=weak_password");
        exit;
    }
    if ($password !== $password2) {
        header("Location: resetPassword.php?error=password_mismatch");
        exit;
    }

    try {
        $stmt = $conn->prepare("SELECT email FROM password_resets WHERE email = ? AND code = ? AND expires_at > NOW() LIMIT 1");
        $stmt->execute([$resetEmail, $code]);
        $row = $stmt->fetch();
    } catch (PDOException $e) {
        if (defined("DB_DEBUG") && DB_DEBUG) {
            echo "Error: " . htmlspecialchars($e->getMessage());
        } else {
            header("Location: resetPassword.php?error=invalid_input");
        }
        exit;
    }

    if (!$row) {
        header("Location: resetPassword.php?error=invalid_code");
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    if ($hash === false) {
        header("Location: resetPassword.php?error=invalid_input");
        exit;
    }

    try {
        $stmt = $conn->prepare("UPDATE userinfo SET password = ? WHERE email = ?");
        $stmt->execute([$hash, $resetEmail]);
        $stmt = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
        $stmt->execute([$resetEmail]);
    } catch (PDOException $e) {
        if (defined("DB_DEBUG") && DB_DEBUG) {
            echo "Error: " . htmlspecialchars($e->getMessage());
        } else {
            header("Location: resetPassword.php?error=invalid_input");
        }
        exit;
    }

    unset($_SESSION["reset_email"], $_SESSION["reset_email_expires"]);
    header("Location: signInForm.php?success=1");
    exit;
}

$_SESSION["csrf_token_reset"] = $_SESSION["csrf_token_reset"] ?? bin2hex(random_bytes(32));

if (isset($_GET["error"])) {
    $messageType = "error";
    switch ($_GET["error"]) {
        case "invalid_code":
            $message = "Invalid or expired code. Please request a new one.";
            break;
        case "weak_password":
            $message = "Password does not meet the security requirements.";
            break;
        case "password_mismatch":
            $message = "Passwords do not match.";
            break;
        case "invalid_request":
        case "invalid_input":
        default:
            $message = "Something went wrong. Please try again.";
    }
}

$emailSent = isset($_GET["sent"]) ? (int) $_GET["sent"] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset password · Iterinary</title>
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
        input[name="code"] { letter-spacing: 0.5em; text-align: center; }
        .input-wrap { position: relative; }
        .input-wrap input { width: 100%; padding-right: 48px; }
        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            padding: 4px;
            font-size: 13px;
            border-radius: 4px;
        }
        .toggle-password:hover { color: var(--text); background: rgba(255,255,255,0.05); }
        #password-rules { font-size: 12px; color: var(--text-muted); margin-top: 4px; }
        #password-rules p { margin: 3px 0; display: flex; align-items: center; gap: 6px; }
        #password-rules p.valid { color: var(--success); }
        #password-rules p.invalid { color: var(--error); }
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
        .banner {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .banner.success { background: rgba(122, 201, 122, 0.15); color: var(--success); border: 1px solid var(--success); }
        .banner.error { background: rgba(224, 122, 122, 0.15); color: var(--error); border: 1px solid var(--error); }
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
        <h1>Reset password</h1>
        <p class="subtitle">Enter the 6-digit code we sent to <strong><?php echo htmlspecialchars($maskedEmail); ?></strong> and choose a new password.</p>

        <?php if ($emailSent === 1): ?>
        <p class="banner success">We've sent a code to your email. Check your inbox (and spam folder).</p>
        <?php elseif ($emailSent === 0): ?>
        <p class="banner error">We could not send the email. Check your email address or try again later. You can still enter a code if you received one.</p>
        <?php endif; ?>

        <form action="resetPassword.php" method="post" id="reset-form">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token_reset"]); ?>">
            <div class="field">
                <label for="code">Reset code</label>
                <input type="text" name="code" id="code" required maxlength="6" placeholder="000000" autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]*">
            </div>
            <div class="field">
                <label for="password">New password</label>
                <div class="input-wrap">
                    <input type="password" name="password" id="password" required minlength="8" maxlength="72" placeholder="••••••••" autocomplete="new-password">
                    <button type="button" class="toggle-password" id="togglePassword" aria-label="Show password">Show</button>
                </div>
                <div id="password-rules">
                    <p data-rule="length">At least 8 characters</p>
                    <p data-rule="upper">At least 1 uppercase letter</p>
                    <p data-rule="lower">At least 1 lowercase letter</p>
                    <p data-rule="number">At least 1 number</p>
                    <p data-rule="special">At least 1 special character</p>
                </div>
            </div>
            <div class="field">
                <label for="password2">Confirm new password</label>
                <div class="input-wrap">
                    <input type="password" name="password2" id="password2" required minlength="8" placeholder="••••••••" autocomplete="new-password">
                    <button type="button" class="toggle-password" id="togglePassword2" aria-label="Show password">Show</button>
                </div>
            </div>
            <button type="submit" name="reset">Reset password</button>
        </form>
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

    <script>
        (function () {
            var modal = document.getElementById("msg-modal");
            if (modal) {
                modal.showModal();
                document.getElementById("close-msg-btn").addEventListener("click", function () { modal.close(); });
            }
            var code = document.getElementById("code");
            if (code) {
                code.addEventListener("input", function () {
                    this.value = this.value.replace(/\D/g, "").slice(0, 6);
                });
            }
            var rules = { length: function(v){ return v.length >= 8; }, upper: function(v){ return /[A-Z]/.test(v); }, lower: function(v){ return /[a-z]/.test(v); }, number: function(v){ return /[0-9]/.test(v); }, special: function(v){ return /[\W_]/.test(v); } };
            var pwd = document.getElementById("password");
            if (pwd) {
                pwd.addEventListener("input", function () {
                    var v = this.value;
                    Object.keys(rules).forEach(function (r) {
                        var el = document.querySelector("[data-rule=\"" + r + "\"]");
                        if (el) el.classList.toggle("valid", rules[r](v)), el.classList.toggle("invalid", !rules[r](v));
                    });
                });
            }
            function toggle(btn, input) {
                if (!btn || !input) return;
                btn.addEventListener("click", function () {
                    var isP = input.type === "password";
                    input.type = isP ? "text" : "password";
                    btn.textContent = isP ? "Hide" : "Show";
                });
            }
            toggle(document.getElementById("togglePassword"), document.getElementById("password"));
            toggle(document.getElementById("togglePassword2"), document.getElementById("password2"));
        })();
    </script>
</body>
</html>
