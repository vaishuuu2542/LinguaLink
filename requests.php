
<?php

/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: requests.php
 * Purpose: Requests module for the LinguaLink language-exchange application.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
session_start();

require_once "config/db.php";

/*
|--------------------------------------------------------------------------
| Helper function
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
| Check login
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$current_user_id = (int) $_SESSION["user_id"];

/*
|--------------------------------------------------------------------------
| Get messages
|--------------------------------------------------------------------------
*/

$success_message = $_GET["message"] ?? "";
$error_message = $_GET["error"] ?? "";

/*
|--------------------------------------------------------------------------
| Get pending connection requests
|--------------------------------------------------------------------------
|
| The logged-in user is the receiver of these requests.
|
*/

$sql = "
    SELECT
        cr.id AS request_id,
        cr.sender_id,
        cr.receiver_id,
        cr.status,
        cr.created_at,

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
        ON cr.sender_id = u.id

    WHERE cr.receiver_id = ?
      AND cr.status = 'pending'

    ORDER BY cr.created_at DESC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database query error: " . e($conn->error));
}

$stmt->bind_param(
    "i",
    $current_user_id
);

$stmt->execute();

$result = $stmt->get_result();

$request_count = $result->num_rows;

/*
|--------------------------------------------------------------------------
| Format profile picture filename
|--------------------------------------------------------------------------
*/

function get_profile_picture_filename($picture)
{
    return basename(
        str_replace(
            "\\",
            "/",
            (string) $picture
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

    <title>Connection Requests | LinguaLink</title>

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family:
                "Segoe UI",
                Arial,
                sans-serif;

            min-height: 100vh;

            background:
                linear-gradient(
                    135deg,
                    #f8f5ff,
                    #f1eaff,
                    #fff8fc
                );

            color: #29213f;
        }

        a {
            text-decoration: none;
        }

        .page-wrapper {
            width: 100%;
            max-width: 1180px;
            margin: 0 auto;
            padding: 30px 22px 50px;
        }

        .top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 30px;
        }

        .brand {
            color: #7138d4;
            font-size: 28px;
            font-weight: 800;
            letter-spacing: -0.8px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 7px;

            color: #6842a5;
            background: #ffffff;
            border: 1px solid #e6d9fb;

            padding: 10px 16px;
            border-radius: 14px;

            font-size: 14px;
            font-weight: 700;

            transition:
                background 0.2s ease,
                transform 0.2s ease;
        }

        .back-link:hover {
            background: #f0e7ff;
            transform: translateY(-2px);
        }

        .hero {
            background:
                linear-gradient(
                    135deg,
                    #7541d9,
                    #9b68ed
                );

            color: #ffffff;

            border-radius: 28px;
            padding: 32px;

            margin-bottom: 25px;

            box-shadow:
                0 18px 40px rgba(112, 64, 200, 0.20);
        }

        .hero h1 {
            font-size: 32px;
            margin-bottom: 9px;
        }

        .hero p {
            max-width: 650px;
            line-height: 1.7;
            font-size: 15px;
            color: #f1eaff;
        }

        .hero-count {
            display: inline-block;

            margin-top: 18px;
            padding: 8px 14px;

            border-radius: 50px;

            background: rgba(255, 255, 255, 0.18);
            color: #ffffff;

            font-size: 13px;
            font-weight: 700;
        }

        .alert {
            padding: 14px 18px;
            border-radius: 15px;
            margin-bottom: 20px;

            font-size: 14px;
            font-weight: 600;
        }

        .success-alert {
            background: #e4f8ed;
            border: 1px solid #b9e8cc;
            color: #237344;
        }

        .error-alert {
            background: #fff0f0;
            border: 1px solid #f2c2c2;
            color: #a33131;
        }

        .requests-grid {
            display: grid;

            grid-template-columns:
                repeat(auto-fit, minmax(310px, 1fr));

            gap: 22px;
        }

        .request-card {
            background: #ffffff;

            border: 1px solid #eadff9;
            border-radius: 24px;

            padding: 23px;

            box-shadow:
                0 8px 25px rgba(91, 55, 145, 0.07);

            transition:
                transform 0.25s ease,
                box-shadow 0.25s ease;
        }

        .request-card:hover {
            transform: translateY(-5px);

            box-shadow:
                0 15px 32px rgba(103, 62, 168, 0.15);
        }

        .request-header {
            display: flex;
            align-items: center;
            gap: 14px;

            margin-bottom: 18px;
        }

        .avatar {
            width: 68px;
            height: 68px;

            flex-shrink: 0;

            border-radius: 50%;

            object-fit: cover;

            background:
                linear-gradient(
                    135deg,
                    #d9c4ff,
                    #a77be9
                );

            display: flex;
            align-items: center;
            justify-content: center;

            color: #5b2caa;

            font-size: 25px;
            font-weight: 800;

            overflow: hidden;
        }

        .avatar img {
            width: 100%;
            height: 100%;

            object-fit: cover;
            display: block;
        }

        .person-name {
            color: #332047;
            font-size: 19px;
            font-weight: 800;

            overflow-wrap: anywhere;
        }

        .person-country {
            color: #89789e;
            font-size: 13px;
            margin-top: 5px;
        }

        .request-date {
            color: #a08eaf;
            font-size: 12px;
            margin-top: 3px;
        }

        .details {
            display: grid;
            gap: 10px;

            margin-bottom: 20px;
        }

        .detail-row {
            display: flex;
            align-items: flex-start;
            gap: 9px;

            color: #635574;
            font-size: 14px;
            line-height: 1.5;
        }

        .detail-label {
            min-width: 92px;

            color: #8d70b3;
            font-weight: 700;
        }

        .detail-value {
            color: #4d3b61;
            overflow-wrap: anywhere;
        }

        .bio-box {
            background: #faf7ff;
            border: 1px solid #eee5fb;

            border-radius: 15px;

            padding: 13px 14px;
            margin-bottom: 20px;
        }

        .bio-title {
            color: #7650a8;
            font-size: 12px;
            font-weight: 800;

            text-transform: uppercase;
            letter-spacing: 0.5px;

            margin-bottom: 5px;
        }

        .bio-text {
            color: #695a78;
            font-size: 13px;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .hobbies {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;

            margin-top: 12px;
        }

        .hobby-tag {
            background: #f0e8ff;
            color: #7140b4;

            border-radius: 50px;

            padding: 6px 10px;

            font-size: 12px;
            font-weight: 700;
        }

        .action-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;

            margin-top: 20px;
        }

        .action-button {
            display: flex;
            align-items: center;
            justify-content: center;

            min-height: 43px;

            border: none;
            border-radius: 13px;

            font-family: inherit;
            font-size: 13px;
            font-weight: 800;

            cursor: pointer;

            transition:
                transform 0.2s ease,
                box-shadow 0.2s ease;
        }

        .action-button:hover {
            transform: translateY(-2px);
        }

        .accept-button {
            background:
                linear-gradient(
                    135deg,
                    #8050dc,
                    #a16de9
                );

            color: #ffffff;

            box-shadow:
                0 6px 15px rgba(126, 75, 211, 0.20);
        }

        .accept-button:hover {
            box-shadow:
                0 9px 20px rgba(126, 75, 211, 0.30);
        }

        .decline-button {
            background: #fff1f4;
            color: #bb5270;

            border: 1px solid #f6d6df;
        }

        .decline-button:hover {
            background: #ffe3ea;
        }

        .empty-state {
            background: #ffffff;

            border: 1px solid #eadff9;
            border-radius: 25px;

            padding: 55px 25px;

            text-align: center;

            box-shadow:
                0 8px 25px rgba(91, 55, 145, 0.06);
        }

        .empty-icon {
            width: 78px;
            height: 78px;

            margin: 0 auto 20px;

            border-radius: 50%;

            display: flex;
            align-items: center;
            justify-content: center;

            background: #f0e6ff;
            color: #8050c8;

            font-size: 34px;
        }

        .empty-state h2 {
            color: #3b2850;
            font-size: 23px;
            margin-bottom: 10px;
        }

        .empty-state p {
            color: #897a99;
            font-size: 14px;
            line-height: 1.7;
        }

        .bottom-link {
            display: inline-block;

            margin-top: 22px;

            background: #8050d8;
            color: #ffffff;

            padding: 12px 19px;
            border-radius: 13px;

            font-size: 13px;
            font-weight: 800;

            transition:
                background 0.2s ease,
                transform 0.2s ease;
        }

        .bottom-link:hover {
            background: #6835bd;
            transform: translateY(-2px);
        }

        @media (max-width: 600px) {

            .page-wrapper {
                padding: 20px 14px 35px;
            }

            .top-bar {
                align-items: flex-start;
                flex-direction: column;
            }

            .hero {
                padding: 25px 21px;
                border-radius: 22px;
            }

            .hero h1 {
                font-size: 27px;
            }

            .requests-grid {
                grid-template-columns: 1fr;
            }

            .request-card {
                padding: 19px;
            }

            .action-buttons {
                grid-template-columns: 1fr;
            }

            .detail-row {
                flex-direction: column;
                gap: 2px;
            }

            .detail-label {
                min-width: auto;
            }
        }

    </style>

</head>

<body>

    <main class="page-wrapper">

        <div class="top-bar">

            <a href="dashboard.php" class="brand">
                LinguaLink
            </a>

            <a href="dashboard.php" class="back-link">
                ← Back to Dashboard
            </a>

        </div>

        <section class="hero">

            <h1>Connection Requests 💌</h1>

            <p>
                Meet people who share your passion for languages.
                Accept requests to begin learning and connecting
                with new language partners.
            </p>

            <span class="hero-count">
                <?php echo $request_count; ?>
                Pending Request<?php echo $request_count === 1 ? "" : "s"; ?>
            </span>

        </section>

        <?php if (!empty($success_message)): ?>

            <div class="alert success-alert">
                ✓ <?php echo e($success_message); ?>
            </div>

        <?php endif; ?>

        <?php if (!empty($error_message)): ?>

            <div class="alert error-alert">
                ⚠ <?php echo e($error_message); ?>
            </div>

        <?php endif; ?>

        <?php if ($request_count > 0): ?>

            <div class="requests-grid">

                <?php while ($request = $result->fetch_assoc()): ?>

                    <?php

                    $picture_filename =
                        get_profile_picture_filename(
                            $request["profile_picture"] ?? ""
                        );

                    $first_letter = strtoupper(
                        substr(
                            $request["name"] ?? "U",
                            0,
                            1
                        )
                    );

                    $country_flag =
                        $request["country_flag"] ?? "🌍";

                    $country =
                        $request["country"] ?? "Unknown country";

                    $native_language =
                        $request["native_language"] ?? "Not specified";

                    $target_language =
                        $request["target_language"] ?? "Not specified";

                    $proficiency =
                        $request["proficiency"] ?? "Not specified";

                    $bio =
                        trim((string) ($request["bio"] ?? ""));

                    $hobbies =
                        trim((string) ($request["hobbies"] ?? ""));

                    ?>

                    <article class="request-card">

                        <div class="request-header">

                            <div class="avatar">

                                <?php if (!empty($picture_filename)): ?>

                                    <img
                                        src="uploads/profile_pictures/<?php echo e($picture_filename); ?>"
                                        alt="<?php echo e($request["name"]); ?>"
                                    >

                                <?php else: ?>

                                    <?php echo e($first_letter); ?>

                                <?php endif; ?>

                            </div>

                            <div>

                                <h2 class="person-name">
                                    <?php echo e($request["name"]); ?>
                                </h2>

                                <div class="person-country">

                                    <?php echo e($country_flag); ?>

                                    <?php echo e($country); ?>

                                    <?php if (!empty($request["age"])): ?>

                                        · <?php echo (int) $request["age"]; ?> years

                                    <?php endif; ?>

                                </div>

                                <div class="request-date">

                                    Request received:
                                    <?php echo e($request["created_at"]); ?>

                                </div>

                            </div>

                        </div>

                        <div class="details">

                            <div class="detail-row">

                                <span class="detail-label">
                                    Native:
                                </span>

                                <span class="detail-value">
                                    <?php echo e($native_language); ?>
                                </span>

                            </div>

                            <div class="detail-row">

                                <span class="detail-label">
                                    Learning:
                                </span>

                                <span class="detail-value">
                                    <?php echo e($target_language); ?>
                                </span>

                            </div>

                            <div class="detail-row">

                                <span class="detail-label">
                                    Level:
                                </span>

                                <span class="detail-value">
                                    <?php echo e($proficiency); ?>
                                </span>

                            </div>

                            <?php if (!empty($request["mbti"])): ?>

                                <div class="detail-row">

                                    <span class="detail-label">
                                        MBTI:
                                    </span>

                                    <span class="detail-value">
                                        <?php echo e($request["mbti"]); ?>
                                    </span>

                                </div>

                            <?php endif; ?>

                        </div>

                        <?php if (!empty($bio)): ?>

                            <div class="bio-box">

                                <div class="bio-title">
                                    About this person
                                </div>

                                <div class="bio-text">
                                    <?php echo nl2br(e($bio)); ?>
                                </div>

                            </div>

                        <?php endif; ?>

                        <?php if (!empty($hobbies)): ?>

                            <div class="hobbies">

                                <?php

                                $hobby_list = array_filter(
                                    array_map(
                                        "trim",
                                        explode(",", $hobbies)
                                    )
                                );

                                foreach ($hobby_list as $hobby):

                                ?>

                                    <span class="hobby-tag">

                                        <?php echo e($hobby); ?>

                                    </span>

                                <?php endforeach; ?>

                            </div>

                        <?php endif; ?>

                        <!-- Accept and Decline buttons -->

                        <div class="action-buttons">

                            <a
                                href="request_action.php?id=<?php echo (int) $request["request_id"]; ?>&action=accept"
                                class="action-button accept-button"
                                onclick="return confirm('Accept this connection request?');"
                            >
                                ✓ Accept
                            </a>

                            <a
                                href="request_action.php?id=<?php echo (int) $request["request_id"]; ?>&action=decline"
                                class="action-button decline-button"
                                onclick="return confirm('Decline this connection request?');"
                            >
                                ✕ Decline
                            </a>

                        </div>

                    </article>

                <?php endwhile; ?>

            </div>

        <?php else: ?>

            <section class="empty-state">

                <div class="empty-icon">
                    💌
                </div>

                <h2>No pending requests</h2>

                <p>
                    You don't have any new connection requests right now.
                    Explore language partners and start meeting new people.
                </p>

                <a href="partners.php" class="bottom-link">
                    Find Language Partners
                </a>

            </section>

        <?php endif; ?>

    </main>

</body>

</html>

<?php

$stmt->close();

?>
