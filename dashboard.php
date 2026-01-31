<?php
session_start();
if (empty($_SESSION["signed_in"]) || empty($_SESSION["user_email"])) {
    header("Location: signIn/signInForm.php");
    exit;
}

require __DIR__ . "/connection.php";
require_once __DIR__ . "/init-db.php";
$user = null;
if ($conn) {
    try {
        $stmt = $conn->prepare("SELECT fname, lname, email FROM userinfo WHERE email = ? LIMIT 1");
        $stmt->execute([$_SESSION["user_email"]]);
        $user = $stmt->fetch();
    } catch (PDOException $e) {
        // fallback: use session email only
    }
}
$firstName = $user ? trim($user["fname"]) : "";
$displayName = $firstName ?: "there";
$email = $_SESSION["user_email"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard · Iterinary</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #0d0d0c;
            --surface: #161614;
            --surface-alt: #1c1b18;
            --border: #2a2926;
            --text: #f2f0eb;
            --text-muted: #9a968c;
            --accent: #c9a962;
            --accent-hover: #d4b872;
            --cream: #e8e4dc;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: "Outfit", sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
            min-height: 100vh;
        }
        header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 32px;
            background: var(--surface);
            border-bottom: 1px solid var(--border);
        }
        .logo {
            font-family: "DM Serif Display", serif;
            font-size: 1.5rem;
            color: var(--text);
            text-decoration: none;
        }
        .logo:hover { color: var(--accent); }
        nav ul { display: flex; list-style: none; gap: 12px; align-items: center; }
        nav a, nav span {
            display: inline-block;
            padding: 8px 16px;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 14px;
        }
        nav a:hover { color: var(--accent); }
        nav .btn {
            padding: 10px 18px;
            background: transparent;
            color: var(--accent);
            border: 1px solid var(--accent);
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            font-family: inherit;
            font-size: 14px;
            text-decoration: none;
        }
        nav .btn:hover { background: var(--accent); color: var(--bg); }
        nav .btn.outline { border-color: var(--border); color: var(--text); }
        nav .btn.outline:hover { border-color: var(--accent); color: var(--accent); }
        main { max-width: 900px; margin: 0 auto; padding: 48px 24px 80px; }
        .welcome {
            margin-bottom: 40px;
        }
        .welcome h1 {
            font-family: "DM Serif Display", serif;
            font-size: clamp(1.75rem, 4vw, 2.25rem);
            font-weight: 400;
            color: var(--cream);
            margin-bottom: 8px;
        }
        .welcome p {
            color: var(--text-muted);
            font-size: 1rem;
        }
        .section-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            color: var(--accent);
            margin-bottom: 16px;
            font-weight: 500;
        }
        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-top: 24px;
        }
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 24px;
            transition: border-color 0.2s, transform 0.2s;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        .card:hover {
            border-color: rgba(201, 169, 98, 0.5);
            transform: translateY(-2px);
        }
        .card h3 {
            font-family: "DM Serif Display", serif;
            font-size: 1.2rem;
            font-weight: 400;
            margin-bottom: 8px;
            color: var(--text);
        }
        .card p {
            font-size: 0.9rem;
            color: var(--text-muted);
        }
        .card .coming { font-size: 0.8rem; color: var(--text-muted); opacity: 0.8; margin-top: 8px; }
        .account-box {
            background: var(--surface-alt);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 24px;
            margin-top: 40px;
            max-width: 480px;
        }
        .account-box h3 {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 12px;
            color: var(--text);
        }
        .account-box p {
            font-size: 0.9rem;
            color: var(--text-muted);
            margin-bottom: 8px;
        }
        .account-box p strong { color: var(--text); }
        .account-box a {
            display: inline-block;
            margin-top: 12px;
            color: var(--accent);
            text-decoration: none;
            font-size: 14px;
        }
        .account-box a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <header>
        <a href="Home.php" class="logo">Iterinary</a>
        <nav>
            <ul>
                <li><a href="Home.php">Home</a></li>
                <li><a href="my-itineraries.php">My itineraries</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li><span aria-hidden="true">·</span></li>
                <li><span><?php echo htmlspecialchars($email); ?></span></li>
                <li><a href="signOut.php" class="btn outline">Sign out</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <div class="welcome">
            <h1>Welcome back, <?php echo htmlspecialchars($displayName); ?></h1>
            <p>Here’s your dashboard. Create itineraries, share with a code or QR, and discover nearby restos & cafés.</p>
        </div>

        <p class="section-label">Quick actions</p>
        <div class="cards">
            <a href="my-itineraries.php" class="card">
                <h3>My itineraries</h3>
                <p>View and manage your travel itineraries.</p>
            </a>
            <a href="create-itinerary.php" class="card">
                <h3>Create itinerary</h3>
                <p>Add places, map locations, and routes.</p>
            </a>
            <a href="my-itineraries.php" class="card">
                <h3>Share with code or QR</h3>
                <p>Each itinerary gets a share code and link. View from My itineraries.</p>
            </a>
            <a href="my-itineraries.php" class="card">
                <h3>Nearby restos & cafés</h3>
                <p>Recommendations appear on each itinerary view (per stop).</p>
            </a>
        </div>

        <p class="section-label" style="margin-top: 48px;">Account</p>
        <div class="account-box">
            <h3>Your info</h3>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($email); ?></p>
            <?php if ($user && (trim($user["fname"]) || trim($user["lname"]))): ?>
            <p><strong>Name:</strong> <?php echo htmlspecialchars(trim($user["fname"] . " " . $user["lname"])); ?></p>
            <?php endif; ?>
            <p>Change password or update profile from the sign-in flow (forgot password).</p>
            <a href="signIn/signInForm.php">Sign in page</a>
        </div>
    </main>
</body>
</html>
