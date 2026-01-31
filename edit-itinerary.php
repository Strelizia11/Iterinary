<?php
session_start();
require_once __DIR__ . "/auth.php";
require_login();
require __DIR__ . "/connection.php";
require_once __DIR__ . "/init-db.php";

$email = $_SESSION["user_email"];
$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
if ($id < 1) {
    header("Location: my-itineraries.php");
    exit;
}

$itinerary = null;
$stops = [];
$isOwner = false;
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT id, owner_email, title, share_code, start_date, end_date FROM itineraries WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $itinerary = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($itinerary) {
            $isOwner = (strcasecmp($itinerary["owner_email"], $email) === 0);
            $stmt = $conn->prepare("SELECT 1 FROM itinerary_collaborators WHERE itinerary_id = ? AND user_email = ? LIMIT 1");
            $stmt->execute([$id, $email]);
            $isCollaborator = (bool) $stmt->fetch();
            if (!$isOwner && !$isCollaborator) {
                $itinerary = null;
            } elseif ($itinerary) {
                $stmt = $conn->prepare("SELECT id, name, address, lat, lng, sort_order FROM itinerary_stops WHERE itinerary_id = ? ORDER BY sort_order ASC, id ASC");
                $stmt->execute([$id]);
                $stops = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        }
    } catch (PDOException $e) {
        if (defined("DB_DEBUG") && DB_DEBUG) {
            $error = $e->getMessage();
        }
    }
}

if (!$itinerary) {
    header("Location: my-itineraries.php");
    exit;
}

$message = null;
$messageType = null;
if (isset($_GET["created"])) {
    $message = "Itinerary created. Add stops below and share the code.";
    $messageType = "success";
} elseif (isset($_GET["saved"])) {
    $message = "Changes saved.";
    $messageType = "success";
}

// POST: update title/dates or add stop
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    if (!hash_equals($_SESSION["csrf_token_itinerary"] ?? "", $token)) {
        header("Location: edit-itinerary.php?id=" . $id . "&error=invalid_request");
        exit;
    }
    if (isset($_POST["update_itinerary"])) {
        $title = isset($_POST["title"]) ? trim(preg_replace("/\s+/", " ", $_POST["title"])) : "";
        if (strlen($title) < 1 || strlen($title) > 255) {
            header("Location: edit-itinerary.php?id=" . $id . "&error=invalid_title");
            exit;
        }
        $startDate = !empty($_POST["start_date"]) ? $_POST["start_date"] : null;
        $endDate = !empty($_POST["end_date"]) ? $_POST["end_date"] : null;
        try {
            $stmt = $conn->prepare("UPDATE itineraries SET title = ?, start_date = ?, end_date = ? WHERE id = ?");
            $stmt->execute([$title, $startDate, $endDate, $id]);
        } catch (PDOException $e) {
            // ignore
        }
        header("Location: edit-itinerary.php?id=" . $id . "&saved=1");
        exit;
    }
    if (isset($_POST["add_stop"])) {
        $name = isset($_POST["stop_name"]) ? trim(preg_replace("/\s+/", " ", $_POST["stop_name"])) : "";
        if (strlen($name) < 1 || strlen($name) > 255) {
            header("Location: edit-itinerary.php?id=" . $id . "&error=invalid_stop");
            exit;
        }
        $address = isset($_POST["stop_address"]) ? trim($_POST["stop_address"]) : null;
        if (strlen($address) > 500) $address = substr($address, 0, 500);
        $maxOrder = 0;
        foreach ($stops as $s) $maxOrder = max($maxOrder, (int)$s["sort_order"]);
        try {
            $stmt = $conn->prepare("INSERT INTO itinerary_stops (itinerary_id, name, address, sort_order) VALUES (?, ?, ?, ?)");
            $stmt->execute([$id, $name, $address ?: null, $maxOrder + 1]);
        } catch (PDOException $e) {
            // ignore
        }
        header("Location: edit-itinerary.php?id=" . $id . "&saved=1");
        exit;
    }
}

$_SESSION["csrf_token_itinerary"] = $_SESSION["csrf_token_itinerary"] ?? bin2hex(random_bytes(32));
if (isset($_GET["error"])) {
    $messageType = "error";
    $message = $_GET["error"] === "invalid_title" ? "Enter a valid title." : ($_GET["error"] === "invalid_stop" ? "Enter a stop name." : "Request invalid.");
}

$viewUrl = (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on" ? "https" : "http") . "://" . ($_SERVER["HTTP_HOST"] ?? "localhost") . dirname($_SERVER["SCRIPT_NAME"]) . "/view-itinerary.php?code=" . urlencode($itinerary["share_code"] ?? "");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit itinerary · Iterinary</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root { --bg: #0d0d0c; --surface: #161614; --border: #2a2926; --text: #f2f0eb; --text-muted: #9a968c; --accent: #c9a962; --accent-hover: #d4b872; --cream: #e8e4dc; --error: #e07a7a; --success: #7ac97a; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: "Outfit", sans-serif; background: var(--bg); color: var(--text); line-height: 1.6; min-height: 100vh; }
        header { display: flex; align-items: center; justify-content: space-between; padding: 16px 32px; background: var(--surface); border-bottom: 1px solid var(--border); }
        .logo { font-family: "DM Serif Display", serif; font-size: 1.5rem; color: var(--text); text-decoration: none; }
        .logo:hover { color: var(--accent); }
        nav ul { display: flex; list-style: none; gap: 12px; }
        nav a { padding: 8px 16px; color: var(--text-muted); text-decoration: none; font-size: 14px; }
        nav a:hover { color: var(--accent); }
        nav .btn { padding: 10px 18px; background: var(--accent); color: var(--bg); border: none; border-radius: 8px; font-weight: 500; font-size: 14px; text-decoration: none; display: inline-block; font-family: inherit; }
        main { max-width: 640px; margin: 0 auto; padding: 48px 24px 80px; }
        h1 { font-family: "DM Serif Display", serif; font-size: 1.75rem; font-weight: 400; margin-bottom: 8px; color: var(--cream); }
        .back { display: inline-block; color: var(--text-muted); text-decoration: none; font-size: 14px; margin-bottom: 24px; }
        .back:hover { color: var(--accent); }
        form { display: flex; flex-direction: column; gap: 20px; margin-bottom: 32px; }
        label { font-size: 13px; font-weight: 500; color: var(--text-muted); display: block; margin-bottom: 6px; }
        input[type="text"], input[type="date"], input[type="number"] { font-family: inherit; font-size: 15px; padding: 12px 14px; background: var(--surface); border: 1px solid var(--border); border-radius: 8px; color: var(--text); width: 100%; }
        input:focus { outline: none; border-color: var(--accent); }
        button[type="submit"], .btn-submit { font-family: inherit; font-size: 15px; font-weight: 500; padding: 14px; background: var(--accent); color: var(--bg); border: none; border-radius: 8px; cursor: pointer; }
        button[type="submit"]:hover, .btn-submit:hover { background: var(--accent-hover); }
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; }
        .alert.error { background: rgba(224, 122, 122, 0.15); color: var(--error); border: 1px solid var(--error); }
        .alert.success { background: rgba(122, 201, 122, 0.15); color: var(--success); border: 1px solid var(--success); }
        .share-box { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 24px; margin-bottom: 32px; }
        .share-box h3 { font-size: 1rem; margin-bottom: 12px; color: var(--text); }
        .share-box .code { font-family: monospace; font-size: 1.25rem; font-weight: 600; color: var(--accent); margin-bottom: 12px; }
        .share-box a { color: var(--accent); text-decoration: none; font-size: 14px; word-break: break-all; }
        .share-box a:hover { text-decoration: underline; }
        .stops-list { margin-top: 24px; }
        .stops-list h3 { font-size: 1.1rem; margin-bottom: 16px; color: var(--cream); }
        .stop-item { background: var(--surface); border: 1px solid var(--border); border-radius: 8px; padding: 16px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; }
        .stop-item .name { font-weight: 600; color: var(--text); }
        .stop-item .address { font-size: 13px; color: var(--text-muted); margin-top: 4px; }
        .stop-item form { margin: 0; display: inline; }
        .stop-item button { padding: 6px 12px; font-size: 13px; background: transparent; color: var(--text-muted); border: 1px solid var(--border); border-radius: 6px; cursor: pointer; font-family: inherit; }
        .stop-item button:hover { border-color: var(--error); color: var(--error); }
        .add-stop { margin-top: 16px; padding-top: 20px; border-top: 1px solid var(--border); }
    </style>
</head>
<body>
    <header>
        <a href="Home.php" class="logo">Iterinary</a>
        <nav><ul><li><a href="dashboard.php">Dashboard</a></li><li><a href="my-itineraries.php">My itineraries</a></li><li><a href="profile.php">Profile</a></li><li><a href="signOut.php" class="btn">Sign out</a></li></ul></nav>
    </header>
    <main>
        <a href="my-itineraries.php" class="back">← Back to My itineraries</a>
        <h1><?php echo htmlspecialchars($itinerary["title"]); ?></h1>
        <?php if ($message): ?><div class="alert <?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>

        <div class="share-box">
            <h3>Share with code or QR</h3>
            <p class="code"><?php echo htmlspecialchars($itinerary["share_code"] ?? "—"); ?></p>
            <?php if (!empty($itinerary["share_code"])): ?>
            <p style="margin-bottom:12px;"><img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=<?php echo urlencode($viewUrl); ?>" alt="QR code" width="200" height="200" style="border-radius:8px;border:1px solid var(--border);"></p>
            <?php endif; ?>
            <p><a href="<?php echo htmlspecialchars($viewUrl); ?>" target="_blank" rel="noopener"><?php echo htmlspecialchars($viewUrl); ?></a></p>
            <p style="margin-top:12px;font-size:13px;color:var(--text-muted);">Anyone with this link or code can view the itinerary. Others can join via My itineraries → Join itinerary.</p>
        </div>

        <form method="post" action="edit-itinerary.php?id=<?php echo $id; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token_itinerary"]); ?>">
            <input type="hidden" name="update_itinerary" value="1">
            <div><label for="title">Title *</label><input type="text" name="title" id="title" required maxlength="255" value="<?php echo htmlspecialchars($itinerary["title"]); ?>"></div>
            <div><label for="start_date">Start date</label><input type="date" name="start_date" id="start_date" value="<?php echo $itinerary["start_date"] ? htmlspecialchars($itinerary["start_date"]) : ""; ?>"></div>
            <div><label for="end_date">End date</label><input type="date" name="end_date" id="end_date" value="<?php echo $itinerary["end_date"] ? htmlspecialchars($itinerary["end_date"]) : ""; ?>"></div>
            <button type="submit">Save itinerary</button>
        </form>

        <div class="stops-list">
            <h3>Stops</h3>
            <?php foreach ($stops as $stop): ?>
            <div class="stop-item">
                <div>
                    <div class="name"><?php echo htmlspecialchars($stop["name"]); ?></div>
                    <?php if (!empty($stop["address"])): ?><div class="address"><?php echo htmlspecialchars($stop["address"]); ?></div><?php endif; ?>
                </div>
                <form method="post" action="delete-stop.php" style="display:inline;" onsubmit="return confirm('Remove this stop?');">
                    <input type="hidden" name="id" value="<?php echo (int)$stop["id"]; ?>">
                    <input type="hidden" name="itinerary_id" value="<?php echo $id; ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token_itinerary"]); ?>">
                    <button type="submit" name="delete">Remove</button>
                </form>
            </div>
            <?php endforeach; ?>

            <div class="add-stop">
                <h3 style="margin-bottom:12px;">Add stop</h3>
                <form method="post" action="edit-itinerary.php?id=<?php echo $id; ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token_itinerary"]); ?>">
                    <input type="hidden" name="add_stop" value="1">
                    <div style="margin-bottom:12px;"><label for="stop_name">Stop name *</label><input type="text" name="stop_name" id="stop_name" required maxlength="255" placeholder="e.g. Tokyo Station"></div>
                    <div style="margin-bottom:12px;"><label for="stop_address">Address (optional)</label><input type="text" name="stop_address" id="stop_address" maxlength="500" placeholder="Full address for map"></div>
                    <button type="submit">Add stop</button>
                </form>
            </div>
        </div>

        <p style="margin-top:32px;"><a href="view-itinerary.php?id=<?php echo $id; ?>" class="back">View itinerary →</a></p>
    </main>
</body>
</html>
