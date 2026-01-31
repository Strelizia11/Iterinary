<?php
session_start();
$_SESSION["csrf_token"] = $_SESSION["csrf_token"] ?? bin2hex(random_bytes(32));
$message = null;
$messageType = null;
if (isset($_GET["success"])) {
    $message = "Account created successfully. You can sign in now.";
    $messageType = "success";
} elseif (isset($_GET["error"])) {
    $messageType = "error";
    switch ($_GET["error"]) {
        case "weak_password":
            $message = "Password does not meet the security requirements.";
            break;
        case "password_mismatch":
            $message = "Passwords do not match.";
            break;
        case "email_taken":
            $message = "This email is already registered.";
            break;
        case "invalid_input":
        case "invalid_request":
            $message = "Please check your details and try again.";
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
    <title>Sign Up · Iterinary</title>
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

        * {
            box-sizing: border-box;
        }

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
        .back-link:hover {
            color: var(--accent);
        }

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

        form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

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
        input::placeholder {
            color: var(--text-muted);
            opacity: 0.7;
        }
        input:hover {
            border-color: #3a3a3a;
        }
        input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(201, 169, 98, 0.15);
        }
        input:user-invalid:not(:placeholder-shown) {
            border-color: var(--error);
        }

        .input-wrap {
            position: relative;
        }
        .input-wrap input {
            width: 100%;
            padding-right: 48px;
        }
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
        .toggle-password:hover {
            color: var(--text);
            background: rgba(255,255,255,0.05);
        }

        #password-rules {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 4px;
        }
        #password-rules p {
            margin: 3px 0;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        #password-rules p::before {
            content: "○";
            font-size: 10px;
        }
        #password-rules p.valid {
            color: var(--success);
        }
        #password-rules p.valid::before {
            content: "●";
        }
        #password-rules p.invalid {
            color: var(--error);
        }
        #password-rules p.invalid::before {
            content: "○";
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
            transition: background 0.2s, transform 0.1s;
        }
        button[type="submit"]:hover {
            background: var(--accent-hover);
        }
        button[type="submit"]:active {
            transform: scale(0.99);
        }
        button[type="submit"]:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .sign-in-prompt {
            text-align: center;
            margin-top: 24px;
            font-size: 14px;
            color: var(--text-muted);
        }
        .sign-in-prompt a {
            color: var(--accent);
            text-decoration: none;
            font-weight: 500;
        }
        .sign-in-prompt a:hover {
            text-decoration: underline;
        }

        dialog {
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 24px;
            max-width: 360px;
            background: var(--surface);
            color: var(--text);
        }
        dialog::backdrop {
            background: rgba(0, 0, 0, 0.7);
        }
        dialog h2 {
            font-family: "DM Serif Display", serif;
            font-size: 1.25rem;
            margin: 0 0 12px;
        }
        dialog p {
            margin: 0 0 20px;
            color: var(--text-muted);
            font-size: 14px;
        }
        .dialog-success h2 { color: var(--success); }
        .dialog-error h2 { color: var(--error); }
        .dialog-actions {
            display: flex;
            justify-content: flex-end;
        }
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
        .dialog-actions button:hover {
            background: var(--accent-hover);
        }
    </style>
</head>
<body>
    <div class="card">
        <a href="../Home.html" class="back-link">← Back to home</a>
        <h1>Sign up</h1>
        <p class="subtitle">Create an account to get started.</p>

        <form action="signUp.php" method="post" id="signup-form" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

            <div class="field">
                <label for="fname">First name</label>
                <input type="text" name="fname" id="fname" required maxlength="50" placeholder="Jane" autocomplete="given-name">
            </div>
            <div class="field">
                <label for="lname">Last name</label>
                <input type="text" name="lname" id="lname" required maxlength="50" placeholder="Doe" autocomplete="family-name">
            </div>

            <div class="field">
                <label for="age">Age</label>
                <input type="number" name="age" id="age" required min="13" max="120" placeholder="25" autocomplete="off">
            </div>

            <div class="field">
                <label for="email">Email</label>
                <input type="email" name="email" id="email" required maxlength="255" placeholder="you@example.com" autocomplete="email">
            </div>

            <div class="field">
                <label for="password">Password</label>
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
                <label for="password2">Confirm password</label>
                <div class="input-wrap">
                    <input type="password" name="password2" id="password2" required minlength="8" placeholder="••••••••" autocomplete="new-password">
                    <button type="button" class="toggle-password" id="togglePassword2" aria-label="Show confirm password">Show</button>
                </div>
                <p id="match-hint" class="match-hint" style="font-size: 12px; color: var(--text-muted); margin: 4px 0 0;" aria-live="polite"></p>
            </div>

            <button type="submit" name="signup" id="signup-btn">Create account</button>
        </form>

        <p class="sign-in-prompt">Already have an account? <a href="../signIn/signInForm.php">Sign in</a></p>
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
            const form = document.getElementById("signup-form");
            const password = document.getElementById("password");
            const password2 = document.getElementById("password2");
            const toggleBtn = document.getElementById("togglePassword");
            const toggleBtn2 = document.getElementById("togglePassword2");
            const matchHint = document.getElementById("match-hint");
            const submitBtn = document.getElementById("signup-btn");

            const rules = {
                length: v => v.length >= 8,
                upper: v => /[A-Z]/.test(v),
                lower: v => /[a-z]/.test(v),
                number: v => /[0-9]/.test(v),
                special: v => /[\W_]/.test(v)
            };
            let touched = false;

            password.addEventListener("input", function () {
                const v = password.value;
                Object.keys(rules).forEach(function (rule) {
                    const el = document.querySelector("[data-rule=\"" + rule + "\"]");
                    if (!el) return;
                    if (rules[rule](v)) {
                        el.classList.add("valid");
                        el.classList.remove("invalid");
                    } else {
                        el.classList.add("invalid");
                        el.classList.remove("valid");
                    }
                });
            });

            form.addEventListener("submit", function () {
                touched = true;
                const v = password.value;
                const allValid = Object.keys(rules).every(function (r) { return rules[r](v); });
                if (!allValid) {
                    document.querySelectorAll("#password-rules [data-rule]").forEach(function (el) {
                        el.classList.add("invalid");
                    });
                }
            });

            function checkMatch() {
                const p2 = password2.value;
                if (p2.length === 0) {
                    matchHint.textContent = "";
                    return;
                }
                if (password.value === p2) {
                    matchHint.textContent = "Passwords match";
                    matchHint.style.color = "var(--success)";
                } else {
                    matchHint.textContent = "Passwords do not match";
                    matchHint.style.color = "var(--error)";
                }
            }
            password2.addEventListener("input", checkMatch);
            password2.addEventListener("blur", checkMatch);

            function toggleVisibility(input, btn) {
                const isPassword = input.type === "password";
                input.type = isPassword ? "text" : "password";
                btn.textContent = isPassword ? "Hide" : "Show";
                btn.setAttribute("aria-label", isPassword ? "Hide password" : "Show password");
            }
            if (toggleBtn) toggleBtn.addEventListener("click", function () { toggleVisibility(password, toggleBtn); });
            if (toggleBtn2) toggleBtn2.addEventListener("click", function () { toggleVisibility(password2, toggleBtn2); });

            var modal = document.getElementById("msg-modal");
            if (modal) {
                modal.showModal();
                document.getElementById("close-msg-btn").addEventListener("click", function () {
                    modal.close();
                });
            }
        })();
    </script>
</body>
</html>
