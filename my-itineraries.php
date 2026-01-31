<?php
session_start();
require_once __DIR__ . "/auth.php";
require_login();
require __DIR__ . "/connection.php";
require_once __DIR__ . "/init-db.php";

$_SESSION["csrf_token_itinerary"] = $_SESSION["csrf_token_itinerary"] ?? bin2hex(random_bytes(32));
$email = $_SESSION["user_email"];
$itineraries = [];
if ($conn) {
    try {
        $stmt = $conn->prepare("
            SELECT i.id, i.title, i.share_code, i.start_date, i.end_date, i.created_at, i.owner_email,
                   (i.owner_email = ?) AS is_owner
            FROM itineraries i
            LEFT JOIN itinerary_collaborators c ON c.itinerary_id = i.id AND c.user_email = ?
            WHERE i.owner_email = ? OR c.user_email = ?
            ORDER BY i.updated_at DESC
        ");
        $stmt->execute([$email, $email, $email, $email]);
        $itineraries = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        if (defined("DB_DEBUG") && DB_DEBUG) {
            $error = $e->getMessage();
        }
    }
}

$baseUrl = (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on" ? "https" : "http") . "://" . ($_SERVER["HTTP_HOST"] ?? "localhost") . dirname($_SERVER["SCRIPT_NAME"]);
$baseUrl = rtrim($baseUrl, "/");

$joinMessage = null;
$joinError = null;
if (isset($_GET["joined"])) $joinMessage = "You joined the itinerary.";
if (isset($_GET["error"])) {
    switch ($_GET["error"]) {
        case "not_found": $joinError = "No itinerary found with that code."; break;
        case "already_owner": $joinError = "You already own this itinerary."; break;
        case "already_joined": $joinError = "You already have access to this itinerary."; break;
        case "invalid_code": $joinError = "Enter a valid share code."; break;
        default: $joinError = "Could not join. Try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My itineraries · Iterinary</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root { --bg: #0d0d0c; --surface: #161614; --surface-alt: #1c1b18; --border: #2a2926; --text: #f2f0eb; --text-muted: #9a968c; --accent: #c9a962; --accent-hover: #d4b872; --cream: #e8e4dc; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: "Outfit", sans-serif; background: var(--bg); color: var(--text); line-height: 1.6; min-height: 100vh; }
        header { display: flex; align-items: center; justify-content: space-between; padding: 16px 32px; background: var(--surface); border-bottom: 1px solid var(--border); }
        .logo { font-family: "DM Serif Display", serif; font-size: 1.5rem; color: var(--text); text-decoration: none; }
        .logo:hover { color: var(--accent); }
        nav ul { display: flex; list-style: none; gap: 12px; align-items: center; }
        nav a { padding: 8px 16px; color: var(--text-muted); text-decoration: none; font-size: 14px; }
        nav a:hover { color: var(--accent); }
        nav .btn { padding: 10px 18px; background: var(--accent); color: var(--bg); border: none; border-radius: 8px; font-weight: 500; font-size: 14px; text-decoration: none; display: inline-block; font-family: inherit; cursor: pointer; }
        nav .btn:hover { background: var(--accent-hover); }
        main { max-width: 800px; margin: 0 auto; padding: 48px 24px 80px; }
        h1 { font-family: "DM Serif Display", serif; font-size: 1.75rem; font-weight: 400; margin-bottom: 8px; color: var(--cream); }
        .subtitle { color: var(--text-muted); font-size: 14px; margin-bottom: 32px; }
        .create-link { display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; background: var(--accent); color: var(--bg); text-decoration: none; border-radius: 8px; font-weight: 500; margin-bottom: 32px; transition: background 0.2s; }
        .create-link:hover { background: var(--accent-hover); }
        .join-box { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 24px; margin-bottom: 32px; }
        .join-box h3 { font-size: 1rem; font-weight: 600; margin-bottom: 12px; color: var(--text); }
        .join-box p { font-size: 14px; color: var(--text-muted); margin-bottom: 16px; }
        .join-form { display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end; }
        .join-form input { font-family: inherit; font-size: 15px; padding: 10px 14px; background: var(--bg); border: 1px solid var(--border); border-radius: 8px; color: var(--text); width: 160px; }
        .join-form button { padding: 10px 20px; background: var(--accent); color: var(--bg); border: none; border-radius: 8px; font-weight: 500; font-size: 14px; cursor: pointer; font-family: inherit; }
        .join-form button:hover { background: var(--accent-hover); }
        .join-msg { font-size: 14px; margin-bottom: 16px; padding: 10px 14px; border-radius: 8px; }
        .join-msg.success { background: rgba(122, 201, 122, 0.15); color: #7ac97a; }
        .join-msg.error { background: rgba(224, 122, 122, 0.15); color: #e07a7a; }
        .list { display: flex; flex-direction: column; gap: 16px; }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 20px 24px; display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
        .card:hover { border-color: rgba(201, 169, 98, 0.4); }
        .card-info { flex: 1; min-width: 0; }
        .card-title { font-size: 1.1rem; font-weight: 600; margin-bottom: 4px; color: var(--text); }
        .card-meta { font-size: 13px; color: var(--text-muted); }
        .card-actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .card-actions a, .card-actions button { padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 500; text-decoration: none; border: none; cursor: pointer; font-family: inherit; display: inline-block; }
        .card-actions a.primary { background: var(--accent); color: var(--bg); }
        .card-actions a.primary:hover { background: var(--accent-hover); }
        .card-actions a.secondary { background: transparent; color: var(--accent); border: 1px solid var(--accent); }
        .card-actions a.secondary:hover { background: rgba(201, 169, 98, 0.15); }
        .card-actions button.danger { background: transparent; color: var(--text-muted); border: 1px solid var(--border); }
        .card-actions button.danger:hover { border-color: #e07a7a; color: #e07a7a; }
        .qr-thumb { width: 48px; height: 48px; border-radius: 8px; object-fit: cover; border: 1px solid var(--border); }
        .empty { text-align: center; padding: 48px 24px; color: var(--text-muted); }
        .empty p { margin-bottom: 20px; }
    </style>
</head>
<body>
    <header>
        <a href="Home.php" class="logo">Iterinary</a>
        <nav>
            <ul>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li><a href="signOut.php" class="btn">Sign out</a></li>
            </ul>
        </nav>
    </header>
    <main>
        <h1>My itineraries</h1>
        <p class="subtitle">Create and manage your travel itineraries. Share with a code or QR. Join others with their code.</p>
        <a href="create-itinerary.php" class="create-link">+ Create itinerary</a>

        <div class="join-box">
            <h3>Join an itinerary</h3>
            <p>Enter the share code (or scan the QR) from someone else's itinerary to view and edit it with them. Only the owner can delete.</p>
            <?php if ($joinMessage): ?><p class="join-msg success"><?php echo htmlspecialchars($joinMessage); ?></p><?php endif; ?>
            <?php if ($joinError): ?><p class="join-msg error"><?php echo htmlspecialchars($joinError); ?></p><?php endif; ?>
            <form method="post" action="join-itinerary.php" class="join-form">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token_itinerary"] ?? ""); ?>">
                <div>
                    <label for="join_code" style="display:block;font-size:12px;color:var(--text-muted);margin-bottom:4px;">Share code</label>
                    <input type="text" name="code" id="join_code" placeholder="e.g. ABC12XYZ" maxlength="20" required>
                </div>
                <button type="submit" name="join">Join</button>
            </form>
        </div>

        <?php if (!empty($itineraries)): ?>
        <div class="list">
            <?php foreach ($itineraries as $it):
                $viewUrl = $baseUrl . "/view-itinerary.php?code=" . urlencode($it["share_code"] ?? "");
                $isOwner = !empty($it["is_owner"]);
            ?>
            <div class="card">
                <div class="card-info" style="display: flex; align-items: center; gap: 16px;">
                    <?php if (!empty($it["share_code"])): ?>
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=48x48&data=<?php echo urlencode($viewUrl); ?>" alt="QR" class="qr-thumb" width="48" height="48">
                    <?php endif; ?>
                    <div>
                        <div class="card-title"><?php echo htmlspecialchars($it["title"]); ?><?php if (!$isOwner): ?> <span style="font-size:12px;color:var(--text-muted);font-weight:400;">(shared)</span><?php endif; ?></div>
                        <div class="card-meta">
                            <?php echo htmlspecialchars(date("M j, Y", strtotime($it["created_at"]))); ?>
                            <?php if (!empty($it["share_code"])): ?>
                            · Code: <strong><?php echo htmlspecialchars($it["share_code"]); ?></strong>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="card-actions">
                    <a href="view-itinerary.php?id=<?php echo (int)$it["id"]; ?>" class="secondary">View</a>
                    <a href="edit-itinerary.php?id=<?php echo (int)$it["id"]; ?>" class="primary">Edit</a>
                    <?php if (!empty($it["share_code"])): ?>
                    <a href="<?php echo htmlspecialchars($viewUrl); ?>" class="secondary" target="_blank">Share link</a>
                    <?php endif; ?>
                    <?php if ($isOwner): ?>
                    <form method="post" action="delete-itinerary.php" style="display:inline;" onsubmit="return confirm('Delete this itinerary?');">
                        <input type="hidden" name="id" value="<?php echo (int)$it["id"]; ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION["csrf_token_itinerary"] ?? ""); ?>">
                        <button type="submit" name="delete" class="danger">Delete</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty">
            <p>You don't have any itineraries yet.</p>
            <a href="create-itinerary.php" class="create-link">Create your first itinerary</a>
        </div>
        <?php endif; ?>
    </main>
</body>
</html>
