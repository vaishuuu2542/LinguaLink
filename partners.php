<?php
/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: partners.php
 * Purpose: Language-partner discovery and filtering interface.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
session_start();

require_once "config/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php?message=Please log in first.");
    exit();
}

$current_user_id = (int) $_SESSION["user_id"];

function e($value)
{
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

function getPictureFilename($picture)
{
    $picture = trim((string) ($picture ?? ""));
    return $picture === "" ? "" : basename(str_replace("\\", "/", $picture));
}

$search = trim($_GET["search"] ?? "");
$language = trim($_GET["language"] ?? "");
$message = trim($_GET["message"] ?? "");

$sql = "
    SELECT
        id,
        name,
        email,
        native_language,
        target_language,
        proficiency,
        bio,
        profile_picture
    FROM users
    WHERE id != ?
";

$params = [$current_user_id];
$types = "i";

if ($search !== "") {
    $sql .= "
        AND (
            name LIKE ?
            OR native_language LIKE ?
            OR target_language LIKE ?
        )
    ";

    $search_value = "%" . $search . "%";
    $params[] = $search_value;
    $params[] = $search_value;
    $params[] = $search_value;
    $types .= "sss";
}

if ($language !== "") {
    $sql .= " AND native_language = ?";
    $params[] = $language;
    $types .= "s";
}

$sql .= " ORDER BY name ASC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database query preparation failed.");
}

$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$language_options = [
    "Hindi",
    "Marathi",
    "English",
    "Chinese",
    "Spanish",
    "French",
    "Other"
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Partners | LinguaLink</title>
    <style>
        :root {
            --ink: #292044;
            --muted: #9188aa;
            --purple: #7565e8;
            --purple-dark: #34275f;
            --lavender: #f4f1ff;
            --pink: #ffd7e8;
            --line: #eae5f7;
            --white: #ffffff;
            --shadow: 0 12px 35px rgba(57, 39, 107, .07);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: "Segoe UI", Arial, sans-serif; background: #f8f6ff; color: var(--ink); min-height: 100vh; }
        a { color: inherit; text-decoration: none; }
        button, input, select { font: inherit; }

        .app { display: flex; min-height: 100vh; }
        .sidebar {
            width: 245px; flex-shrink: 0; padding: 25px 16px; background: linear-gradient(180deg, #302452, #493778 70%, #5a458c);
            color: white; display: flex; flex-direction: column; position: sticky; top: 0; height: 100vh;
        }
        .brand { display: flex; align-items: center; gap: 11px; padding: 0 10px 32px; }
        .brand-mark { width: 43px; height: 43px; border-radius: 14px; background: var(--pink); color: var(--purple-dark); display: grid; place-items: center; font-weight: 900; }
        .brand-name { font-size: 19px; font-weight: 850; letter-spacing: -.5px; }
        .brand-sub { color: #d7cdfb; font-size: 10px; margin-top: 3px; }
        .nav-label { padding: 0 12px 10px; color: #bfb1e6; text-transform: uppercase; font-size: 10px; letter-spacing: 1px; font-weight: 800; }
        .nav { display: grid; gap: 6px; }
        .nav a { padding: 12px 13px; border-radius: 12px; color: #e7e0ff; font-size: 12px; font-weight: 700; transition: .2s ease; }
        .nav a:hover, .nav a.active { background: rgba(255,255,255,.14); color: white; }
        .nav a.active { box-shadow: inset 3px 0 var(--pink); }
        .sidebar-bottom { margin-top: auto; padding: 15px 12px 0; border-top: 1px solid rgba(255,255,255,.14); color: #d7cdfb; font-size: 11px; line-height: 1.6; }
        .sidebar-bottom a { display: inline-block; margin-top: 8px; color: white; font-weight: 800; }

        .main { flex: 1; min-width: 0; padding: 30px 35px 45px; }
        .topbar { display: flex; align-items: flex-start; justify-content: space-between; gap: 20px; margin-bottom: 27px; }
        .eyebrow { color: var(--purple); font-size: 11px; font-weight: 850; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 8px; }
        h1 { font-size: clamp(25px, 3vw, 36px); line-height: 1.1; letter-spacing: -1px; color: var(--ink); }
        .subtitle { max-width: 570px; color: var(--muted); font-size: 13px; line-height: 1.7; margin-top: 10px; }
        .top-action { padding: 11px 15px; background: white; border: 1px solid var(--line); border-radius: 12px; color: var(--purple); font-size: 12px; font-weight: 800; white-space: nowrap; }
        .top-action:hover { background: var(--purple); color: white; }

        .notice { background: #e5f8ed; color: #23784b; border: 1px solid #ccebd9; padding: 13px 16px; border-radius: 13px; margin-bottom: 20px; font-size: 12px; font-weight: 700; }
        .filters { background: white; border: 1px solid var(--line); border-radius: 20px; padding: 18px; box-shadow: var(--shadow); display: grid; grid-template-columns: minmax(0, 1fr) 230px auto auto; gap: 10px; margin-bottom: 25px; }
        .field { min-width: 0; border: 1px solid #e4def4; background: #fcfbff; color: #4a3d6c; border-radius: 12px; padding: 12px 13px; outline: none; font-size: 12px; }
        .field:focus { border-color: var(--purple); box-shadow: 0 0 0 3px rgba(117,101,232,.1); background: white; }
        .search-button, .clear-button { border-radius: 12px; padding: 12px 17px; font-size: 12px; font-weight: 850; cursor: pointer; text-align: center; }
        .search-button { border: 0; background: linear-gradient(135deg, #6b5be0, #897bed); color: white; box-shadow: 0 6px 15px rgba(117,101,232,.2); }
        .clear-button { border: 1px solid var(--line); background: #f5f2ff; color: #75698e; }
        .search-button:hover, .clear-button:hover { transform: translateY(-1px); }

        .section-row { display: flex; justify-content: space-between; align-items: center; gap: 15px; margin-bottom: 15px; }
        .section-title { font-size: 16px; font-weight: 850; }
        .section-note { color: var(--muted); font-size: 11px; }
        .partner-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; }
        .partner-card { background: white; border: 1px solid var(--line); border-radius: 21px; padding: 20px; box-shadow: var(--shadow); display: flex; flex-direction: column; min-width: 0; transition: .22s ease; }
        .partner-card:hover { transform: translateY(-4px); box-shadow: 0 16px 35px rgba(57,39,107,.12); }
        .card-top { display: flex; align-items: center; gap: 12px; margin-bottom: 17px; }
        .avatar { width: 65px; height: 65px; flex-shrink: 0; border-radius: 21px; background: linear-gradient(135deg, #ffe0ed, #e0d9ff); color: #5c4b9b; display: grid; place-items: center; font-size: 25px; font-weight: 900; overflow: hidden; border: 4px solid #faf8ff; }
        .avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .person-name { font-size: 16px; font-weight: 850; color: var(--ink); overflow-wrap: anywhere; }
        .person-email { font-size: 10px; color: #aaa0c1; margin-top: 5px; overflow-wrap: anywhere; }
        .country-line { font-size: 10px; color: #a094b7; margin-top: 5px; }
        .language-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        .language-box { background: #faf8ff; border: 1px solid #eee9fa; border-radius: 13px; padding: 12px; min-width: 0; }
        .language-label { display: block; color: #a096b9; font-size: 9px; text-transform: uppercase; letter-spacing: .6px; font-weight: 850; margin-bottom: 6px; }
        .language-value { display: block; color: #4d3d70; font-size: 12px; font-weight: 850; overflow-wrap: anywhere; }
        .meta-row { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 12px; }
        .level { display: inline-flex; padding: 6px 9px; border-radius: 20px; background: #eeeaff; color: #6757d2; font-size: 10px; font-weight: 850; }
        .spark { color: #c2b7d9; font-size: 13px; }
        .bio { color: #827795; font-size: 12px; line-height: 1.65; margin: 15px 0 18px; min-height: 40px; overflow-wrap: anywhere; }
        .connect-button { margin-top: auto; text-align: center; background: linear-gradient(135deg, #6656d9, #8979ed); color: white; border-radius: 12px; padding: 12px; font-size: 12px; font-weight: 850; box-shadow: 0 6px 15px rgba(117,101,232,.16); transition: .2s ease; }
        .connect-button:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(117,101,232,.24); }
        .empty { background: white; border: 1px solid var(--line); border-radius: 20px; padding: 55px 25px; text-align: center; box-shadow: var(--shadow); }
        .empty-icon { font-size: 34px; margin-bottom: 12px; }
        .empty h2 { font-size: 19px; margin-bottom: 8px; }
        .empty p { color: var(--muted); font-size: 12px; line-height: 1.7; }
        .footer { text-align: center; color: #aaa0c1; font-size: 10px; margin-top: 28px; }

        .mobile-nav { display: none; }
        @media (max-width: 1120px) { .partner-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .filters { grid-template-columns: minmax(0, 1fr) 210px auto auto; } }
        @media (max-width: 850px) { .sidebar { display: none; } .main { padding: 24px 20px 35px; } .mobile-nav { display: flex; gap: 7px; overflow-x: auto; padding-bottom: 18px; } .mobile-nav a { flex: 0 0 auto; padding: 9px 12px; background: white; border: 1px solid var(--line); border-radius: 10px; font-size: 11px; font-weight: 800; color: #75698e; } .mobile-nav a.active { background: var(--purple); color: white; } }
        @media (max-width: 620px) { .topbar { flex-direction: column; } .top-action { width: 100%; text-align: center; } .filters { grid-template-columns: 1fr; } .field, .search-button, .clear-button { width: 100%; } .partner-grid { grid-template-columns: 1fr; } .language-row { grid-template-columns: 1fr 1fr; } }
    </style>
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-mark">文</div>
            <div><div class="brand-name">LinguaLink</div><div class="brand-sub">Learn. Connect. Grow.</div></div>
        </div>
        <div class="nav-label">Workspace</div>
        <nav class="nav">
            <a href="dashboard.php">⌂ &nbsp; Dashboard</a>
            <a href="partners.php" class="active">⌕ &nbsp; Find Partners</a>
            <a href="messages.php">▤ &nbsp; Messages</a>
            <a href="connections.php">♧ &nbsp; Connections</a>
            <a href="feed.php">✦ &nbsp; Community</a>
            <a href="my_profile.php">◎ &nbsp; My Profile</a>
        </nav>
        <div class="sidebar-bottom">Build meaningful language connections, one conversation at a time.<br><a href="logout.php">↪ Log out</a></div>
    </aside>

    <main class="main">
        <nav class="mobile-nav">
            <a href="dashboard.php">Dashboard</a>
            <a href="partners.php" class="active">Partners</a>
            <a href="messages.php">Messages</a>
            <a href="connections.php">Connections</a>
            <a href="feed.php">Community</a>
            <a href="my_profile.php">Profile</a>
        </nav>

        <header class="topbar">
            <div>
                <div class="eyebrow">Your language community ✨</div>
                <h1>Find your language people.</h1>
                <p class="subtitle">Discover learners from different backgrounds, find shared interests, and start a meaningful language exchange.</p>
            </div>
            <a class="top-action" href="dashboard.php">← Dashboard</a>
        </header>

        <?php if ($message !== ""): ?>
            <div class="notice"><?php echo e($message); ?></div>
        <?php endif; ?>

        <form method="GET" action="partners.php" class="filters">
            <input class="field" type="text" name="search" placeholder="Search by name or language..." value="<?php echo e($search); ?>">
            <select class="field" name="language">
                <option value="">All Native Languages</option>
                <?php foreach ($language_options as $option): ?>
                    <option value="<?php echo e($option); ?>" <?php echo $language === $option ? "selected" : ""; ?>><?php echo e($option); ?></option>
                <?php endforeach; ?>
            </select>
            <button class="search-button" type="submit">Search</button>
            <a class="clear-button" href="partners.php">Clear</a>
        </form>

        <div class="section-row">
            <div class="section-title">Suggested partners 🤝</div>
            <div class="section-note">Browse learners and start a conversation</div>
        </div>

        <?php if ($result->num_rows > 0): ?>
            <div class="partner-grid">
                <?php while ($partner = $result->fetch_assoc()): ?>
                    <?php
                        $partner_name = $partner["name"] ?? "Learner";
                        $partner_picture_filename = getPictureFilename($partner["profile_picture"] ?? "");
                        $initial = strtoupper(substr($partner_name, 0, 1));
                        $partner_bio = !empty($partner["bio"]) ? $partner["bio"] : "This learner has not added a bio yet.";
                    ?>
                    <article class="partner-card">
                        <div class="card-top">
                            <div class="avatar">
                                <?php if ($partner_picture_filename !== ""): ?>
                                    <img src="uploads/profile_pictures/<?php echo e($partner_picture_filename); ?>" alt="<?php echo e($partner_name); ?>'s profile picture">
                                <?php else: ?>
                                    <?php echo e($initial); ?>
                                <?php endif; ?>
                            </div>
                            <div>
                                <div class="person-name"><?php echo e($partner_name); ?></div>
                                <div class="person-email"><?php echo e($partner["email"] ?? ""); ?></div>
                                <div class="country-line">🌍 Open to language exchange</div>
                            </div>
                        </div>

                        <div class="language-row">
                            <div class="language-box"><span class="language-label">Native</span><span class="language-value"><?php echo e($partner["native_language"] ?? "Not added"); ?></span></div>
                            <div class="language-box"><span class="language-label">Learning</span><span class="language-value"><?php echo e($partner["target_language"] ?? "Not added"); ?></span></div>
                        </div>

                        <div class="meta-row"><span class="level"><?php echo e($partner["proficiency"] ?? "Beginner"); ?></span><span class="spark">✦ ✦</span></div>
                        <p class="bio"><?php echo e($partner_bio); ?></p>
                        <a class="connect-button" href="send_request.php?receiver_id=<?php echo (int) $partner["id"]; ?>">Connect →</a>
                    </article>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty">
                <div class="empty-icon">🌷</div>
                <h2>No language partners found</h2>
                <p>Try changing your search or language filter. You can also invite someone new to join LinguaLink.</p>
            </div>
        <?php endif; ?>

        <div class="footer">LinguaLink © 2026 · Learn languages. Make connections. 💜</div>
    </main>
</div>
</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
