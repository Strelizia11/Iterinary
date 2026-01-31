<?php
session_start();
$logged_in = !empty($_SESSION["signed_in"]) && !empty($_SESSION["user_email"]);
$user_address = "";
if ($logged_in) {
    require __DIR__ . "/connection.php";
    require_once __DIR__ . "/init-db.php";
    if ($conn) {
        try {
            $stmt = $conn->prepare("SELECT address FROM userinfo WHERE email = ? LIMIT 1");
            $stmt->execute([$_SESSION["user_email"]]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && !empty(trim($row["address"] ?? ""))) {
                $user_address = trim($row["address"]);
            }
        } catch (PDOException $e) {
            // ignore
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iterinary · Shared Travel & Food Itineraries</title>
    <meta name="description" content="Share your travel plans with a personal code or QR. Set map locations, get routes, and discover nearby restaurants and cafés.">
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
            --warm: #b85c38;
            --sage: #6b7b6e;
            --cream: #e8e4dc;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        body { font-family: "Outfit", sans-serif; background: var(--bg); color: var(--text); line-height: 1.6; overflow-x: hidden; }
        header {
            position: fixed; top: 0; left: 0; right: 0; z-index: 100;
            display: flex; align-items: center; justify-content: space-between;
            padding: 16px 32px;
            background: rgba(13, 13, 12, 0.9); backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border); transition: background 0.3s;
        }
        header.scrolled { background: rgba(13, 13, 12, 0.98); }
        .logo { font-family: "DM Serif Display", serif; font-size: 1.5rem; color: var(--text); text-decoration: none; letter-spacing: 0.02em; }
        .logo:hover { color: var(--accent); }
        nav ul { display: flex; list-style: none; gap: 12px; }
        nav a {
            display: inline-block; padding: 10px 20px; background: transparent; color: var(--accent);
            text-decoration: none; border: 1px solid var(--accent); border-radius: 8px;
            font-size: 14px; font-weight: 500; transition: background 0.2s, color 0.2s, transform 0.15s;
        }
        nav a:hover { background: var(--accent); color: var(--bg); transform: translateY(-1px); }
        nav a.cta { background: var(--accent); color: var(--bg); border-color: var(--accent); }
        nav a.cta:hover { background: var(--accent-hover); border-color: var(--accent-hover); color: var(--bg); }
        .hero {
            min-height: 100vh; display: flex; align-items: center; justify-content: center;
            padding: 120px 24px 80px; text-align: center; position: relative;
            background: radial-gradient(ellipse 80% 50% at 50% 20%, rgba(201, 169, 98, 0.08) 0%, transparent 50%),
                radial-gradient(ellipse 60% 40% at 80% 80%, rgba(107, 123, 110, 0.06) 0%, transparent 45%), var(--bg);
        }
        .hero-content { max-width: 720px; }
        .hero-badge { display: inline-block; padding: 8px 16px; background: var(--surface-alt); border: 1px solid var(--border); border-radius: 100px; font-size: 13px; color: var(--text-muted); margin-bottom: 24px; letter-spacing: 0.04em; text-transform: uppercase; }
        .hero h1 { font-family: "DM Serif Display", serif; font-size: clamp(2.5rem, 6vw, 4rem); font-weight: 400; line-height: 1.15; margin-bottom: 20px; color: var(--cream); letter-spacing: -0.02em; }
        .hero h1 span { color: var(--accent); font-style: italic; }
        .hero p { font-size: 1.15rem; color: var(--text-muted); max-width: 520px; margin: 0 auto 32px; font-weight: 300; }
        .hero-actions { display: flex; flex-wrap: wrap; gap: 16px; justify-content: center; }
        .hero-actions a { display: inline-flex; align-items: center; gap: 10px; padding: 14px 28px; border-radius: 10px; font-size: 15px; font-weight: 500; text-decoration: none; transition: transform 0.2s, box-shadow 0.2s; }
        .hero-actions a.primary { background: var(--accent); color: var(--bg); border: none; }
        .hero-actions a.primary:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(201, 169, 98, 0.25); }
        .hero-actions a.secondary { background: var(--surface-alt); color: var(--text); border: 1px solid var(--border); }
        .hero-actions a.secondary:hover { border-color: var(--accent); color: var(--accent); transform: translateY(-2px); }
        section { padding: 100px 24px; max-width: 1200px; margin: 0 auto; }
        .section-label { font-size: 12px; text-transform: uppercase; letter-spacing: 0.12em; color: var(--accent); margin-bottom: 12px; font-weight: 500; }
        .section-title { font-family: "DM Serif Display", serif; font-size: clamp(2rem, 4vw, 2.75rem); font-weight: 400; margin-bottom: 16px; color: var(--cream); }
        .section-desc { font-size: 1.05rem; color: var(--text-muted); max-width: 560px; margin-bottom: 48px; }
        .features { padding-top: 60px; padding-bottom: 100px; }
        .features-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 24px; }
        .feature-card { background: var(--surface); border: 1px solid var(--border); border-radius: 16px; padding: 32px; transition: border-color 0.25s, transform 0.25s, box-shadow 0.25s; }
        .feature-card:hover { border-color: rgba(201, 169, 98, 0.4); transform: translateY(-4px); box-shadow: 0 12px 40px rgba(0, 0, 0, 0.3); }
        .feature-icon { width: 56px; height: 56px; border-radius: 14px; display: flex; align-items: center; justify-content: center; margin-bottom: 20px; background: var(--surface-alt); border: 1px solid var(--border); }
        .feature-icon svg { width: 28px; height: 28px; stroke: currentColor; fill: none; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
        .feature-card:nth-child(1) .feature-icon { color: var(--accent); } .feature-card:nth-child(2) .feature-icon { color: var(--sage); } .feature-card:nth-child(3) .feature-icon { color: var(--warm); } .feature-card:nth-child(4) .feature-icon { color: var(--accent); }
        .feature-card h3 { font-family: "DM Serif Display", serif; font-size: 1.35rem; font-weight: 400; margin-bottom: 10px; color: var(--text); }
        .feature-card p { font-size: 0.95rem; color: var(--text-muted); line-height: 1.6; }
        .intro { background: var(--surface-alt); border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); }
        .intro .section-desc { margin-bottom: 56px; }
        .intro-steps { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 32px; }
        .intro-step { text-align: center; }
        .intro-step-num { width: 48px; height: 48px; border-radius: 50%; background: var(--accent); color: var(--bg); font-weight: 600; font-size: 1.1rem; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; }
        .intro-step h3 { font-size: 1.1rem; font-weight: 600; margin-bottom: 8px; color: var(--text); }
        .intro-step p { font-size: 0.9rem; color: var(--text-muted); }
        .cta-block { text-align: center; padding: 100px 24px 120px; }
        .cta-block .section-title { margin-bottom: 16px; }
        .cta-block .section-desc { margin-left: auto; margin-right: auto; margin-bottom: 32px; }
        .cta-block a { display: inline-flex; align-items: center; gap: 10px; padding: 16px 32px; background: var(--accent); color: var(--bg); text-decoration: none; border-radius: 10px; font-size: 16px; font-weight: 500; transition: transform 0.2s, box-shadow 0.2s; }
        .cta-block a:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(201, 169, 98, 0.3); }
        footer { padding: 32px 24px; border-top: 1px solid var(--border); text-align: center; }
        footer p { font-size: 13px; color: var(--text-muted); }
        footer a { color: var(--accent); text-decoration: none; }
        footer a:hover { text-decoration: underline; }
        .places-section { background: var(--surface-alt); border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); }
        .search-form { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; margin-top: 16px; }
        .search-form input[type="text"] { flex: 1; min-width: 200px; font-family: inherit; font-size: 15px; padding: 12px 14px; background: var(--bg); border: 1px solid var(--border); border-radius: 8px; color: var(--text); }
        .search-form input:focus { outline: none; border-color: var(--accent); }
        .search-form button { font-family: inherit; font-size: 15px; font-weight: 500; padding: 12px 24px; background: var(--accent); color: var(--bg); border: none; border-radius: 8px; cursor: pointer; }
        .search-form button:hover { background: var(--accent-hover); }
        .near-you { margin-bottom: 24px; }
        .near-you a { color: var(--accent); text-decoration: none; font-weight: 500; }
        .near-you a:hover { text-decoration: underline; }
        @media (max-width: 640px) { header { padding: 12px 16px; } .hero { padding: 100px 20px 60px; } nav a { padding: 8px 14px; font-size: 13px; } section { padding: 60px 20px; } }
    </style>
</head>
<body>
    <header id="header">
        <a href="Home.php" class="logo">Iterinary</a>
        <nav>
            <ul>
                <?php if ($logged_in): ?>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="my-itineraries.php">My itineraries</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li><a href="signOut.php" class="cta">Sign out</a></li>
                <?php else: ?>
                <li><a href="signIn/signInForm.php">Sign In</a></li>
                <li><a href="signUp/signForm.php" class="cta">Sign Up</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <main>
        <section class="hero">
            <div class="hero-content">
                <p class="hero-badge">Travel & food, shared</p>
                <h1>Share Your Trip,<br>One <span>itinerary</span></h1>
                <p>Plan Routes, Pin Map Locations, and Get Recommendations for Nearby Restaurants and Cafés.</p>
                <div class="hero-actions">
                    <?php if ($logged_in): ?>
                    <a href="create-itinerary.php" class="primary">Create itinerary</a>
                    <a href="my-itineraries.php" class="secondary">My itineraries</a>
                    <?php else: ?>
                    <a href="signUp/signForm.php" class="primary">Get started</a>
                    <a href="#features" class="secondary">See how it works</a>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="places-section section" id="places">
            <p class="section-label">Discover places</p>
            <h2 class="section-title">Search places to visit</h2>
            <p class="section-desc">Find famous spots, attractions, and places to add to your itinerary.</p>
            <form method="get" action="search-places.php" class="search-form">
                <input type="text" name="q" placeholder="e.g. Tokyo Tower, Paris museums" maxlength="255" required>
                <button type="submit">Search</button>
            </form>
            <?php if ($logged_in && $user_address): ?>
            <div class="near-you" style="margin-top: 28px;">
                <p class="section-desc" style="margin-bottom: 8px;">Famous places near your address:</p>
                <p><a href="search-places.php?near=<?php echo urlencode($user_address); ?>">See places near <?php echo htmlspecialchars($user_address); ?></a></p>
            </div>
            <?php endif; ?>
        </section>

        <section class="features" id="features">
            <p class="section-label">What you can do</p>
            <h2 class="section-title">Shared itineraries, maps, routes & food</h2>
            <p class="section-desc">One place to build your trip, share it with a code or QR, and discover spots along the way.</p>
            <div class="features-grid">
                <article class="feature-card">
                    <div class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></div>
                    <h3>Share with code or QR</h3>
                    <p>Generate a personal code or QR for your itinerary. Anyone with the code or a scan can view and follow your plan in real time.</p>
                </article>
                <article class="feature-card">
                    <div class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"/><circle cx="12" cy="9" r="2.5"/></svg></div>
                    <h3>Set map locations</h3>
                    <p>Pin places on the map—hotels, landmarks, meetups. See everyone's pins in one view and keep the trip organized.</p>
                </article>
                <article class="feature-card">
                    <div class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M5 19l5-5-5-5 2-2 7 7-7 7-2-2z"/><path d="M14 5l2 2-7 7-2-2 7-7z"/></svg></div>
                    <h3>Get routes</h3>
                    <p>Plan routes between your pins. Get directions and travel times so you know how to get from A to B without the guesswork.</p>
                </article>
                <article class="feature-card">
                    <div class="feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M18 8h1a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2h-1"/><path d="M2 8h14v9a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8z"/><path d="M6 2v2"/><path d="M10 2v2"/><path d="M14 2v2"/></svg></div>
                    <h3>Nearby restos & cafés</h3>
                    <p>Get recommendations for restaurants and cafés near your locations. Find food and coffee spots that match your route and mood.</p>
                </article>
            </div>
        </section>

        <section class="intro">
            <p class="section-label">How it works</p>
            <h2 class="section-title">From plan to shared trip</h2>
            <p class="section-desc">Create an itinerary, add places and routes, then share with a code or QR. Your group stays on the same page.</p>
            <div class="intro-steps">
                <div class="intro-step"><div class="intro-step-num">1</div><h3>Create your itinerary</h3><p>Add stops, set map locations, and plan routes.</p></div>
                <div class="intro-step"><div class="intro-step-num">2</div><h3>Get recommendations</h3><p>Discover nearby restaurants and cafés for each stop.</p></div>
                <div class="intro-step"><div class="intro-step-num">3</div><h3>Share with code or QR</h3><p>Generate a personal code or QR so others can join your plan.</p></div>
                <div class="intro-step"><div class="intro-step-num">4</div><h3>Travel together</h3><p>Everyone sees the same map, routes, and food picks.</p></div>
            </div>
        </section>

        <section class="cta-block">
            <p class="section-label">Start exploring</p>
            <h2 class="section-title">Build your first shared itinerary</h2>
            <p class="section-desc">Sign up to create itineraries, set locations, get routes, and find nearby restos and cafés—then share with a code or QR.</p>
            <?php if ($logged_in): ?>
            <a href="create-itinerary.php">Create itinerary</a>
            <?php else: ?>
            <a href="signUp/signForm.php">Create free account</a>
            <?php endif; ?>
        </section>
    </main>

    <footer>
        <p>Iterinary — shared travel & food itineraries.
            <?php if ($logged_in): ?>
            <a href="dashboard.php">Dashboard</a> · <a href="signOut.php">Sign out</a>
            <?php else: ?>
            <a href="signIn/signInForm.php">Sign in</a> · <a href="signUp/signForm.php">Sign up</a>
            <?php endif; ?>
        </p>
    </footer>

    <script>
        (function () {
            var header = document.getElementById("header");
            if (header && window.scrollY > 60) header.classList.add("scrolled");
            window.addEventListener("scroll", function () {
                if (header) header.classList.toggle("scrolled", window.scrollY > 60);
            });
        })();
    </script>
</body>
</html>
