<?php
session_start();
require_once __DIR__ . "/auth.php";
require_login();
require __DIR__ . "/connection.php";
require_once __DIR__ . "/init-db.php";

$_SESSION["csrf_token_profile"] = $_SESSION["csrf_token_profile"] ?? bin2hex(random_bytes(32));
$email = $_SESSION["user_email"];
$user = null;
$bucketList = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT fname, lname, email, address, birthdate FROM userinfo WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt = $conn->prepare("SELECT id, item, checked, sort_order FROM bucket_list WHERE user_email = ? ORDER BY sort_order ASC, id ASC");
        $stmt->execute([$email]);
        $bucketList = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // ignore - userinfo may not have address/birthdate yet
        if ($user === null) {
            $stmt = $conn->prepare("SELECT fname, lname, email FROM userinfo WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    }
}
$firstName = $user ? trim($user["fname"] ?? "") : "";
$lastName = $user ? trim($user["lname"] ?? "") : "";
$fullName = trim($firstName . " " . $lastName);
$address = $user && isset($user["address"]) ? trim($user["address"] ?? "") : "";
$birthdate = $user && isset($user["birthdate"]) ? $user["birthdate"] : "";
$age = null;
if ($birthdate) {
    $bd = new DateTime($birthdate);
    $now = new DateTime();
    $age = $bd->diff($now)->y;
}
$message = null;
$messageType = null;
if (isset($_GET["saved"])) {
    $message = "Profile saved.";
    $messageType = "success";
} elseif (isset($_GET["error"])) {
    $messageType = "error";
    $message = $_GET["error"] === "invalid_request" ? "Invalid request." : ($_GET["error"] === "bucket" ? "Enter a bucket list item (1–500 characters)." : "Could not save.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile · Iterinary</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root { --bg: #0d0d0c; --surface: #161614; --surface-alt: #1c1b18; --border: #2a2926; --text: #f2f0eb; --text-muted: #9a968c; --accent: #c9a962; --accent-hover: #d4b872; --cream: #e8e4dc; --error: #e07a7a; --success: #7ac97a; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: "Outfit", sans-serif; background: var(--bg); color: var(--text); line-height: 1.6; min-height: 100vh; }
        header { display: flex; align-items: center; justify-content: space-between; padding: 16px 32px; background: var(--surface); border-bottom: 1px solid var(--border); }
        .logo { font-family: "DM Serif Display", serif; font-size: 1.5rem; color: var(--text); text-decoration: none; }
        .logo:hover { color: var(--accent); }
        nav ul { display: flex; list-style: none; gap: 12px; align-items: center; }
        nav a { padding: 8px 16px; color: var(--text-muted); text-decoration: none; font-size: 14px; }
        nav a:hover { color: var(--accent); }
        nav .btn { padding: 10px 18px; background: var(--accent); color: var(--bg); border: none; border-radius: 8px; font-weight: 500; font-size: 14px; text-decoration: none; display: inline-block; font-family: inherit; }
        main { max-width: 560px; margin: 0 auto; padding: 48px 24px 80px; }
        h1 { font-family: "DM Serif Display", serif; font-size: 1.75rem; font-weight: 400; margin-bottom: 8px; color: var(--cream); }
        .subtitle { color: var(--text-muted); font-size: 14px; margin-bottom: 32px; }
        .back { display: inline-block; color: var(--text-muted); text-decoration: none; font-size: 14px; margin-bottom: 24px; }
        .back:hover { color: var(--accent); }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 24px; margin-bottom: 24px; }
        .card h3 { font-size: 1rem; font-weight: 600; margin-bottom: 16px; color: var(--text); }
        .card p { font-size: 14px; color: var(--text-muted); margin-bottom: 8px; }
        .card p strong { color: var(--text); }
        form { display: flex; flex-direction: column; gap: 16px; margin-top: 16px; }
        label { font-size: 13px; font-weight: 500; color: var(--text-muted); display: block; margin-bottom: 6px; }
        input[type="text"], input[type="date"], textarea { font-family: inherit; font-size: 15px; padding: 12px 14px; background: var(--bg); border: 1px solid var(--border); border-radius: 8px; color: var(--text); width: 100%; }
        input:focus, textarea:focus { outline: none; border-color: var(--accent); }
        textarea { min-height: 80px; resize: vertical; }
        button[type="submit"] { font-family: inherit; font-size: 14px; font-weight: 500; padding: 12px 20px; background: var(--accent); color: var(--bg); border: none; border-radius: 8px; cursor: pointer; align-self: flex-start; }
        button[type="submit"]:hover { background: var(--accent-hover); }
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; }
        .alert.error { background: rgba(224, 122, 122, 0.15); color: var(--error); border: 1px solid var(--error); }
        .alert.success { background: rgba(122, 201, 122, 0.15); color: var(--success); border: 1px solid var(--success); }
        .bucket-item { display: flex; align-items: center; gap: 12px; padding: 12px 0; border-bottom: 1px solid var(--border); }
        .bucket-item:last-child { border-bottom: none; }
        .bucket-item input[type="checkbox"] { width: 20px; height: 20px; accent-color: var(--accent); cursor: pointer; }
        .bucket-item label { margin: 0; flex: 1; cursor: pointer; font-size: 15px; color: var(--text); }
        .bucket-item.checked label { text-decoration: line-through; color: var(--text-muted); }
        .bucket-item form { margin: 0; display: inline; }
        .bucket-item button { padding: 6px 12px; font-size: 12px; background: transparent; color: var(--text-muted); border: 1px solid var(--border); border-radius: 6px; cursor: pointer; font-family: inherit; }
        .bucket-item button:hover { border-color: var(--error); color: var(--error); }
        .bucket-add { margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--border); }
    </style>
</head>
<body>
    <header>
        <a href="Home.php" class="logo">Iterinary</a>
        <nav>
            <ul>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="my-itineraries.php">My itineraries</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li><a href="signOut.php" class="btn">Sign out</a></li>
            </ul>
        </nav>
    </header>
    <main>
        <a href="dashboard.php" class="back">← Back to Dashboard</a>
        <h1>Profile</h1>
        <p class="subtitle">Your account info and bucket list.</p>
        <?php if ($message): ?><div class="alert <?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>

        <div class="card">
            <h3>Your info</h3>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($email); ?></p>
            <?php if ($fullName): ?><p><strong>Name:</strong> <?php echo htmlspecialchars($fullName); ?></p><?php endif; ?>
            <?php if ($age !== null): ?><p><strong>Age:</strong> <?php echo (int) $age; ?> years</p><?php endif; ?>
            <form method="post" action="profile-update.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token_profile"]); ?>">
                <div>
                    <label for="address">Address</label>
                    <input type="text" name="address" id="address" maxlength="500" placeholder="City, country or full address" value="<?php echo htmlspecialchars($address); ?>">
                </div>
                <div>
                    <label for="birthdate">Birthdate</label>
                    <input type="date" name="birthdate" id="birthdate" value="<?php echo htmlspecialchars($birthdate); ?>">
                </div>
                <button type="submit">Save profile</button>
            </form>
        </div>

        <div class="card">
            <h3>Bucket list</h3>
            <p style="font-size: 14px; color: var(--text-muted); margin-bottom: 12px;">Add places or experiences you want to do. Check off when done.</p>
            <?php foreach ($bucketList as $row): ?>
            <div class="bucket-item <?php echo $row["checked"] ? "checked" : ""; ?>">
                <form method="post" action="bucket-toggle.php" style="display: inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token_profile"]); ?>">
                    <input type="hidden" name="id" value="<?php echo (int) $row["id"]; ?>">
                    <input type="checkbox" name="toggle" <?php echo $row["checked"] ? "checked" : ""; ?> onchange="this.form.submit()" id="b<?php echo (int) $row["id"]; ?>">
                </form>
                <label for="b<?php echo (int) $row["id"]; ?>"><?php echo htmlspecialchars($row["item"]); ?></label>
                <form method="post" action="bucket-remove.php" style="display: inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token_profile"]); ?>">
                    <input type="hidden" name="id" value="<?php echo (int) $row["id"]; ?>">
                    <button type="submit" name="remove">Remove</button>
                </form>
            </div>
            <?php endforeach; ?>
            <div class="bucket-add">
                <form method="post" action="bucket-add.php">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token_profile"]); ?>">
                    <label for="new_item">Add bucket list item</label>
                    <input type="text" name="item" id="new_item" required maxlength="500" placeholder="e.g. Visit Tokyo" style="margin-top: 6px; margin-bottom: 12px;">
                    <button type="submit">Add</button>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
