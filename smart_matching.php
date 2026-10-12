
<?php
/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: smart_matching.php
 * Purpose: Smart Matching module for the LinguaLink language-exchange application.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_once "config/db.php";

function e($value)
{
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

$user_id = (int)$_SESSION["user_id"];

/* =========================
   GET CURRENT USER
========================= */

$stmt = $conn->prepare("
    SELECT
        native_language,
        target_language,
        proficiency,
        country,
        country_flag,
        hobbies
    FROM users
    WHERE id = ?
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$current_user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$current_user) {
    header("Location: logout.php");
    exit();
}

$my_native = strtolower(
    trim($current_user["native_language"] ?? "")
);

$my_target = strtolower(
    trim($current_user["target_language"] ?? "")
);

$my_proficiency = strtolower(
    trim($current_user["proficiency"] ?? "")
);

$my_country = strtolower(
    trim($current_user["country"] ?? "")
);

$my_hobbies = array_filter(
    array_map(
        "trim",
        explode(",", strtolower($current_user["hobbies"] ?? ""))
    )
);

/* =========================
   FETCH OTHER USERS
========================= */

$stmt = $conn->prepare("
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
    WHERE id != ?
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

$matches = [];

/* =========================
   CALCULATE MATCH SCORE
========================= */

while ($partner = $result->fetch_assoc()) {

    $partner_native = strtolower(
        trim($partner["native_language"] ?? "")
    );

    $partner_target = strtolower(
        trim($partner["target_language"] ?? "")
    );

    $partner_proficiency = strtolower(
        trim($partner["proficiency"] ?? "")
    );

    $partner_country = strtolower(
        trim($partner["country"] ?? "")
    );

    $partner_hobbies = array_filter(
        array_map(
            "trim",
            explode(",", strtolower($partner["hobbies"] ?? ""))
        )
    );

    $score = 0;
    $reasons = [];

    /*
       Your target language matches
       the partner's native language.
    */

    if (
        !empty($my_target) &&
        !empty($partner_native) &&
        $my_target === $partner_native
    ) {
        $score += 35;
        $reasons[] = "They speak your target language";
    }

    /*
       Their target language matches
       your native language.
    */

    if (
        !empty($my_native) &&
        !empty($partner_target) &&
        $my_native === $partner_target
    ) {
        $score += 35;
        $reasons[] = "They want to learn your language";
    }

    /*
       Compatible proficiency.
    */

    if (
        !empty($my_proficiency) &&
        !empty($partner_proficiency) &&
        $my_proficiency === $partner_proficiency
    ) {
        $score += 10;
        $reasons[] = "Similar proficiency level";
    }

    /*
       Same country.
    */

    if (
        !empty($my_country) &&
        !empty($partner_country) &&
        $my_country === $partner_country
    ) {
        $score += 5;
        $reasons[] = "Same country";
    }

    /*
       Shared hobbies.
    */

    $shared_hobbies = array_intersect(
        $my_hobbies,
        $partner_hobbies
    );

    if (count($shared_hobbies) > 0) {
        $score += min(count($shared_hobbies) * 5, 15);
        $reasons[] = "Shared hobbies";
    }

    /*
       Only show users with at least
       one matching factor.
    */

    if ($score > 0) {

        $partner["match_score"] = min($score, 100);

        $partner["match_reasons"] = $reasons;

        $partner["shared_hobbies"] = $shared_hobbies;

        $matches[] = $partner;
    }
}

$stmt->close();

/* =========================
   SORT MATCHES
========================= */

usort(
    $matches,
    function ($a, $b) {
        return $b["match_score"] <=> $a["match_score"];
    }
);

/* =========================
   PROFILE PICTURE HELPER
========================= */

function profilePictureFilename($picture)
{
    return basename(
        str_replace(
            "\\",
            "/",
            (string)($picture ?? "")
        )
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

    <title>Smart Matching | LinguaLink</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Segoe UI", Arial, sans-serif;
            background: #f6f4ff;
            color: #30284d;
            min-height: 100vh;
        }

        a {
            text-decoration: none;
        }

        .page {
            max-width: 1200px;
            margin: auto;
            padding: 35px 25px;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 25px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: #6255d8;
            font-size: 13px;
            font-weight: 700;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .page-title {
            font-size: 30px;
            color: #30284d;
            margin-bottom: 8px;
        }

        .page-description {
            color: #8981a6;
            font-size: 14px;
            line-height: 1.7;
            max-width: 650px;
        }

        .header-icon {
            width: 75px;
            height: 75px;
            border-radius: 25px;
            background: linear-gradient(
                135deg,
                #e8e2ff,
                #ffddec
            );
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 37px;
            flex-shrink: 0;
        }

        .intro {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 25px;
            background: white;
            border: 1px solid #e9e4fb;
            border-radius: 25px;
            padding: 28px;
            margin-bottom: 25px;
            box-shadow: 0 8px 25px rgba(75, 58, 140, 0.05);
        }

        .intro-badge {
            display: inline-block;
            background: #eeeaff;
            color: #6255d8;
            border-radius: 20px;
            padding: 7px 12px;
            font-size: 11px;
            font-weight: 800;
            margin-bottom: 12px;
        }

        .intro-title {
            font-size: 21px;
            color: #3c315c;
            margin-bottom: 8px;
        }

        .intro-text {
            font-size: 13px;
            line-height: 1.7;
            color: #8b83a5;
        }

        .results-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin: 25px 0 15px;
        }

        .results-title {
            font-size: 20px;
            color: #382e58;
        }

        .results-count {
            background: #eae6ff;
            color: #6255d8;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 800;
        }

        .matches-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
        }

        .match-card {
            background: white;
            border: 1px solid #e9e4fb;
            border-radius: 22px;
            padding: 22px;
            box-shadow: 0 7px 22px rgba(75, 58, 140, 0.04);
            transition: 0.25s ease;
        }

        .match-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 14px 30px rgba(75, 58, 140, 0.11);
        }

        .match-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 18px;
        }

        .avatar {
            width: 65px;
            height: 65px;
            border-radius: 50%;
            overflow: hidden;
            background: #eee9ff;
            color: #6556cb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            font-weight: 800;
            flex-shrink: 0;
        }

        .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .match-score {
            background: #e2f8ed;
            color: #388b66;
            border-radius: 20px;
            padding: 7px 10px;
            font-size: 11px;
            font-weight: 800;
        }

        .partner-name {
            font-size: 18px;
            color: #392e58;
            margin-bottom: 5px;
            word-break: break-word;
        }

        .partner-country {
            font-size: 12px;
            color: #9389ad;
            margin-bottom: 16px;
        }

        .language-row {
            display: flex;
            flex-direction: column;
            gap: 9px;
            margin-bottom: 16px;
        }

        .language-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 12px;
            background: #faf9ff;
            border: 1px solid #f0edff;
            border-radius: 12px;
        }

        .language-label {
            color: #9a91b3;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 800;
        }

        .language-value {
            color: #514477;
            font-size: 12px;
            font-weight: 700;
            text-align: right;
        }

        .reason-title {
            color: #61557f;
            font-size: 11px;
            font-weight: 800;
            margin-bottom: 9px;
        }

        .reason-list {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 18px;
        }

        .reason-chip {
            background: #fff0f6;
            color: #a16a86;
            border-radius: 15px;
            padding: 6px 8px;
            font-size: 10px;
            font-weight: 700;
        }

        .view-button {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            padding: 12px;
            border-radius: 12px;
            background: #6255d8;
            color: white;
            font-size: 12px;
            font-weight: 800;
            transition: 0.25s ease;
        }

        .view-button:hover {
            background: #4e42c4;
        }

        .empty-state {
            text-align: center;
            background: white;
            border: 1px solid #e9e4fb;
            border-radius: 22px;
            padding: 55px 25px;
        }

        .empty-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }

        .empty-title {
            font-size: 20px;
            color: #40345e;
            margin-bottom: 10px;
        }

        .empty-description {
            max-width: 500px;
            margin: auto;
            font-size: 13px;
            line-height: 1.7;
            color: #9188aa;
        }

        .empty-button {
            display: inline-block;
            margin-top: 20px;
            background: #6255d8;
            color: white;
            padding: 12px 18px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 800;
        }

        @media (max-width: 950px) {

            .matches-grid {
                grid-template-columns: repeat(2, 1fr);
            }

        }

        @media (max-width: 650px) {

            .page {
                padding: 22px 15px;
            }

            .intro {
                padding: 22px;
            }

            .header-icon {
                display: none;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .page-title {
                font-size: 26px;
            }

            .matches-grid {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>

<body>

<div class="page">

    <div class="topbar">

        <a href="dashboard.php" class="back-link">
            ← Back to Dashboard
        </a>

        <a href="partners.php" class="back-link">
            Browse All Partners →
        </a>

    </div>

    <section class="intro">

        <div>

            <div class="intro-badge">
                ✨ SMART MATCHING
            </div>

            <h1 class="page-title">
                Find Your Language Match
            </h1>

            <p class="page-description">
                Discover language partners based on your learning
                preferences, language exchange goals, proficiency,
                and shared interests.
            </p>

        </div>

        <div class="header-icon">
            🌎
        </div>

    </section>

    <div class="results-header">

        <h2 class="results-title">
            Recommended Partners
        </h2>

        <div class="results-count">
            <?php echo count($matches); ?> matches
        </div>

    </div>

    <?php if (empty($matches)): ?>

        <section class="empty-state">

            <div class="empty-icon">
                🌱
            </div>

            <h2 class="empty-title">
                We couldn't find a match yet
            </h2>

            <p class="empty-description">
                Try updating your native language, target language,
                proficiency, or hobbies in your profile. Adding
                more information can help us find compatible
                language partners.
            </p>

            <a href="my_profile.php" class="empty-button">
                Update My Profile
            </a>

        </section>

    <?php else: ?>

        <section class="matches-grid">

            <?php foreach ($matches as $partner): ?>

                <?php

                $partner_picture = profilePictureFilename(
                    $partner["profile_picture"] ?? ""
                );

                $partner_initial = strtoupper(
                    substr($partner["name"], 0, 1)
                );

                $partner_country_display =
                    trim(
                        ($partner["country_flag"] ?? "") .
                        " " .
                        ($partner["country"] ?? "")
                    );

                ?>

                <article class="match-card">

                    <div class="match-top">

                        <div class="avatar">

                            <?php if (!empty($partner_picture)): ?>

                                <img
                                    src="uploads/profile_pictures/<?php echo e($partner_picture); ?>"
                                    alt="<?php echo e($partner["name"]); ?>'s profile picture"
                                >

                            <?php else: ?>

                                <?php echo e($partner_initial); ?>

                            <?php endif; ?>

                        </div>

                        <div class="match-score">
                            <?php echo e($partner["match_score"]); ?>% Match
                        </div>

                    </div>

                    <h3 class="partner-name">
                        <?php echo e($partner["name"]); ?>
                    </h3>

                    <div class="partner-country">

                        <?php
                        echo !empty($partner_country_display)
                            ? e($partner_country_display)
                            : "Country not added";
                        ?>

                    </div>

                    <div class="language-row">

                        <div class="language-item">

                            <div class="language-label">
                                Native
                            </div>

                            <div class="language-value">
                                <?php
                                echo e(
                                    $partner["native_language"]
                                    ?: "Not added"
                                );
                                ?>
                            </div>

                        </div>

                        <div class="language-item">

                            <div class="language-label">
                                Learning
                            </div>

                            <div class="language-value">
                                <?php
                                echo e(
                                    $partner["target_language"]
                                    ?: "Not added"
                                );
                                ?>
                            </div>

                        </div>

                        <div class="language-item">

                            <div class="language-label">
                                Level
                            </div>

                            <div class="language-value">
                                <?php
                                echo e(
                                    $partner["proficiency"]
                                    ?: "Not added"
                                );
                                ?>
                            </div>

                        </div>

                    </div>

                    <div class="reason-title">
                        Why you may connect
                    </div>

                    <div class="reason-list">

                        <?php foreach ($partner["match_reasons"] as $reason): ?>

                            <span class="reason-chip">
                                <?php echo e($reason); ?>
                            </span>

                        <?php endforeach; ?>

                    </div>

                    <a
                        href="partners.php"
                        class="view-button"
                    >
                        View Partners →
                    </a>

                </article>

            <?php endforeach; ?>

        </section>

    <?php endif; ?>

</div>

</body>

</html>
