<?php
session_start();
$_SESSION["csrf_token_signin"] = $_SESSION["csrf_token_signin"] ?? bin2hex(random_bytes(32));
$message = null;
$messageType = null;
if (isset($_GET["success"])) {
    $message = "Password reset successfully. Sign in with your new password.";
    $messageType = "success";
} elseif (isset($_GET["error"])) {
    $messageType = "error";
    switch ($_GET["error"]) {
        case "invalid_credentials":
            $message = "Invalid email or password.";
            break;
        case "invalid_request":
            $message = "Invalid request. Please try again.";
            break;
        case "invalid_input":
            $message = "Please enter a valid email and password.";
            break;
        default:
            $message = "Something went wrong. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In · Iterinary</title>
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
        h1 {
            font-family: "DM Serif Display", serif;
            font-size: 1.75rem;
            font-weight: 400;
            margin: 0 0 8px;
        }
        .subtitle {
            color: var(--text-muted);
            font-size: 14px;
            margin-bottom: 28px;
        }
        form { display: flex; flex-direction: column; gap: 20px; }
        .field { display: flex; flex-direction: column; gap: 6px; }
        label {
            font-size: 13px;
            font-weight: 500;
            color: var(--text-muted);
        }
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
        input:hover { border-color: #3a3a3a; }
        input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(201, 169, 98, 0.15);
        }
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
            transition: color 0.2s, background 0.2s;
        }
        .toggle-password:hover { color: var(--text); background: rgba(255,255,255,0.05); }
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
            transition: background 0.2s, transform 0.1s;
        }
        button[type="submit"]:hover { background: var(--accent-hover); }
        button[type="submit"]:active { transform: scale(0.99); }
        .forgot-link {
            text-align: center;
            margin-top: 8px;
        }
        .forgot-link a {
            color: var(--accent);
            text-decoration: none;
            font-size: 14px;
        }
        .forgot-link a:hover { text-decoration: underline; }
        .sign-up-prompt {
            text-align: center;
            margin-top: 24px;
            font-size: 14px;
            color: var(--text-muted);
        }
        .sign-up-prompt a {
            color: var(--accent);
            text-decoration: none;
            font-weight: 500;
        }
        .sign-up-prompt a:hover { text-decoration: underline; }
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
        .dialog-success h2 { color: var(--success); }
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
        <a href="../Home.html" class="back-link">← Back to home</a>
        <h1>Sign in</h1>
        <p class="subtitle">Enter your email and password.</p>

        <form action="signIn.php" method="post" id="signin-form">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token_signin"]); ?>">

            <div class="field">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" required maxlength="255" placeholder="you@example.com" autocomplete="email" value="<?php echo isset($_GET['email']) ? htmlspecialchars($_GET['email']) : ''; ?>">
            </div>

            <div class="field">
                <label for="password">Password</label>
                <div class="input-wrap">
                    <input type="password" name="password" id="password" required placeholder="••••••••" autocomplete="current-password">
                    <button type="button" class="toggle-password" id="togglePassword" aria-label="Show password">Show</button>
                </div>
            </div>

            <button type="submit" name="signin">Sign in</button>
            <p class="forgot-link"><a href="forgotPassword.php">Forgot password?</a></p>
        </form>

        <p class="sign-up-prompt">Don't have an account? <a href="../signUp/signForm.php">Sign up</a></p>
    </div>

    <?php if ($message): ?>
    <dialog id="msg-modal" class="dialog-<?php echo $messageType; ?>">
        <h2><?php echo $messageType === "success" ? "Success" : "Error"; ?></h2>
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
            var toggle = document.getElementById("togglePassword");
            var password = document.getElementById("password");
            if (toggle && password) {
                toggle.addEventListener("click", function () {
                    var isPassword = password.type === "password";
                    password.type = isPassword ? "text" : "password";
                    toggle.textContent = isPassword ? "Hide" : "Show";
                });
            }
        })();
    </script>
</body>
</html>
