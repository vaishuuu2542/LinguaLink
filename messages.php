
<?php

/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: messages.php
 * Purpose: Messaging interface and message management workflow.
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

$sql = "
    SELECT
        u.id AS partner_id,
        u.name AS partner_name,
        u.profile_picture,
        u.native_language,
        u.target_language,
        latest.message_text AS latest_message,
        latest.sent_at AS latest_message_time

    FROM users u

    INNER JOIN (
        SELECT
            CASE
                WHEN sender_id = ? THEN receiver_id
                ELSE sender_id
            END AS partner_id

        FROM connection_requests

        WHERE status = 'accepted'
        AND (sender_id = ? OR receiver_id = ?)

        GROUP BY
            CASE
                WHEN sender_id = ? THEN receiver_id
                ELSE sender_id
            END
    ) AS connections

        ON u.id = connections.partner_id

    LEFT JOIN (
        SELECT
            m1.sender_id,
            m1.receiver_id,
            m1.message_text,
            m1.sent_at

        FROM messages m1

        INNER JOIN (
            SELECT
                LEAST(sender_id, receiver_id) AS user_one,
                GREATEST(sender_id, receiver_id) AS user_two,
                MAX(id) AS latest_id

            FROM messages

            GROUP BY
                LEAST(sender_id, receiver_id),
                GREATEST(sender_id, receiver_id)
        ) AS latest

            ON m1.id = latest.latest_id

    ) AS latest

        ON (
            (latest.sender_id = ? AND latest.receiver_id = u.id)
            OR
            (latest.sender_id = u.id AND latest.receiver_id = ?)
        )

    ORDER BY latest.sent_at DESC, u.name ASC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database query preparation failed.");
}

$stmt->bind_param(
    "iiiiii",
    $current_user_id,
    $current_user_id,
    $current_user_id,
    $current_user_id,
    $current_user_id,
    $current_user_id
);

$stmt->execute();

$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Messages | LinguaLink</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Segoe UI", Arial, sans-serif;

            background:
                radial-gradient(
                    circle at 10% 10%,
                    rgba(188, 168, 255, 0.28),
                    transparent 30%
                ),
                radial-gradient(
                    circle at 90% 85%,
                    rgba(216, 197, 255, 0.35),
                    transparent 32%
                ),
                #f6f3ff;

            color: #30264f;
        }

        a {
            -webkit-tap-highlight-color: transparent;
        }

        .page {
            width: min(1080px, 94%);
            margin: 0 auto;
            padding: 42px 0;
        }

        .messages-container {
            overflow: hidden;
            background: rgba(255, 255, 255, 0.96);
            border: 1px solid rgba(221, 211, 247, 0.9);
            border-radius: 30px;

            box-shadow:
                0 24px 70px rgba(79, 53, 135, 0.12),
                0 4px 15px rgba(79, 53, 135, 0.04);
        }

        /* HEADER */

        .header {
            position: relative;
            overflow: hidden;
            padding: 36px 42px 40px;

            background:
                linear-gradient(
                    135deg,
                    #30235e 0%,
                    #5540a1 48%,
                    #8265d2 100%
                );

            color: white;
        }

        .header::before {
            content: "";
            position: absolute;
            width: 260px;
            height: 260px;
            top: -155px;
            right: -55px;

            border: 1px solid rgba(255, 255, 255, 0.16);
            border-radius: 50%;

            box-shadow:
                0 0 0 35px rgba(255, 255, 255, 0.035),
                0 0 0 70px rgba(255, 255, 255, 0.025);
        }

        .header::after {
            content: "";
            position: absolute;
            width: 130px;
            height: 130px;
            bottom: -100px;
            left: 45%;

            border-radius: 50%;
            background: rgba(255, 255, 255, 0.07);
        }

        .back-link {
            position: relative;
            z-index: 1;

            display: inline-flex;
            align-items: center;
            gap: 7px;

            margin-bottom: 28px;

            color: #e9e3ff;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;

            transition:
                color 0.2s ease,
                transform 0.2s ease;
        }

        .back-link:hover {
            color: white;
            transform: translateX(-3px);
        }

        .header h1 {
            position: relative;
            z-index: 1;

            margin: 0 0 10px;

            font-size: clamp(28px, 4vw, 38px);
            font-weight: 800;
            letter-spacing: -1px;
            line-height: 1.15;
        }

        .header p {
            position: relative;
            z-index: 1;

            max-width: 500px;
            margin: 0;

            color: #dcd5fa;
            font-size: 14px;
            line-height: 1.7;
        }

        /* CONVERSATION LIST */

        .conversation-list {
            padding: 12px 38px 28px;
        }

        .conversation {
            position: relative;

            display: flex;
            align-items: center;
            gap: 19px;

            padding: 23px 16px;

            border-bottom: 1px solid #eeeaf8;
            border-radius: 18px;

            transition:
                background 0.25s ease,
                transform 0.25s ease,
                box-shadow 0.25s ease;
        }

        .conversation:last-child {
            border-bottom: none;
        }

        .conversation:hover {
            background: #fbf9ff;
            transform: translateY(-2px);

            box-shadow:
                0 8px 25px rgba(101, 76, 163, 0.06);
        }

        /* AVATAR */

        .avatar {
            position: relative;

            width: 66px;
            height: 66px;
            flex: 0 0 66px;

            object-fit: cover;

            border: 3px solid #ffffff;
            border-radius: 50%;

            background:
                linear-gradient(
                    135deg,
                    #e4dcff,
                    #b8a4f2
                );

            box-shadow:
                0 0 0 2px #e8e0fb,
                0 6px 16px rgba(100, 72, 163, 0.12);

            color: #5a4097;
            display: flex;
            align-items: center;
            justify-content: center;

            font-size: 23px;
            font-weight: 800;
            text-transform: uppercase;
        }

        /* DECORATIVE STATUS DOT */

        .conversation::before {
            content: "";

            position: absolute;
            top: 25px;
            left: 68px;

            width: 11px;
            height: 11px;

            border: 2px solid white;
            border-radius: 50%;
            background: #bdb5d4;

            z-index: 2;
        }

        .conversation:hover::before {
            background: #9bdfbd;
        }

        /* PARTNER DETAILS */

        .partner-details {
            flex: 1;
            min-width: 0;
        }

        .partner-name {
            margin: 0 0 8px;

            overflow: hidden;

            color: #30264f;
            font-size: 18px;
            font-weight: 800;
            letter-spacing: -0.3px;

            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .language-info {
            display: inline-flex;
            align-items: center;
            gap: 7px;

            margin: 0 0 11px;
            padding: 6px 11px;

            border: 1px solid #e6ddfa;
            border-radius: 20px;

            background: #f4efff;
            color: #7658c2;

            font-size: 11px;
            font-weight: 700;
        }

        .latest-message {
            max-width: 590px;
            margin: 0;

            overflow: hidden;

            color: #817995;
            font-size: 13px;
            line-height: 1.6;

            overflow-wrap: anywhere;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .message-time {
            margin: 7px 0 0;

            color: #b0a8c3;
            font-size: 11px;
            font-weight: 500;
        }

        /* OPEN CHAT BUTTON */

        .open-chat {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;

            flex-shrink: 0;

            padding: 12px 19px;

            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 13px;

            background:
                linear-gradient(
                    135deg,
                    #8061d4,
                    #6047b5
                );

            color: white;
            text-decoration: none;

            font-size: 12px;
            font-weight: 800;
            white-space: nowrap;

            box-shadow:
                0 5px 14px rgba(100, 72, 181, 0.20);

            transition:
                transform 0.22s ease,
                box-shadow 0.22s ease,
                background 0.22s ease;
        }

        .open-chat::after {
            content: "→";
            font-size: 15px;

            transition: transform 0.2s ease;
        }

        .open-chat:hover {
            background:
                linear-gradient(
                    135deg,
                    #9275e5,
                    #7054c8
                );

            box-shadow:
                0 8px 20px rgba(100, 72, 181, 0.30);

            transform: translateY(-3px);
        }

        .open-chat:hover::after {
            transform: translateX(3px);
        }

        .open-chat:active {
            transform: translateY(0);
        }

        /* EMPTY STATE */

        .empty-state {
            padding: 90px 25px;

            color: #837998;
            font-size: 14px;
            line-height: 2;
            text-align: center;
        }

        .empty-state::before {
            content: "💬";

            display: block;
            margin-bottom: 15px;

            font-size: 42px;
        }

        .connections-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;

            margin-top: 22px;
            padding: 13px 23px;

            border-radius: 12px;

            background:
                linear-gradient(
                    135deg,
                    #8061d4,
                    #6047b5
                );

            color: white;
            text-decoration: none;

            font-size: 13px;
            font-weight: 800;

            box-shadow:
                0 5px 14px rgba(100, 72, 181, 0.18);

            transition:
                transform 0.2s ease,
                box-shadow 0.2s ease;
        }

        .connections-link:hover {
            box-shadow:
                0 8px 20px rgba(100, 72, 181, 0.28);

            transform: translateY(-2px);
        }

        /* TABLET */

        @media (max-width: 800px) {

            .page {
                width: 96%;
                padding: 25px 0;
            }

            .conversation-list {
                padding: 10px 25px 25px;
            }

            .conversation {
                gap: 15px;
                padding: 21px 10px;
            }

            .avatar {
                width: 58px;
                height: 58px;
                flex-basis: 58px;
                font-size: 21px;
            }

            .conversation::before {
                left: 60px;
                top: 23px;
            }

            .open-chat {
                padding: 11px 14px;
            }

        }

        /* MOBILE */

        @media (max-width: 600px) {

            .page {
                width: 100%;
                padding: 0;
            }

            .messages-container {
                min-height: 100vh;
                border: none;
                border-radius: 0;
            }

            .header {
                padding: 28px 24px 32px;
                border-radius: 0;
            }

            .header h1 {
                font-size: 29px;
            }

            .header p {
                font-size: 13px;
            }

            .conversation-list {
                padding: 8px 18px 20px;
            }

            .conversation {
                align-items: flex-start;
                flex-wrap: wrap;

                gap: 13px;
                padding: 22px 5px;
            }

            .avatar {
                width: 53px;
                height: 53px;
                flex-basis: 53px;
                font-size: 20px;
            }

            .conversation::before {
                top: 24px;
                left: 50px;

                width: 10px;
                height: 10px;
            }

            .partner-details {
                flex: 1;
                min-width: calc(100% - 70px);
            }

            .partner-name {
                margin-bottom: 7px;
                font-size: 16px;
            }

            .language-info {
                margin-bottom: 9px;
                font-size: 10px;
            }

            .latest-message {
                max-width: 100%;
                font-size: 12px;
            }

            .message-time {
                font-size: 10px;
            }

            .open-chat {
                width: 100%;
                margin-top: 3px;
                padding: 13px;
                font-size: 12px;
            }

        }

        /* SMALL MOBILE */

        @media (max-width: 380px) {

            .header {
                padding: 25px 19px 30px;
            }

            .conversation-list {
                padding: 8px 14px 18px;
            }

            .conversation {
                gap: 11px;
            }

            .avatar {
                width: 48px;
                height: 48px;
                flex-basis: 48px;
                font-size: 18px;
            }

            .conversation::before {
                left: 45px;
                top: 23px;
            }

            .partner-details {
                min-width: calc(100% - 62px);
            }

        }

    </style>

</head>

<body>

    <div class="page">

        <div class="messages-container">

            <div class="header">

                <a
                    href="dashboard.php"
                    class="back-link"
                >
                    ← Back to Dashboard
                </a>

                <h1>Messages</h1>

                <p>
                    Continue your language exchange conversations.
                </p>

            </div>

            <div class="conversation-list">

                <?php if ($result->num_rows > 0): ?>

                    <?php while ($row = $result->fetch_assoc()): ?>

                        <?php

                        $picture_filename = basename(
                            str_replace(
                                "\\",
                                "/",
                                (string) (
                                    $row["profile_picture"] ?? ""
                                )
                            )
                        );

                        $partner_name = $row["partner_name"];

                        $partner_initial = strtoupper(
                            substr($partner_name, 0, 1)
                        );

                        ?>

                        <div class="conversation">

                            <?php if (!empty($picture_filename)): ?>

                                <img
                                    src="uploads/profile_pictures/<?php
                                    echo htmlspecialchars(
                                        $picture_filename,
                                        ENT_QUOTES,
                                        "UTF-8"
                                    );
                                    ?>"
                                    alt="<?php
                                    echo htmlspecialchars(
                                        $partner_name,
                                        ENT_QUOTES,
                                        "UTF-8"
                                    );
                                    ?>"
                                    class="avatar"
                                >

                            <?php else: ?>

                                <div class="avatar">

                                    <?php
                                    echo htmlspecialchars(
                                        $partner_initial,
                                        ENT_QUOTES,
                                        "UTF-8"
                                    );
                                    ?>

                                </div>

                            <?php endif; ?>

                            <div class="partner-details">

                                <h2 class="partner-name">

                                    <?php
                                    echo htmlspecialchars(
                                        $partner_name,
                                        ENT_QUOTES,
                                        "UTF-8"
                                    );
                                    ?>

                                </h2>

                                <p class="language-info">

                                    <?php
                                    echo htmlspecialchars(
                                        $row["native_language"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    );
                                    ?>

                                    →

                                    <?php
                                    echo htmlspecialchars(
                                        $row["target_language"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    );
                                    ?>

                                </p>

                                <?php if ($row["latest_message"] !== null): ?>

                                    <p class="latest-message">

                                        <?php
                                        echo htmlspecialchars(
                                            $row["latest_message"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        );
                                        ?>

                                    </p>

                                    <p class="message-time">

                                        <?php
                                        echo htmlspecialchars(
                                            $row["latest_message_time"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        );
                                        ?>

                                    </p>

                                <?php else: ?>

                                    <p class="latest-message">
                                        No messages yet.
                                        Start a conversation!
                                    </p>

                                <?php endif; ?>

                            </div>

                            <a
                                href="chat.php?user_id=<?php
                                echo (int) $row["partner_id"];
                                ?>"
                                class="open-chat"
                            >
                                Open Chat
                            </a>

                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <div class="empty-state">

                        You don't have any accepted connections yet.

                        <br>

                        Connect with language exchange partners
                        to start chatting.

                        <br>

                        <a
                            href="connections.php"
                            class="connections-link"
                        >
                            View My Connections
                        </a>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>

</body>

</html>

<?php

$stmt->close();
$conn->close();

?>
