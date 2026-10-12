<?php
/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: connections.php
 * Purpose: Accepted language connections listing and actions.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
session_start();

require_once __DIR__ . "/config/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php?message=Please%20log%20in%20first.");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

$sql = "
    SELECT
        cr.id AS connection_id,
        cr.sender_id,
        cr.receiver_id,
        cr.created_at,
        u.id,
        u.name,
        u.age,
        u.mbti,
        u.country,
        u.country_flag,
        u.native_language,
        u.target_language,
        u.proficiency,
        u.bio,
        u.hobbies,
        u.profile_picture
    FROM connection_requests cr
    INNER JOIN users u
        ON u.id = CASE
            WHEN cr.sender_id = ? THEN cr.receiver_id
            ELSE cr.sender_id
        END
    WHERE
        (cr.sender_id = ? OR cr.receiver_id = ?)
        AND cr.status = 'accepted'
    ORDER BY cr.created_at DESC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database query preparation failed.");
}

$stmt->bind_param("iii", $user_id, $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

// Keep only one card per connected user.
// This prevents repeated cards if duplicate accepted records exist.
$unique_connections = [];

while ($row = $result->fetch_assoc()) {
    $connected_user_id = (int) ($row["id"] ?? 0);

    if ($connected_user_id <= 0) {
        continue;
    }

    if (!isset($unique_connections[$connected_user_id])) {
        $unique_connections[$connected_user_id] = $row;
    }
}

$stmt->close();

$connections = array_values($unique_connections);
$connection_count = count($connections);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Connections | LinguaLink</title>
    <style>
        *{box-sizing:border-box}
        :root{--purple:#7651c8;--purple-dark:#4e328e;--purple-soft:#eee7ff;--ink:#30244d;--muted:#817594;--line:#e9e1f7}
        body{margin:0;min-height:100vh;font-family:"Segoe UI",Arial,sans-serif;background:#f7f5fb;color:var(--ink)}
        a{text-decoration:none;color:inherit}
        .app{display:flex;min-height:100vh}
        .sidebar{width:245px;position:fixed;inset:0 auto 0 0;background:linear-gradient(180deg,#4f328e 0%,#35205f 100%);color:#fff;padding:25px 16px;display:flex;flex-direction:column;z-index:20}
        .brand{display:flex;align-items:center;gap:10px;padding:4px 12px 30px;font-weight:800;font-size:20px;letter-spacing:.2px}
        .brand-mark{width:38px;height:38px;border-radius:13px;background:rgba(255,255,255,.15);display:grid;place-items:center;font-size:21px}
        .brand small{display:block;font-size:10px;font-weight:600;opacity:.65;margin-top:2px;letter-spacing:.6px}
        .nav{display:grid;gap:7px}
        .nav a{display:flex;align-items:center;gap:12px;padding:12px 13px;border-radius:13px;color:rgba(255,255,255,.76);font-size:13px;font-weight:700;transition:.2s}
        .nav a:hover,.nav a.active{background:rgba(255,255,255,.13);color:#fff}
        .nav-icon{width:24px;text-align:center;font-size:16px}
        .sidebar-bottom{margin-top:auto;padding:12px 8px 4px;color:rgba(255,255,255,.55);font-size:11px;line-height:1.6}
        .main{margin-left:245px;width:calc(100% - 245px);min-width:0}
        .topbar{height:76px;background:rgba(255,255,255,.9);border-bottom:1px solid #eee9f5;display:flex;align-items:center;justify-content:space-between;padding:0 34px;position:sticky;top:0;z-index:10;backdrop-filter:blur(12px)}
        .top-title{font-size:15px;font-weight:800;color:#3d2b60}.top-sub{font-size:12px;color:#978ca6;margin-top:2px}
        .top-action{display:inline-flex;align-items:center;gap:7px;padding:9px 13px;border-radius:12px;background:var(--purple-soft);color:var(--purple);font-size:12px;font-weight:800}
        .content{max-width:1200px;margin:auto;padding:30px 34px 45px}
        .hero{position:relative;overflow:hidden;border-radius:25px;padding:30px 32px;background:linear-gradient(135deg,#6541ae,#8b67d0 58%,#c78bc4);color:#fff;box-shadow:0 16px 40px rgba(83,52,142,.18);margin-bottom:28px}
        .hero:before,.hero:after{content:"";position:absolute;border:1px solid rgba(255,255,255,.15);border-radius:50%}.hero:before{width:220px;height:220px;right:-80px;top:-120px}.hero:after{width:125px;height:125px;right:95px;bottom:-90px}
        .hero-inner{position:relative;z-index:1;max-width:700px}.eyebrow{display:inline-flex;padding:6px 10px;border-radius:20px;background:rgba(255,255,255,.16);font-size:11px;font-weight:800;margin-bottom:12px}.hero h1{margin:0 0 8px;font-size:31px;line-height:1.15}.hero p{margin:0;color:rgba(255,255,255,.86);font-size:13px;line-height:1.65;max-width:650px}
        .hero-stats{display:flex;flex-wrap:wrap;gap:9px;margin-top:20px}.hero-stat{padding:9px 12px;border-radius:12px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.14);font-size:11px;font-weight:800}
        .section-head{display:flex;justify-content:space-between;align-items:end;gap:15px;margin-bottom:16px}.section-head h2{margin:0;font-size:20px}.section-head p{margin:4px 0 0;color:var(--muted);font-size:12px}.count{background:var(--purple-soft);color:var(--purple);padding:7px 11px;border-radius:20px;font-size:11px;font-weight:800}
        .grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
        .card{background:#fff;border:1px solid var(--line);border-radius:21px;padding:20px;box-shadow:0 8px 24px rgba(66,43,106,.055);transition:.2s}.card:hover{transform:translateY(-3px);box-shadow:0 14px 30px rgba(66,43,106,.10)}
        .profile-head{display:flex;align-items:center;gap:13px}.avatar{width:64px;height:64px;flex:0 0 64px;border-radius:19px;background:linear-gradient(135deg,#d9c8ff,#f3d7eb);color:var(--purple);display:grid;place-items:center;font-size:23px;font-weight:800;overflow:hidden}.avatar img{width:100%;height:100%;object-fit:cover}.name{margin:0 0 4px;font-size:18px;color:#3b2a5b}.location{font-size:12px;color:#93889f;overflow-wrap:anywhere}.connected{display:inline-flex;margin-top:7px;padding:4px 8px;border-radius:12px;background:#ebf8ef;color:#378252;font-size:10px;font-weight:800}
        .details{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:17px 0 12px}.detail{padding:10px;background:#faf8ff;border:1px solid #f0eafa;border-radius:12px;min-width:0}.label{display:block;font-size:9px;color:#a196af;text-transform:uppercase;letter-spacing:.45px;font-weight:800;margin-bottom:4px}.value{font-size:11px;color:#513b76;font-weight:800;overflow-wrap:anywhere}
        .languages{display:grid;grid-template-columns:1fr 1fr;gap:8px}.language{padding:10px 11px;border:1px solid #f1e8f3;background:#fff9fc;border-radius:12px}.language span{display:block;font-size:9px;color:#a2879e;font-weight:800;margin-bottom:4px}.language strong{font-size:11px;color:#6846a2;overflow-wrap:anywhere}
        .bio{margin-top:14px;padding-top:13px;border-top:1px solid #f0ebf5}.bio-title{font-size:11px;font-weight:800;color:#5a4775;margin-bottom:5px}.bio-text{font-size:12px;line-height:1.6;color:#81768d;overflow-wrap:anywhere}.hobbies{display:flex;flex-wrap:wrap;gap:6px;margin-top:9px}.hobby{padding:5px 8px;border-radius:14px;background:#f0eaff;color:var(--purple);font-size:9px;font-weight:800}
        .actions{display:grid;grid-template-columns:1.25fr 1fr 1fr;gap:7px;margin-top:17px}.btn{display:flex;align-items:center;justify-content:center;gap:5px;padding:10px 7px;border-radius:11px;font-size:10px;font-weight:800;transition:.2s}.btn:hover{transform:translateY(-1px)}.chat{background:var(--purple);color:#fff;box-shadow:0 6px 13px rgba(118,81,200,.18)}.chat:hover{background:#5e3ea5}.rate{background:#fff3db;color:#a96d19;border:1px solid #f3dfb8}.reviews{background:#eaf5ff;color:#3d79aa;border:1px solid #d2e8f7}
        .empty{background:#fff;border:1px dashed #d8c9f0;border-radius:21px;padding:55px 24px;text-align:center;box-shadow:0 8px 24px rgba(66,43,106,.04)}.empty-icon{width:68px;height:68px;margin:0 auto 15px;border-radius:22px;background:var(--purple-soft);display:grid;place-items:center;font-size:29px}.empty h3{margin:0 0 8px;font-size:20px}.empty p{max-width:440px;margin:0 auto 20px;color:#90849f;font-size:12px;line-height:1.7}.find{display:inline-flex;align-items:center;justify-content:center;padding:11px 16px;border-radius:11px;background:var(--purple);color:#fff;font-size:11px;font-weight:800}
        .mobile-nav{display:none}
        @media(max-width:1000px){.sidebar{width:215px}.main{margin-left:215px;width:calc(100% - 215px)}.grid{grid-template-columns:1fr}.content{padding:25px}.topbar{padding:0 25px}}
        @media(max-width:700px){.sidebar{display:none}.main{margin-left:0;width:100%}.topbar{height:68px;padding:0 17px}.top-sub{display:none}.content{padding:18px 15px 90px}.hero{padding:24px 20px;border-radius:20px}.hero h1{font-size:26px}.details{grid-template-columns:1fr 1fr}.actions{grid-template-columns:1fr 1fr}.chat{grid-column:1/-1}.mobile-nav{display:flex;position:fixed;left:10px;right:10px;bottom:10px;height:62px;background:rgba(53,32,95,.96);border-radius:18px;z-index:30;align-items:center;justify-content:space-around;box-shadow:0 12px 35px rgba(39,24,69,.3);backdrop-filter:blur(12px)}.mobile-nav a{display:flex;flex-direction:column;align-items:center;gap:3px;color:rgba(255,255,255,.7);font-size:9px;font-weight:700}.mobile-nav a.active{color:#fff}.mobile-nav span:first-child{font-size:18px}.section-head{align-items:center}}
        @media(max-width:430px){.hero-stats{display:grid;grid-template-columns:1fr}.languages{grid-template-columns:1fr}.details{grid-template-columns:1fr 1fr}.card{padding:16px}.profile-head{gap:10px}.avatar{width:58px;height:58px;flex-basis:58px}}
    </style>
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <div class="brand"><div class="brand-mark">文</div><div>LinguaLink<small>LANGUAGE • PEOPLE • CULTURE</small></div></div>
        <nav class="nav">
            <a href="dashboard.php"><span class="nav-icon">⌂</span>Dashboard</a>
            <a href="partners.php"><span class="nav-icon">🌍</span>Find Partners</a>
            <a href="messages.php"><span class="nav-icon">💬</span>Messages</a>
            <a href="connections.php" class="active"><span class="nav-icon">🤝</span>Connections</a>
            <a href="feed.php"><span class="nav-icon">✨</span>Community</a>
            <a href="my_profile.php"><span class="nav-icon">👤</span>My Profile</a>
            <a href="logout.php"><span class="nav-icon">↪</span>Log out</a>
        </nav>
        <div class="sidebar-bottom">Your language journey grows one conversation at a time.</div>
    </aside>

    <main class="main">
        <header class="topbar">
            <div><div class="top-title">My Connections 🤝</div><div class="top-sub">Your people, your conversations, your language journey.</div></div>
            <a class="top-action" href="partners.php">＋ Find people</a>
        </header>

        <div class="content">
            <section class="hero">
                <div class="hero-inner">
                    <div class="eyebrow">✨ YOUR LANGUAGE COMMUNITY</div>
                    <h1>People you've connected with</h1>
                    <p>Keep your language exchange circle close. Chat, practice together, discover each other's cultures, and build meaningful friendships.</p>
                    <div class="hero-stats">
                        <div class="hero-stat">👥 <?php echo $connection_count; ?> Connections</div>
                        <div class="hero-stat">🌍 Global friendships</div>
                        <div class="hero-stat">💬 Language exchange</div>
                    </div>
                </div>
            </section>

            <div class="section-head">
                <div><h2>Your People</h2><p>Everyone you've successfully connected with.</p></div>
                <div class="count"><?php echo $connection_count; ?> total</div>
            </div>

            <?php if ($connection_count > 0): ?>
                <section class="grid">
                    <?php foreach ($connections as $connection): ?>
                        <?php
                            $picture_filename = basename(str_replace("\\", "/", (string) ($connection["profile_picture"] ?? "")));
                            $profile_name = (string) ($connection["name"] ?? "User");
                            $first_letter = strtoupper(substr($profile_name, 0, 1));
                            $country_flag = trim((string) ($connection["country_flag"] ?? ""));
                            $country = trim((string) ($connection["country"] ?? ""));
                            $location_text = trim($country_flag . " " . $country);
                            if ($location_text === "") $location_text = "🌍 Global learner";
                            $hobbies = [];
                            if (!empty($connection["hobbies"])) {
                                $hobbies = array_filter(array_map("trim", explode(",", $connection["hobbies"])));
                            }
                        ?>
                        <article class="card">
                            <div class="profile-head">
                                <?php if (!empty($picture_filename)): ?>
                                    <div class="avatar"><img src="uploads/profile_pictures/<?php echo e($picture_filename); ?>" alt="<?php echo e($profile_name); ?>'s profile picture"></div>
                                <?php else: ?>
                                    <div class="avatar"><?php echo e($first_letter); ?></div>
                                <?php endif; ?>
                                <div>
                                    <h3 class="name"><?php echo e($profile_name); ?></h3>
                                    <div class="location"><?php echo e($location_text); ?></div>
                                    <span class="connected">✓ Connected</span>
                                </div>
                            </div>

                            <div class="details">
                                <div class="detail"><span class="label">Age</span><span class="value"><?php echo !empty($connection["age"]) ? e($connection["age"]) . " years" : "Not added"; ?></span></div>
                                <div class="detail"><span class="label">MBTI</span><span class="value"><?php echo !empty($connection["mbti"]) ? e($connection["mbti"]) : "Not added"; ?></span></div>
                                <div class="detail"><span class="label">Level</span><span class="value"><?php echo !empty($connection["proficiency"]) ? e($connection["proficiency"]) : "Not added"; ?></span></div>
                            </div>

                            <div class="languages">
                                <div class="language"><span>🗣 Native language</span><strong><?php echo !empty($connection["native_language"]) ? e($connection["native_language"]) : "Not added"; ?></strong></div>
                                <div class="language"><span>🎯 Learning</span><strong><?php echo !empty($connection["target_language"]) ? e($connection["target_language"]) : "Not added"; ?></strong></div>
                            </div>

                            <?php if (!empty($connection["bio"])): ?>
                                <div class="bio">
                                    <div class="bio-title">About <?php echo e($profile_name); ?></div>
                                    <div class="bio-text"><?php echo nl2br(e($connection["bio"])); ?></div>
                                </div>
                            <?php endif; ?>

                            <?php if (count($hobbies) > 0): ?>
                                <div class="hobbies">
                                    <?php foreach ($hobbies as $hobby): ?><span class="hobby"><?php echo e($hobby); ?></span><?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <div class="actions">
                                <a href="chat.php?partner_id=<?php echo (int) $connection["id"]; ?>" class="btn chat">💬 Chat</a>
                                <a href="rate_partner.php?user_id=<?php echo (int) $connection["id"]; ?>" class="btn rate">⭐ Rate</a>
                                <a href="ratings.php?user_id=<?php echo (int) $connection["id"]; ?>" class="btn reviews">💬 Reviews</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </section>
            <?php else: ?>
                <section class="empty">
                    <div class="empty-icon">🤝</div>
                    <h3>No connections yet</h3>
                    <p>Your language exchange journey is just beginning. Find people who share your interests and send them a connection request.</p>
                    <a href="partners.php" class="find">🌍 Find Language Partners</a>
                </section>
            <?php endif; ?>
        </div>
    </main>
</div>

<nav class="mobile-nav">
    <a href="dashboard.php"><span>⌂</span>Home</a>
    <a href="partners.php"><span>🌍</span>Partners</a>
    <a href="messages.php"><span>💬</span>Chat</a>
    <a href="connections.php" class="active"><span>🤝</span>People</a>
    <a href="my_profile.php"><span>👤</span>Profile</a>
</nav>
</body>
</html>
