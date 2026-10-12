
<?php
/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: achievements.php
 * Purpose: Achievements module for the LinguaLink language-exchange application.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once "config/db.php";

$user_id = (int) $_SESSION["user_id"];

/*
|--------------------------------------------------------------------------
| Helper Function
|--------------------------------------------------------------------------
*/

function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

/*
|--------------------------------------------------------------------------
| Get User Details
|--------------------------------------------------------------------------
*/

$user_query = "
    SELECT
        id,
        name,
        age,
        mbti,
        country,
        country_flag,
        hobbies,
        profile_picture,
        native_language,
        target_language,
        proficiency,
        bio
    FROM users
    WHERE id = ?
";

$user_stmt = $conn->prepare($user_query);
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();

$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| Calculate Profile Completion
|--------------------------------------------------------------------------
*/

$profile_fields = [
    $user["age"],
    $user["mbti"],
    $user["country"],
    $user["hobbies"],
    $user["bio"]
];

$completed_profile_fields = 0;

foreach ($profile_fields as $field) {
    if (!empty($field)) {
        $completed_profile_fields++;
    }
}

$profile_completion = $completed_profile_fields * 20;

/*
|--------------------------------------------------------------------------
| Count Practice Tasks
|--------------------------------------------------------------------------
*/

$practice_count = 0;

$practice_query = "
    SELECT COUNT(*) AS total
    FROM practice_completions
    WHERE user_id = ?
";

$practice_stmt = $conn->prepare($practice_query);

if ($practice_stmt) {
    $practice_stmt->bind_param("i", $user_id);
    $practice_stmt->execute();

    $practice_result = $practice_stmt->get_result();
    $practice_data = $practice_result->fetch_assoc();

    $practice_count = (int) ($practice_data["total"] ?? 0);
}

/*
|--------------------------------------------------------------------------
| Count Accepted Connections
|--------------------------------------------------------------------------
*/

$connection_count = 0;

$connection_query = "
    SELECT COUNT(*) AS total
    FROM connection_requests
    WHERE
        (sender_id = ? OR receiver_id = ?)
        AND status = 'accepted'
";

$connection_stmt = $conn->prepare($connection_query);

if ($connection_stmt) {
    $connection_stmt->bind_param(
        "ii",
        $user_id,
        $user_id
    );

    $connection_stmt->execute();

    $connection_result = $connection_stmt->get_result();
    $connection_data = $connection_result->fetch_assoc();

    $connection_count = (int) ($connection_data["total"] ?? 0);
}

/*
|--------------------------------------------------------------------------
| Count Sent Messages
|--------------------------------------------------------------------------
*/

$message_count = 0;

$message_query = "
    SELECT COUNT(*) AS total
    FROM messages
    WHERE sender_id = ?
";

$message_stmt = $conn->prepare($message_query);

if ($message_stmt) {
    $message_stmt->bind_param("i", $user_id);
    $message_stmt->execute();

    $message_result = $message_stmt->get_result();
    $message_data = $message_result->fetch_assoc();

    $message_count = (int) ($message_data["total"] ?? 0);
}

/*
|--------------------------------------------------------------------------
| Count Community Posts
|--------------------------------------------------------------------------
*/

$post_count = 0;

$post_query = "
    SELECT COUNT(*) AS total
    FROM feed_posts
    WHERE user_id = ?
";

$post_stmt = $conn->prepare($post_query);

if ($post_stmt) {
    $post_stmt->bind_param("i", $user_id);
    $post_stmt->execute();

    $post_result = $post_stmt->get_result();
    $post_data = $post_result->fetch_assoc();

    $post_count = (int) ($post_data["total"] ?? 0);
}

/*
|--------------------------------------------------------------------------
| Count Ratings
|--------------------------------------------------------------------------
*/

$rating_count = 0;

$rating_query = "
    SELECT COUNT(*) AS total
    FROM ratings
    WHERE rater_id = ?
";

$rating_stmt = $conn->prepare($rating_query);

if ($rating_stmt) {
    $rating_stmt->bind_param("i", $user_id);
    $rating_stmt->execute();

    $rating_result = $rating_stmt->get_result();
    $rating_data = $rating_result->fetch_assoc();

    $rating_count = (int) ($rating_data["total"] ?? 0);
}

/*
|--------------------------------------------------------------------------
| Achievement Definitions
|--------------------------------------------------------------------------
*/

$achievements = [
    [
        "icon" => "🌱",
        "title" => "Profile Starter",
        "description" => "Complete all your basic profile details.",
        "requirement" => "Complete your profile 100%",
        "unlocked" => $profile_completion >= 100
    ],
    [
        "icon" => "📚",
        "title" => "Practice Beginner",
        "description" => "Complete your first daily practice task.",
        "requirement" => "Complete 1 practice task",
        "unlocked" => $practice_count >= 1
    ],
    [
        "icon" => "🔥",
        "title" => "Practice Explorer",
        "description" => "Complete five daily practice tasks.",
        "requirement" => "Complete 5 practice tasks",
        "unlocked" => $practice_count >= 5
    ],
    [
        "icon" => "🤝",
        "title" => "First Connection",
        "description" => "Make your first language-learning connection.",
        "requirement" => "Make 1 accepted connection",
        "unlocked" => $connection_count >= 1
    ],
    [
        "icon" => "💬",
        "title" => "First Conversation",
        "description" => "Send your first message to another learner.",
        "requirement" => "Send 1 message",
        "unlocked" => $message_count >= 1
    ],
    [
        "icon" => "✍️",
        "title" => "Community Member",
        "description" => "Share your first post with the community.",
        "requirement" => "Create 1 community post",
        "unlocked" => $post_count >= 1
    ],
    [
        "icon" => "⭐",
        "title" => "First Reviewer",
        "description" => "Give your first rating to another learner.",
        "requirement" => "Give 1 rating",
        "unlocked" => $rating_count >= 1
    ]
];

/*
|--------------------------------------------------------------------------
| Achievement Progress
|--------------------------------------------------------------------------
*/

$unlocked_count = 0;

foreach ($achievements as $achievement) {
    if ($achievement["unlocked"]) {
        $unlocked_count++;
    }
}

$total_achievements = count($achievements);

$achievement_percentage = 0;

if ($total_achievements > 0) {
    $achievement_percentage = round(
        ($unlocked_count / $total_achievements) * 100
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Achievements | LinguaLink</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f7f4ff;
            color: #29213f;
        }

        a {
            text-decoration: none;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 7%;
            background: #ffffff;
            border-bottom: 1px solid #eee7ff;
        }

        .brand {
            color: #7654d8;
            font-size: 25px;
            font-weight: bold;
        }

        .back-link {
            padding: 10px 16px;
            border-radius: 12px;
            background: #f0eaff;
            color: #6542c2;
            font-weight: bold;

            transition:
                background 0.25s ease,
                transform 0.25s ease;
        }

        .back-link:hover {
            background: #e1d5ff;
            transform: translateY(-2px);
        }

        .page-container {
            width: 90%;
            max-width: 1100px;
            margin: 35px auto;
        }

        .hero {
            padding: 30px;
            border-radius: 25px;
            background: linear-gradient(
                135deg,
                #8064df,
                #b79cf5
            );
            color: #ffffff;
            box-shadow:
                0 12px 35px rgba(105, 77, 180, 0.18);
        }

        .hero h1 {
            margin: 0 0 10px;
            font-size: 32px;
        }

        .hero p {
            margin: 0 0 25px;
            line-height: 1.6;
            opacity: 0.95;
        }

        .progress-background {
            width: 100%;
            height: 12px;
            overflow: hidden;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.35);
        }

        .progress-fill {
            height: 100%;
            border-radius: 20px;
            background: #ffffff;
            transition: width 0.6s ease;
        }

        .progress-text {
            margin-top: 10px;
            font-size: 14px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-top: 25px;
        }

        .stat-card {
            padding: 22px;
            border: 1px solid #eee8ff;
            border-radius: 18px;
            background: #ffffff;
            text-align: center;
            box-shadow:
                0 8px 25px rgba(81, 57, 135, 0.05);

            transition:
                transform 0.25s ease,
                box-shadow 0.25s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow:
                0 14px 30px rgba(118, 84, 216, 0.16);
        }

        .stat-card strong {
            display: block;
            margin-bottom: 6px;
            color: #7654d8;
            font-size: 28px;
        }

        .stat-card span {
            color: #777080;
            font-size: 13px;
        }

        .section-heading {
            margin-top: 35px;
            margin-bottom: 18px;
            color: #3a2b60;
            font-size: 24px;
        }

        .achievement-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        /*
        |--------------------------------------------------------------------------
        | Achievement Cards
        |--------------------------------------------------------------------------
        */

        .achievement-card {
            display: flex;
            gap: 18px;
            padding: 22px;
            border: 1px solid #eee8ff;
            border-radius: 20px;
            background: #ffffff;
            box-shadow:
                0 8px 25px rgba(81, 57, 135, 0.06);

            transition:
                transform 0.25s ease,
                box-shadow 0.25s ease,
                border-color 0.25s ease;
        }

        /*
        |--------------------------------------------------------------------------
        | Unlocked Badge Hover
        |--------------------------------------------------------------------------
        */

        .achievement-card:not(.locked):hover {
            transform: translateY(-6px);
            border-color: #c9b8f5;
            box-shadow:
                0 15px 35px rgba(118, 84, 216, 0.20);
        }

        /*
        |--------------------------------------------------------------------------
        | Locked Badges
        |--------------------------------------------------------------------------
        */

        .achievement-card.locked {
            opacity: 0.62;
            transition: opacity 0.25s ease;
        }

        .achievement-card.locked:hover {
            transform: none;
            border-color: #eee8ff;
            box-shadow:
                0 8px 25px rgba(81, 57, 135, 0.06);
            opacity: 0.62;
        }

        .achievement-icon {
            display: flex;
            justify-content: center;
            align-items: center;
            min-width: 65px;
            width: 65px;
            height: 65px;
            border-radius: 18px;
            background: #f0eaff;
            font-size: 32px;

            transition:
                transform 0.25s ease,
                background 0.25s ease;
        }

        /*
        |--------------------------------------------------------------------------
        | Unlocked Icon Hover
        |--------------------------------------------------------------------------
        */

        .achievement-card:not(.locked):hover .achievement-icon {
            transform: scale(1.08) rotate(-3deg);
            background: #e6dcff;
        }

        /*
        |--------------------------------------------------------------------------
        | Locked Icon
        |--------------------------------------------------------------------------
        */

        .achievement-card.locked .achievement-icon {
            background: #f2f2f5;
            filter: grayscale(1);
            transform: none;
        }

        .achievement-content {
            flex: 1;
        }

        .achievement-content h3 {
            margin: 0 0 8px;
            color: #3a2b60;
            font-size: 18px;
        }

        .achievement-content p {
            margin: 0 0 12px;
            color: #777080;
            font-size: 14px;
            line-height: 1.5;
        }

        .requirement {
            color: #7654d8;
            font-size: 13px;
            font-weight: bold;
        }

        .status {
            display: inline-block;
            margin-top: 12px;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .unlocked-status {
            background: #e1f8eb;
            color: #23804a;
        }

        .locked-status {
            background: #f1eff5;
            color: #777080;
        }

        /*
        |--------------------------------------------------------------------------
        | Responsive Design
        |--------------------------------------------------------------------------
        */

        @media (max-width: 750px) {

            .achievement-grid {
                grid-template-columns: 1fr;
            }

            .stats {
                grid-template-columns: 1fr;
            }

            .hero h1 {
                font-size: 26px;
            }

            .topbar {
                padding: 16px 5%;
            }

            .brand {
                font-size: 21px;
            }

            .back-link {
                padding: 8px 11px;
                font-size: 13px;
            }

            .achievement-card {
                padding: 18px;
            }

        }

        @media (prefers-reduced-motion: reduce) {

            *,
            *::before,
            *::after {
                transition: none !important;
            }

        }

    </style>

</head>

<body>

    <header class="topbar">

        <a href="dashboard.php" class="brand">
            LinguaLink
        </a>

        <a href="dashboard.php" class="back-link">
            ← Dashboard
        </a>

    </header>

    <main class="page-container">

        <section class="hero">

            <h1>🏆 Your Achievements</h1>

            <p>
                Keep learning, connecting, and participating
                to unlock new badges.
            </p>

            <div class="progress-background">

                <div
                    class="progress-fill"
                    style="width: <?php echo $achievement_percentage; ?>%;"
                ></div>

            </div>

            <div class="progress-text">

                <?php echo $unlocked_count; ?>

                of

                <?php echo $total_achievements; ?>

                achievements unlocked

                (<?php echo $achievement_percentage; ?>%)

            </div>

        </section>

        <section class="stats">

            <div class="stat-card">

                <strong>
                    <?php echo $practice_count; ?>
                </strong>

                <span>
                    Practice Tasks
                </span>

            </div>

            <div class="stat-card">

                <strong>
                    <?php echo $connection_count; ?>
                </strong>

                <span>
                    Connections
                </span>

            </div>

            <div class="stat-card">

                <strong>
                    <?php echo $message_count; ?>
                </strong>

                <span>
                    Messages Sent
                </span>

            </div>

        </section>

        <h2 class="section-heading">
            Your Badges
        </h2>

        <section class="achievement-grid">

            <?php foreach ($achievements as $achievement): ?>

                <article
                    class="achievement-card <?php echo $achievement["unlocked"] ? "" : "locked"; ?>"
                >

                    <div class="achievement-icon">

                        <?php echo $achievement["icon"]; ?>

                    </div>

                    <div class="achievement-content">

                        <h3>
                            <?php echo e($achievement["title"]); ?>
                        </h3>

                        <p>
                            <?php echo e($achievement["description"]); ?>
                        </p>

                        <div class="requirement">

                            <?php echo e($achievement["requirement"]); ?>

                        </div>

                        <?php if ($achievement["unlocked"]): ?>

                            <span class="status unlocked-status">
                                ✓ Unlocked
                            </span>

                        <?php else: ?>

                            <span class="status locked-status">
                                🔒 Locked
                            </span>

                        <?php endif; ?>

                    </div>

                </article>

            <?php endforeach; ?>

        </section>

    </main>

</body>

</html>
