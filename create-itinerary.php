<?php
session_start();
require_once __DIR__ . "/auth.php";
require_login();
require __DIR__ . "/connection.php";
require_once __DIR__ . "/init-db.php";

$email = $_SESSION["user_email"];
$message = null;
$messageType = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    if (!hash_equals($_SESSION["csrf_token_itinerary"] ?? "", $token)) {
        header("Location: my-itineraries.php?error=invalid_request");
        exit;
    }
    $title = isset($_POST["title"]) ? trim($_POST["title"]) : "";
    $title = preg_replace("/\s+/", " ", $title);
    if (strlen($title) < 1 || strlen($title) > 255) {
        header("Location: create-itinerary.php?error=invalid_title");
        exit;
    }
    $startDate = !empty($_POST["start_date"]) ? $_POST["start_date"] : null;
    $endDate = !empty($_POST["end_date"]) ? $_POST["end_date"] : null;
    if ($conn) {
        try {
            $shareCode = generate_share_code($conn);
            $stmt = $conn->prepare("INSERT INTO itineraries (owner_email, title, share_code, start_date, end_date) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$email, $title, $shareCode, $startDate ?: null, $endDate ?: null]);
            $id = (int) $conn->lastInsertId();
            header("Location: edit-itinerary.php?id=" . $id . "&created=1");
            exit;
        } catch (PDOException $e) {
            if (defined("DB_DEBUG") && DB_DEBUG) {
                $message = "Error: " . htmlspecialchars($e->getMessage());
                $messageType = "error";
            } else {
                header("Location: create-itinerary.php?error=save");
                exit;
            }
        }
    }
}

$_SESSION["csrf_token_itinerary"] = $_SESSION["csrf_token_itinerary"] ?? bin2hex(random_bytes(32));
if (isset($_GET["error"])) {
    $messageType = "error";
    $message = $_GET["error"] === "invalid_title" ? "Enter a title (1–255 characters)." : "Could not save. Try again.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create itinerary · Iterinary</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root { --bg: #0d0d0c; --surface: #161614; --border: #2a2926; --text: #f2f0eb; --text-muted: #9a968c; --accent: #c9a962; --accent-hover: #d4b872; --cream: #e8e4dc; --error: #e07a7a; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: "Outfit", sans-serif; background: var(--bg); color: var(--text); line-height: 1.6; min-height: 100vh; }
        header { display: flex; align-items: center; justify-content: space-between; padding: 16px 32px; background: var(--surface); border-bottom: 1px solid var(--border); }
        .logo { font-family: "DM Serif Display", serif; font-size: 1.5rem; color: var(--text); text-decoration: none; }
        .logo:hover { color: var(--accent); }
        nav ul { display: flex; list-style: none; gap: 12px; }
        nav a { padding: 8px 16px; color: var(--text-muted); text-decoration: none; font-size: 14px; }
        nav a:hover { color: var(--accent); }
        nav .btn { padding: 10px 18px; background: var(--accent); color: var(--bg); border: none; border-radius: 8px; font-weight: 500; font-size: 14px; text-decoration: none; display: inline-block; font-family: inherit; }
        main { max-width: 560px; margin: 0 auto; padding: 48px 24px 80px; }
        h1 { font-family: "DM Serif Display", serif; font-size: 1.75rem; font-weight: 400; margin-bottom: 8px; color: var(--cream); }
        .subtitle { color: var(--text-muted); font-size: 14px; margin-bottom: 28px; }
        form { display: flex; flex-direction: column; gap: 20px; }
        label { font-size: 13px; font-weight: 500; color: var(--text-muted); display: block; margin-bottom: 6px; }
        input[type="text"], input[type="date"] { font-family: inherit; font-size: 15px; padding: 12px 14px; background: var(--surface); border: 1px solid var(--border); border-radius: 8px; color: var(--text); width: 100%; }
        input:focus { outline: none; border-color: var(--accent); }
        button[type="submit"] { font-family: inherit; font-size: 15px; font-weight: 500; padding: 14px; background: var(--accent); color: var(--bg); border: none; border-radius: 8px; cursor: pointer; }
        button[type="submit"]:hover { background: var(--accent-hover); }
        .back { display: inline-block; color: var(--text-muted); text-decoration: none; font-size: 14px; margin-bottom: 24px; }
        .back:hover { color: var(--accent); }
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; }
        .alert.error { background: rgba(224, 122, 122, 0.15); color: var(--error); border: 1px solid var(--error); }
    </style>
</head>
<body>
    <header>
        <a href="Home.php" class="logo">Iterinary</a>
        <nav><ul><li><a href="dashboard.php">Dashboard</a></li><li><a href="my-itineraries.php">My itineraries</a></li><li><a href="profile.php">Profile</a></li><li><a href="signOut.php" class="btn">Sign out</a></li></ul></nav>
    </header>
    <main>
        <a href="my-itineraries.php" class="back">← Back to My itineraries</a>
        <h1>Create itinerary</h1>
        <p class="subtitle">Add a title and optional dates. You can add stops and share code after saving.</p>
        <?php if ($message): ?><div class="alert <?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
        <form method="post" action="create-itinerary.php">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token_itinerary"]); ?>">
            <div>
                <label for="title">Title *</label>
                <input type="text" name="title" id="title" required maxlength="255" placeholder="e.g. Tokyo trip March 2025">
            </div>
            <div>
                <label for="start_date">Start date (optional)</label>
                <input type="date" name="start_date" id="start_date">
            </div>
            <div>
                <label for="end_date">End date (optional)</label>
                <input type="date" name="end_date" id="end_date">
            </div>
            <button type="submit" name="create">Create itinerary</button>
        </form>
    </main>
</body>
</html>
