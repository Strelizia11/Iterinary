<?php
/**
 * Search places via OpenStreetMap Nominatim. Optional: famous places near an address via Overpass.
 * Requires User-Agent for Nominatim (see https://operations.osmfoundation.org/policies/nominatim/).
 */
session_start();
$logged_in = !empty($_SESSION["signed_in"]) && !empty($_SESSION["user_email"]);
$q = isset($_GET["q"]) ? trim($_GET["q"]) : "";
$near = isset($_GET["near"]) ? trim($_GET["near"]) : "";
$places = [];
$error = null;
$title = "Search places";

$opts = [
    "http" => [
        "header" => "User-Agent: Iterinary/1.0 (Travel itinerary app; contact@example.com)\r\n"
    ]
];
$context = stream_context_create($opts);

if ($near !== "") {
    $title = "Places near " . htmlspecialchars($near);
    $lat = $lon = null;
    $url = "https://nominatim.openstreetmap.org/search?" . http_build_query(["q" => $near, "format" => "json", "limit" => 1]);
    $json = @file_get_contents($url, false, $context);
    if ($json) {
        $data = json_decode($json, true);
        if (!empty($data[0]["lat"]) && !empty($data[0]["lon"])) {
            $lat = (float) $data[0]["lat"];
            $lon = (float) $data[0]["lon"];
            $radius = 5000;
            $overpass = "https://overpass-api.de/api/interpreter?data=" . urlencode("[out:json];(node(around:" . $radius . "," . $lat . "," . $lon . ")[tourism];node(around:" . $radius . "," . $lat . "," . $lon . ")[amenity=restaurant];node(around:" . $radius . "," . $lat . "," . $lon . ")[amenity=cafe];);out body 25;");
            $opts2 = ["http" => ["header" => "User-Agent: Iterinary/1.0\r\n", "timeout" => 15]];
            $ov = @file_get_contents($overpass, false, stream_context_create($opts2));
            if ($ov) {
                $ovData = json_decode($ov, true);
                if (!empty($ovData["elements"])) {
                    foreach ($ovData["elements"] as $el) {
                        $name = $el["tags"]["name"] ?? ($el["tags"]["tourism"] ?? $el["tags"]["amenity"] ?? "Place");
                        $places[] = [
                            "name" => $name,
                            "display_name" => $name,
                            "lat" => $el["lat"] ?? null,
                            "lon" => $el["lon"] ?? null,
                            "osm_type" => $el["type"] ?? "",
                            "osm_id" => $el["id"] ?? 0,
                        ];
                    }
                }
            }
        }
    }
    if (empty($places)) {
        $url = "https://nominatim.openstreetmap.org/search?" . http_build_query(["q" => "attraction " . $near, "format" => "json", "limit" => 15]);
        $json = @file_get_contents($url, false, $context);
        if ($json) {
            $data = json_decode($json, true);
            if (is_array($data)) {
                $places = array_map(function ($r) {
                    return [
                        "name" => $r["name"] ?? $r["display_name"],
                        "display_name" => $r["display_name"] ?? "",
                        "lat" => $r["lat"] ?? null,
                        "lon" => $r["lon"] ?? null,
                    ];
                }, $data);
            }
        }
    }
} elseif ($q !== "") {
    $title = "Search: " . htmlspecialchars($q);
    $url = "https://nominatim.openstreetmap.org/search?" . http_build_query(["q" => $q, "format" => "json", "limit" => 15]);
    $json = @file_get_contents($url, false, $context);
    if ($json) {
        $data = json_decode($json, true);
        if (is_array($data)) {
            $places = array_map(function ($r) {
                return [
                    "name" => $r["name"] ?? $r["display_name"],
                    "display_name" => $r["display_name"] ?? "",
                    "lat" => $r["lat"] ?? null,
                    "lon" => $r["lon"] ?? null,
                ];
            }, $data);
        }
    } else {
        $error = "Search temporarily unavailable. Try again later.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title); ?> · Iterinary</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root { --bg: #0d0d0c; --surface: #161614; --border: #2a2926; --text: #f2f0eb; --text-muted: #9a968c; --accent: #c9a962; --accent-hover: #d4b872; --cream: #e8e4dc; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: "Outfit", sans-serif; background: var(--bg); color: var(--text); line-height: 1.6; min-height: 100vh; }
        header { display: flex; align-items: center; justify-content: space-between; padding: 16px 32px; background: var(--surface); border-bottom: 1px solid var(--border); }
        .logo { font-family: "DM Serif Display", serif; font-size: 1.5rem; color: var(--text); text-decoration: none; }
        .logo:hover { color: var(--accent); }
        nav ul { display: flex; list-style: none; gap: 12px; }
        nav a { padding: 8px 16px; color: var(--text-muted); text-decoration: none; font-size: 14px; }
        nav a:hover { color: var(--accent); }
        nav .btn { padding: 10px 18px; background: var(--accent); color: var(--bg); border: none; border-radius: 8px; font-weight: 500; font-size: 14px; text-decoration: none; display: inline-block; font-family: inherit; }
        main { max-width: 720px; margin: 0 auto; padding: 48px 24px 80px; }
        h1 { font-family: "DM Serif Display", serif; font-size: 1.75rem; font-weight: 400; margin-bottom: 8px; color: var(--cream); }
        .subtitle { color: var(--text-muted); font-size: 14px; margin-bottom: 28px; }
        .back { display: inline-block; color: var(--text-muted); text-decoration: none; font-size: 14px; margin-bottom: 24px; }
        .back:hover { color: var(--accent); }
        .search-form { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 32px; }
        .search-form input { flex: 1; min-width: 200px; font-family: inherit; font-size: 15px; padding: 12px 14px; background: var(--surface); border: 1px solid var(--border); border-radius: 8px; color: var(--text); }
        .search-form input:focus { outline: none; border-color: var(--accent); }
        .search-form button { font-family: inherit; font-size: 15px; font-weight: 500; padding: 12px 24px; background: var(--accent); color: var(--bg); border: none; border-radius: 8px; cursor: pointer; }
        .search-form button:hover { background: var(--accent-hover); }
        .place-list { display: flex; flex-direction: column; gap: 12px; }
        .place-item { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 20px; display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; }
        .place-item:hover { border-color: rgba(201, 169, 98, 0.4); }
        .place-name { font-weight: 600; color: var(--text); margin-bottom: 4px; }
        .place-addr { font-size: 13px; color: var(--text-muted); }
        .place-item a { padding: 8px 16px; background: var(--accent); color: var(--bg); text-decoration: none; border-radius: 8px; font-size: 14px; font-weight: 500; }
        .place-item a:hover { background: var(--accent-hover); }
        .empty { text-align: center; padding: 48px 24px; color: var(--text-muted); }
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 24px; font-size: 14px; background: rgba(224, 122, 122, 0.15); color: #e07a7a; border: 1px solid #e07a7a; }
    </style>
</head>
<body>
    <header>
        <a href="Home.php" class="logo">Iterinary</a>
        <nav>
            <ul>
                <?php if ($logged_in): ?>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="my-itineraries.php">My itineraries</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li><a href="signOut.php" class="btn">Sign out</a></li>
                <?php else: ?>
                <li><a href="Home.php">Home</a></li>
                <li><a href="signIn/signInForm.php">Sign In</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>
    <main>
        <a href="Home.php" class="back">← Back to Home</a>
        <h1><?php echo $title; ?></h1>
        <p class="subtitle">Discover places to add to your itinerary. Results from OpenStreetMap.</p>

        <form method="get" action="search-places.php" class="search-form">
            <input type="text" name="q" placeholder="e.g. Tokyo Tower, Paris museums" value="<?php echo htmlspecialchars($q ?: $near); ?>" maxlength="255" required>
            <button type="submit">Search</button>
        </form>

        <?php if ($error): ?>
        <div class="alert"><?php echo htmlspecialchars($error); ?></div>
        <?php elseif (empty($places) && ($q !== "" || $near !== "")): ?>
        <div class="empty">
            <p>No places found. Try a different search or address.</p>
        </div>
        <?php elseif (!empty($places)): ?>
        <div class="place-list">
            <?php foreach ($places as $p): ?>
            <?php
            $mapsUrl = "https://www.google.com/maps/search/?api=1&query=" . urlencode(($p["lat"] && $p["lon"]) ? $p["lat"] . "," . $p["lon"] : ($p["display_name"] ?? $p["name"]));
            ?>
            <div class="place-item">
                <div>
                    <div class="place-name"><?php echo htmlspecialchars($p["name"]); ?></div>
                    <?php if (!empty($p["display_name"]) && $p["display_name"] !== $p["name"]): ?>
                    <div class="place-addr"><?php echo htmlspecialchars($p["display_name"]); ?></div>
                    <?php endif; ?>
                </div>
                <a href="<?php echo htmlspecialchars($mapsUrl); ?>" target="_blank" rel="noopener">View on map</a>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </main>
</body>
</html>
