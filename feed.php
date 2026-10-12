<?php
/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: feed.php
 * Purpose: Community feed listing and interaction workflow.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
session_start();
require_once "config/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$current_user_id = (int) $_SESSION["user_id"];

function e($value)
{
    return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES, "UTF-8");
}

$user_stmt = $conn->prepare("SELECT name FROM users WHERE id = ? LIMIT 1");
if (!$user_stmt) {
    die("User query preparation failed.");
}
$user_stmt->bind_param("i", $current_user_id);
$user_stmt->execute();
$current_user = $user_stmt->get_result()->fetch_assoc();
$user_stmt->close();

$current_user_name = $current_user["name"] ?? "User";
$message = trim((string) ($_GET["message"] ?? ""));

$post_sql = "
    SELECT
        feed_posts.id,
        feed_posts.user_id,
        feed_posts.content,
        feed_posts.image,
        feed_posts.created_at,
        users.name,
        users.profile_picture
    FROM feed_posts
    INNER JOIN users ON feed_posts.user_id = users.id
    ORDER BY feed_posts.created_at DESC
";

$post_stmt = $conn->prepare($post_sql);
if (!$post_stmt) {
    die("Post query preparation failed.");
}
$post_stmt->execute();
$post_result = $post_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Community | LinguaLink</title>
    <style>
        :root {
            --plum: #2b2042;
            --plum-soft: #493667;
            --purple: #7657c9;
            --purple-dark: #5c42a5;
            --lavender: #f3efff;
            --lavender-deep: #e6dcff;
            --page: #f8f6fc;
            --card: #ffffff;
            --text: #322744;
            --muted: #9286a8;
            --line: #ece6f6;
            --green: #35a978;
            --red: #c65d76;
            --shadow: 0 18px 55px rgba(61, 40, 104, .09);
        }

        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            font-family: Inter, "Segoe UI", Arial, sans-serif;
            background: var(--page);
            color: var(--text);
        }
        a { color: inherit; text-decoration: none; }
        button, textarea { font: inherit; }
        a:focus-visible, button:focus-visible, textarea:focus-visible {
            outline: 3px solid #c4b2ff;
            outline-offset: 3px;
        }

        .shell {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 245px minmax(0, 1fr);
        }
        .sidebar {
            position: sticky;
            top: 0;
            height: 100vh;
            padding: 28px 16px 20px;
            background: linear-gradient(180deg, #302044 0%, #21182f 100%);
            color: #fff;
            display: flex;
            flex-direction: column;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 0 10px;
            margin-bottom: 35px;
            font-weight: 800;
            font-size: 20px;
            letter-spacing: -.7px;
        }
        .brand-mark {
            width: 39px;
            height: 39px;
            display: grid;
            place-items: center;
            border-radius: 13px;
            background: linear-gradient(135deg, #b7a0ff, #7657c9);
            color: #fff;
            box-shadow: 0 8px 20px rgba(0,0,0,.16);
        }
        .side-user {
            padding: 15px 12px;
            margin-bottom: 24px;
            border: 1px solid rgba(255,255,255,.1);
            background: rgba(255,255,255,.06);
            border-radius: 18px;
        }
        .side-user strong { display: block; font-size: 13px; margin-top: 9px; }
        .side-user small { display: block; color: #bcb1d1; font-size: 11px; margin-top: 4px; overflow-wrap: anywhere; }
        .avatar {
            width: 48px;
            height: 48px;
            border-radius: 16px;
            display: grid;
            place-items: center;
            overflow: hidden;
            background: var(--lavender-deep);
            color: var(--purple-dark);
            font-weight: 800;
            font-size: 19px;
        }
        .avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .side-user .avatar { border: 2px solid rgba(255,255,255,.25); }
        .nav { display: grid; gap: 6px; }
        .nav a {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 12px 13px;
            border-radius: 12px;
            color: #c9bedb;
            font-size: 13px;
            transition: .2s ease;
        }
        .nav a:hover, .nav a.active { background: rgba(255,255,255,.12); color: #fff; }
        .nav-icon { width: 21px; text-align: center; font-size: 17px; }
        .sidebar-bottom { margin-top: auto; }
        .logout { color: #d5cbe3; font-size: 13px; padding: 13px; display: block; border-radius: 12px; }
        .logout:hover { background: rgba(255,255,255,.08); color: #fff; }

        .main { min-width: 0; padding: 34px clamp(18px, 4vw, 58px) 55px; }
        .topbar {
            max-width: 1150px;
            margin: 0 auto 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 18px;
        }
        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: var(--purple);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.3px;
            text-transform: uppercase;
        }
        .eyebrow::before { content: ""; width: 22px; height: 2px; border-radius: 4px; background: var(--purple); }
        h1, h2, h3, p { margin-top: 0; }
        h1 { margin-bottom: 8px; font-size: clamp(28px, 4vw, 42px); letter-spacing: -1.4px; }
        .subtitle { color: var(--muted); font-size: 14px; line-height: 1.7; margin-bottom: 0; }
        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 16px;
            border-radius: 13px;
            background: var(--plum);
            color: #fff;
            font-size: 13px;
            font-weight: 700;
            box-shadow: 0 8px 18px rgba(43,32,66,.14);
        }
        .back-button:hover { background: var(--purple); transform: translateY(-1px); }
        .content-grid { max-width: 1150px; margin: 0 auto; display: grid; grid-template-columns: minmax(0, 1fr) 285px; gap: 24px; align-items: start; }
        .stack { min-width: 0; }
        .card { background: var(--card); border: 1px solid rgba(236,230,246,.85); border-radius: 24px; box-shadow: var(--shadow); }
        .message { padding: 14px 17px; margin-bottom: 18px; background: #e9faf1; color: #217b51; border: 1px solid #c9efdc; border-radius: 15px; font-size: 13px; }

        .create-card { padding: 25px; margin-bottom: 24px; }
        .create-heading { display: flex; align-items: center; gap: 13px; margin-bottom: 20px; }
        .create-heading .mini-avatar { width: 43px; height: 43px; border-radius: 14px; display: grid; place-items: center; background: var(--lavender); color: var(--purple-dark); font-weight: 800; }
        .create-heading h2 { margin: 0 0 4px; font-size: 17px; }
        .create-heading p { margin: 0; color: var(--muted); font-size: 12px; }
        .post-input { width: 100%; min-height: 128px; resize: vertical; padding: 16px; border: 1px solid var(--line); border-radius: 16px; background: #fcfbff; color: var(--text); font-size: 14px; line-height: 1.65; outline: none; }
        .post-input:focus { border-color: #a58ce9; box-shadow: 0 0 0 4px #f0ebff; }
        .form-bottom { display: flex; align-items: center; justify-content: space-between; gap: 15px; margin-top: 13px; }
        .character-note { color: var(--muted); font-size: 11px; }
        .post-button { border: 0; border-radius: 12px; padding: 12px 19px; background: linear-gradient(135deg, var(--purple), #967be6); color: #fff; font-size: 13px; font-weight: 800; cursor: pointer; box-shadow: 0 8px 18px rgba(118,87,201,.22); }
        .post-button:hover { background: var(--purple-dark); transform: translateY(-1px); }
        .section-title { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin: 0 0 14px; }
        .section-title h2 { font-size: 19px; letter-spacing: -.5px; margin: 0; }
        .section-title span { color: var(--muted); font-size: 12px; }

        .post-card { padding: 24px; margin-bottom: 17px; }
        .post-header { display: flex; align-items: center; gap: 12px; margin-bottom: 18px; }
        .post-header .avatar { width: 46px; height: 46px; border-radius: 15px; }
        .author-name { font-size: 14px; font-weight: 800; overflow-wrap: anywhere; }
        .post-date { color: var(--muted); font-size: 11px; margin-top: 5px; }
        .post-content { color: #514861; font-size: 14px; line-height: 1.85; white-space: pre-wrap; overflow-wrap: anywhere; }
        .post-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 20px; padding-top: 17px; border-top: 1px solid #f1edf8; }
        .edit-button, .delete-button { display: inline-flex; align-items: center; gap: 6px; border-radius: 10px; padding: 9px 12px; font-size: 12px; font-weight: 700; }
        .edit-button { color: var(--purple-dark); background: var(--lavender); }
        .edit-button:hover { background: var(--lavender-deep); }
        .delete-button { color: var(--red); background: #fff0f3; }
        .delete-button:hover { background: #ffe1e8; }
        .empty-feed { padding: 45px 24px; text-align: center; }
        .empty-icon { width: 62px; height: 62px; display: grid; place-items: center; margin: 0 auto 15px; border-radius: 21px; background: var(--lavender); font-size: 28px; }
        .empty-feed h3 { margin-bottom: 8px; font-size: 18px; }
        .empty-feed p { margin: 0; color: var(--muted); font-size: 13px; line-height: 1.7; }

        .side-card { padding: 22px; margin-bottom: 18px; }
        .side-card h3 { font-size: 15px; margin-bottom: 14px; }
        .side-card p { color: var(--muted); font-size: 12px; line-height: 1.8; margin-bottom: 0; }
        .topic { display: flex; align-items: center; gap: 9px; padding: 10px 0; border-bottom: 1px solid #f0ebf7; color: #66577f; font-size: 12px; }
        .topic:last-child { border-bottom: 0; padding-bottom: 0; }
        .topic-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--purple); }
        .tip-box { background: linear-gradient(145deg, #efe8ff, #faf7ff); border: 1px solid #e3d7ff; }
        .tip-box h3 { color: var(--plum); }

        @media (max-width: 1050px) { .content-grid { grid-template-columns: minmax(0, 1fr); } .right-column { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 18px; } .right-column .side-card { margin-bottom: 0; } }
        @media (max-width: 760px) { .shell { display: block; } .sidebar { position: static; height: auto; padding: 17px; } .brand { margin-bottom: 16px; } .side-user, .sidebar-bottom { display: none; } .nav { display: flex; overflow-x: auto; padding-bottom: 3px; } .nav a { flex: 0 0 auto; white-space: nowrap; } .main { padding: 25px 15px 40px; } .topbar { align-items: flex-start; flex-direction: column; } .content-grid { gap: 18px; } .right-column { display: block; } .right-column .side-card { margin-bottom: 18px; } }
        @media (max-width: 480px) { h1 { font-size: 30px; } .create-card, .post-card, .side-card { padding: 19px; border-radius: 19px; } .form-bottom { align-items: stretch; flex-direction: column; } .post-button { width: 100%; } .back-button { width: 100%; justify-content: center; } }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { transition: none !important; scroll-behavior: auto !important; } }
    </style>
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <a class="brand" href="dashboard.php"><span class="brand-mark">文</span> LinguaLink</a>
        <div class="side-user">
            <div class="avatar"><?php echo e(strtoupper(substr($current_user_name, 0, 1))); ?></div>
            <strong><?php echo e($current_user_name); ?></strong>
            <small>Language learner</small>
        </div>
        <nav class="nav" aria-label="Main navigation">
            <a href="dashboard.php"><span class="nav-icon">⌂</span>Dashboard</a>
            <a href="partners.php"><span class="nav-icon">♧</span>Find partners</a>
            <a href="messages.php"><span class="nav-icon">✉</span>Messages</a>
            <a href="connections.php"><span class="nav-icon">♡</span>Connections</a>
            <a class="active" href="feed.php"><span class="nav-icon">▤</span>Community</a>
            <a href="my_profile.php"><span class="nav-icon">◎</span>My profile</a>
        </nav>
        <div class="sidebar-bottom"><a class="logout" href="logout.php">↪ &nbsp; Log out</a></div>
    </aside>

    <main class="main">
        <div class="topbar">
            <div>
                <span class="eyebrow">A place to share</span>
                <h1>Community moments ✨</h1>
                <p class="subtitle">Share your progress, exchange ideas, and learn from people around the world.</p>
            </div>
            <a class="back-button" href="dashboard.php">← Dashboard</a>
        </div>

        <?php if ($message !== ""): ?>
            <div class="message"><?php echo e($message); ?></div>
        <?php endif; ?>

        <div class="content-grid">
            <section class="stack">
                <div class="card create-card">
                    <div class="create-heading">
                        <div class="mini-avatar"><?php echo e(strtoupper(substr($current_user_name, 0, 1))); ?></div>
                        <div>
                            <h2>What would you like to share?</h2>
                            <p>Hello, <?php echo e($current_user_name); ?>. Your voice belongs here.</p>
                        </div>
                    </div>
                    <form action="create_post.php" method="POST">
                        <textarea name="content" class="post-input" placeholder="Share a language tip, ask a question, or tell us about your culture..." maxlength="2000" required></textarea>
                        <div class="form-bottom">
                            <span class="character-note">Maximum 2000 characters</span>
                            <button type="submit" class="post-button">Publish post →</button>
                        </div>
                    </form>
                </div>

                <div class="section-title">
                    <h2>Recent posts</h2>
                    <span>Fresh from the community</span>
                </div>

                <?php if ($post_result->num_rows > 0): ?>
                    <?php while ($post = $post_result->fetch_assoc()): ?>
                        <?php
                        $post_name = e($post["name"] ?? "User");
                        $post_content = e($post["content"] ?? "");
                        $first_letter = strtoupper(substr((string) ($post["name"] ?? "U"), 0, 1));
                        $post_date = e($post["created_at"] ?? "");
                        $picture_filename = basename(str_replace("\\", "/", (string) ($post["profile_picture"] ?? "")));
                        ?>
                        <article class="card post-card">
                            <div class="post-header">
                                <div class="avatar">
                                    <?php if ($picture_filename !== ""): ?>
                                        <img src="uploads/profile_pictures/<?php echo e($picture_filename); ?>" alt="<?php echo $post_name; ?>'s profile picture">
                                    <?php else: ?>
                                        <?php echo e($first_letter); ?>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <div class="author-name"><?php echo $post_name; ?></div>
                                    <div class="post-date"><?php echo $post_date; ?></div>
                                </div>
                            </div>
                            <div class="post-content"><?php echo nl2br($post_content); ?></div>

                            <?php if ((int) $post["user_id"] === $current_user_id): ?>
                                <div class="post-actions">
                                    <a class="edit-button" href="edit_post.php?id=<?php echo (int) $post["id"]; ?>">✎ Edit post</a>
                                    <a class="delete-button" href="delete_post.php?id=<?php echo (int) $post["id"]; ?>" onclick="return confirm('Are you sure you want to delete this post?');">⌫ Delete post</a>
                                </div>
                            <?php endif; ?>
                        </article>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="card empty-feed">
                        <div class="empty-icon">🌷</div>
                        <h3>Your community story starts here</h3>
                        <p>There are no posts yet. Be the first person to share something with the LinguaLink community.</p>
                    </div>
                <?php endif; ?>
            </section>

            <aside class="right-column">
                <div class="card side-card tip-box">
                    <h3>Community reminder 🌱</h3>
                    <p>Be curious, respectful, and supportive. Every learner is at a different stage, and every question is welcome.</p>
                </div>
                <div class="card side-card">
                    <h3>What can you share?</h3>
                    <div class="topic"><span class="topic-dot"></span>Language-learning tips</div>
                    <div class="topic"><span class="topic-dot"></span>Cultural traditions</div>
                    <div class="topic"><span class="topic-dot"></span>Questions and advice</div>
                    <div class="topic"><span class="topic-dot"></span>Learning milestones</div>
                    <div class="topic"><span class="topic-dot"></span>Interesting discoveries</div>
                </div>
            </aside>
        </div>
    </main>
</div>
</body>
</html>
<?php
$post_stmt->close();
$conn->close();
?>
