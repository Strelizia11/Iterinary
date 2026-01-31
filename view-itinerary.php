<?php
session_start();
require __DIR__ . "/connection.php";
require_once __DIR__ . "/init-db.php";

$itinerary = null;
$stops = [];
$isOwner = false;
$canEdit = false;
$byCode = isset($_GET["code"]);

if ($byCode && !empty($_GET["code"])) {
    $code = trim($_GET["code"]);
    if ($conn) {
        try {
            $stmt = $conn->prepare("SELECT id, owner_email, title, share_code, start_date, end_date FROM itineraries WHERE share_code = ? LIMIT 1");
            $stmt->execute([$code]);
            $itinerary = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($itinerary) {
                $stmt = $conn->prepare("SELECT id, name, address, lat, lng, sort_order FROM itinerary_stops WHERE itinerary_id = ? ORDER BY sort_order ASC, id ASC");
                $stmt->execute([$itinerary["id"]]);
                $stops = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $userEmail = $_SESSION["user_email"] ?? "";
                $isOwner = $userEmail && strcasecmp($itinerary["owner_email"], $userEmail) === 0;
                if (!$isOwner && $userEmail) {
                    $stmt = $conn->prepare("SELECT 1 FROM itinerary_collaborators WHERE itinerary_id = ? AND user_email = ? LIMIT 1");
                    $stmt->execute([$itinerary["id"], $userEmail]);
                    $canEdit = (bool) $stmt->fetch();
                } else {
                    $canEdit = $isOwner;
                }
            }
        } catch (PDOException $e) {
            // ignore
        }
    }
} else {
    $id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
    if ($id < 1 || empty($_SESSION["signed_in"]) || empty($_SESSION["user_email"])) {
        header("Location: signIn/signInForm.php");
        exit;
    }
    $email = $_SESSION["user_email"];
    if ($conn) {
        try {
            $stmt = $conn->prepare("SELECT i.id, i.owner_email, i.title, i.share_code, i.start_date, i.end_date FROM itineraries i LEFT JOIN itinerary_collaborators c ON c.itinerary_id = i.id AND c.user_email = ? WHERE i.id = ? AND (i.owner_email = ? OR c.user_email = ?) LIMIT 1");
            $stmt->execute([$email, $id, $email, $email]);
            $itinerary = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($itinerary) {
                $isOwner = (strcasecmp($itinerary["owner_email"], $email) === 0);
                $canEdit = true;
                $stmt = $conn->prepare("SELECT id, name, address, lat, lng, sort_order FROM itinerary_stops WHERE itinerary_id = ? ORDER BY sort_order ASC, id ASC");
                $stmt->execute([$id]);
                $stops = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (PDOException $e) {
            // ignore
        }
    }
    if (!$itinerary) {
        header("Location: my-itineraries.php");
        exit;
    }
}

if (!$itinerary) {
    header("Location: Home.php");
    exit;
}

$waypoints = array_filter(array_map(function ($s) {
    return $s["address"] ?: $s["name"];
}, $stops));
$directionsUrl = "https://www.google.com/maps/dir/" . implode("/", array_map("urlencode", $waypoints));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($itinerary["title"]); ?> · Iterinary</title>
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
        nav .btn { padding: 10px 18px; background: var(--accent); color: var(--bg); border: none; border-radius: 8px; font-weight: 500; font-size: 14px; text-decoration: none; display: inline-block; font-family: inherit; }
        main { max-width: 800px; margin: 0 auto; padding: 48px 24px 80px; }
        h1 { font-family: "DM Serif Display", serif; font-size: 1.75rem; font-weight: 400; margin-bottom: 8px; color: var(--cream); }
        .meta { font-size: 14px; color: var(--text-muted); margin-bottom: 32px; }
        .section { margin-bottom: 32px; }
        .section h2 { font-size: 1.1rem; font-weight: 600; margin-bottom: 16px; color: var(--text); }
        .stops-list { display: flex; flex-direction: column; gap: 12px; }
        .stop { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 20px; }
        .stop .num { display: inline-block; width: 28px; height: 28px; border-radius: 50%; background: var(--accent); color: var(--bg); font-weight: 600; font-size: 13px; text-align: center; line-height: 28px; margin-right: 12px; }
        .stop .name { font-weight: 600; color: var(--text); }
        .stop .address { font-size: 13px; color: var(--text-muted); margin-top: 4px; }
        .map-placeholder { background: var(--surface-alt); border: 1px dashed var(--border); border-radius: 12px; padding: 48px 24px; text-align: center; color: var(--text-muted); font-size: 14px; margin-bottom: 24px; }
        .links { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 16px; }
        .links a { display: inline-flex; align-items: center; gap: 8px; padding: 12px 20px; background: var(--accent); color: var(--bg); text-decoration: none; border-radius: 8px; font-weight: 500; font-size: 14px; }
        .links a:hover { background: var(--accent-hover); }
        .links a.secondary { background: transparent; color: var(--accent); border: 1px solid var(--accent); }
        .links a.secondary:hover { background: rgba(201, 169, 98, 0.15); }
        .nearby { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 24px; }
        .nearby p { font-size: 14px; color: var(--text-muted); }
    </style>
</head>
<body>
    <header>
        <a href="Home.php" class="logo">Iterinary</a>
        <nav>
            <ul>
                <?php if ($canEdit || $isOwner): ?>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="edit-itinerary.php?id=<?php echo (int)$itinerary["id"]; ?>">Edit</a></li>
                <li><a href="my-itineraries.php">My itineraries</a></li>
                <li><a href="signOut.php" class="btn">Sign out</a></li>
                <?php else: ?>
                <li><a href="Home.php">Home</a></li>
                <li><a href="signIn/signInForm.php">Sign in</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>
    <main>
        <h1><?php echo htmlspecialchars($itinerary["title"]); ?></h1>
        <div class="meta">
            <?php if ($itinerary["start_date"]): ?>
            <?php echo htmlspecialchars($itinerary["start_date"]); ?>
            <?php if ($itinerary["end_date"]): ?> – <?php echo htmlspecialchars($itinerary["end_date"]); ?><?php endif; ?>
            <?php else: ?>
            Shared itinerary
            <?php endif; ?>
        </div>

        <div class="section">
            <h2>Map</h2>
            <div class="map-placeholder">
                Map view: set addresses on stops and use “Get routes” to open Google Maps with your waypoints.
            </div>
        </div>

        <div class="section">
            <h2>Stops</h2>
            <?php if (empty($stops)): ?>
            <p style="color: var(--text-muted);">No stops yet.<?php if ($isOwner): ?> <a href="edit-itinerary.php?id=<?php echo (int)$itinerary["id"]; ?>" style="color: var(--accent);">Add stops</a><?php endif; ?></p>
            <?php else: ?>
            <div class="stops-list">
                <?php foreach ($stops as $i => $stop): ?>
                <div class="stop">
                    <span class="num"><?php echo $i + 1; ?></span>
                    <span class="name"><?php echo htmlspecialchars($stop["name"]); ?></span>
                    <?php if (!empty($stop["address"])): ?><div class="address"><?php echo htmlspecialchars($stop["address"]); ?></div><?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if (count($waypoints) > 0): ?>
            <div class="links">
                <a href="<?php echo htmlspecialchars($directionsUrl); ?>" target="_blank" rel="noopener">Get routes (Google Maps)</a>
                <?php if ($canEdit): ?>
                <a href="edit-itinerary.php?id=<?php echo (int)$itinerary["id"]; ?>" class="secondary">Edit itinerary</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>

        <div class="section">
            <h2>Nearby restos & cafés</h2>
            <div class="nearby">
                <p>Recommendations near each stop will appear here. Use “Get routes” to open Google Maps and search for restaurants or cafés along the way.</p>
            </div>
        </div>
    </main>
</body>
</html>
