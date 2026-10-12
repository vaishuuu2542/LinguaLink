
<?php
/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: chat_backup.php
 * Purpose: Chat Backup module for the LinguaLink language-exchange application.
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
$partner_id = isset($_GET["user_id"]) ? (int) $_GET["user_id"] : 0;

if ($partner_id <= 0 || $partner_id === $current_user_id) {
    header("Location: messages.php");
    exit();
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function getInitials($name) {
    $words = preg_split("/\s+/", trim($name));
    $initials = "";

    foreach ($words as $word) {
        if ($word !== "") {
            $initials .= strtoupper(substr($word, 0, 1));
        }
    }

    return substr($initials, 0, 2);
}

function getProfilePicture($picture) {
    if (empty($picture)) {
        return "";
    }

    $picture = basename(str_replace("\\", "/", $picture));
    return "uploads/profile_pictures/" . $picture;
}

/* Check accepted connection */
$sql = "
    SELECT id
    FROM connection_requests
    WHERE status = 'accepted'
    AND (
        (sender_id = ? AND receiver_id = ?)
        OR
        (sender_id = ? AND receiver_id = ?)
    )
    LIMIT 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param(
    "iiii",
    $current_user_id,
    $partner_id,
    $partner_id,
    $current_user_id
);
$stmt->execute();

if ($stmt->get_result()->num_rows === 0) {
    header("Location: messages.php");
    exit();
}

/* Partner information */
$sql = "
    SELECT
        id,
        name,
        profile_picture,
        native_language,
        target_language,
        is_online,
        last_seen
    FROM users
    WHERE id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $partner_id);
$stmt->execute();

$partner = $stmt->get_result()->fetch_assoc();

if (!$partner) {
    header("Location: messages.php");
    exit();
}

/* Update current user's activity */
$sql = "
    UPDATE users
    SET is_online = 1, last_seen = NOW()
    WHERE id = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $current_user_id);
$stmt->execute();

/* Mark text messages as read */
$sql = "
    UPDATE messages
    SET is_read = 1, read_at = NOW()
    WHERE sender_id = ?
    AND receiver_id = ?
    AND is_read = 0
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $partner_id, $current_user_id);
$stmt->execute();

/* Mark voice messages as read */
$sql = "
    UPDATE voice_messages
    SET is_read = 1, read_at = NOW()
    WHERE sender_id = ?
    AND receiver_id = ?
    AND is_read = 0
";

$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param("ii", $partner_id, $current_user_id);
    $stmt->execute();
}

/* Fetch text messages */
$all_messages = [];

$sql = "
    SELECT
        id,
        sender_id,
        receiver_id,
        message_text,
        sent_at,
        is_read,
        read_at
    FROM messages
    WHERE
        (sender_id = ? AND receiver_id = ?)
        OR
        (sender_id = ? AND receiver_id = ?)
    ORDER BY sent_at ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param(
    "iiii",
    $current_user_id,
    $partner_id,
    $partner_id,
    $current_user_id
);
$stmt->execute();

$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $row["type"] = "text";
    $row["sent_at"] = $row["sent_at"];
    $all_messages[] = $row;
}

/* Fetch voice messages */
$sql = "
    SELECT
        id,
        sender_id,
        receiver_id,
        audio_file,
        duration,
        is_read,
        created_at,
        read_at
    FROM voice_messages
    WHERE
        (sender_id = ? AND receiver_id = ?)
        OR
        (sender_id = ? AND receiver_id = ?)
    ORDER BY created_at ASC
";

$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param(
        "iiii",
        $current_user_id,
        $partner_id,
        $partner_id,
        $current_user_id
    );

    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $all_messages[] = [
            "type" => "voice",
            "id" => $row["id"],
            "sender_id" => $row["sender_id"],
            "receiver_id" => $row["receiver_id"],
            "audio_file" => $row["audio_file"],
            "duration" => $row["duration"],
            "is_read" => $row["is_read"],
            "read_at" => $row["read_at"],
            "sent_at" => $row["created_at"]
        ];
    }
}

/* Sort all messages chronologically */
usort($all_messages, function ($a, $b) {
    return strtotime($a["sent_at"]) - strtotime($b["sent_at"]);
});

/* Display variables */
$partner_name = $partner["name"];
$partner_initials = getInitials($partner_name);
$partner_picture = getProfilePicture($partner["profile_picture"]);

$partner_is_online = false;

if (!empty($partner["last_seen"])) {
    $partner_is_online =
        strtotime($partner["last_seen"]) >= time() - 120;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        Chat with <?php echo e($partner_name); ?> | LinguaLink
    </title>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600&display=swap');

        :root {
            --plum: #6d4ac0;
            --deep-plum: #493080;
            --lavender: #eee7ff;
            --soft-lavender: #f8f5ff;
            --blush: #ffe8f1;
            --cream: #fffdfd;
            --text: #30263f;
            --muted: #9a91aa;
            --border: #eee8f6;
            --green: #4bc98a;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "DM Sans", Arial, sans-serif;
            color: var(--text);
            background:
                radial-gradient(
                    circle at 10% 10%,
                    #eadfff 0,
                    transparent 32%
                ),
                radial-gradient(
                    circle at 90% 90%,
                    #ffe8f1 0,
                    transparent 30%
                ),
                #f7f4fc;
        }

        button,
        textarea {
            font: inherit;
        }

        button,
        a {
            -webkit-tap-highlight-color: transparent;
        }

        .page {
            min-height: 100vh;
            padding: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .chat-card {
            width: 100%;
            max-width: 1020px;
            height: min(760px, calc(100vh - 48px));
            min-height: 470px;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            background: rgba(255, 255, 255, .92);
            border: 1px solid rgba(255, 255, 255, .9);
            border-radius: 30px;
            box-shadow:
                0 24px 70px rgba(80, 54, 130, .14),
                0 4px 15px rgba(80, 54, 130, .04);
            backdrop-filter: blur(18px);
        }

        /* Header */

        .chat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 20px 24px;
            background:
                linear-gradient(120deg, #fffaff, #f5f0ff);
            border-bottom: 1px solid var(--border);
        }

        .partner-info {
            display: flex;
            align-items: center;
            gap: 13px;
            min-width: 0;
        }

        .avatar-wrap {
            position: relative;
            flex-shrink: 0;
        }

        .partner-avatar,
        .avatar-fallback {
            width: 52px;
            height: 52px;
            border-radius: 18px;
            object-fit: cover;
        }

        .partner-avatar {
            display: block;
        }

        .avatar-fallback {
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #d9c5ff, #f8cde1);
            color: var(--deep-plum);
            font-size: 15px;
            font-weight: 700;
        }

        .online-badge {
            position: absolute;
            right: -3px;
            bottom: -3px;
            width: 15px;
            height: 15px;
            border: 3px solid white;
            border-radius: 50%;
            background: var(--green);
        }

        .partner-name {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            letter-spacing: -.3px;
        }

        .partner-status {
            display: flex;
            align-items: center;
            gap: 5px;
            margin-top: 5px;
            color: var(--muted);
            font-size: 11px;
        }

        .status-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #b7afc4;
        }

        .status-dot.online {
            background: var(--green);
            box-shadow: 0 0 0 4px #e3f8ed;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .header-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 38px;
            height: 38px;
            padding: 0 12px;
            border: 1px solid #e6ddf4;
            border-radius: 12px;
            background: white;
            color: var(--deep-plum);
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: .2s ease;
        }

        .header-button:hover {
            transform: translateY(-2px);
            background: var(--lavender);
        }

        /* Language exchange strip */

        .language-bar {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
            gap: 9px;
            padding: 10px 18px;
            background: #fff;
            border-bottom: 1px solid var(--border);
            color: var(--muted);
            font-size: 10px;
        }

        .language-tag {
            padding: 6px 10px;
            border-radius: 100px;
            background: var(--soft-lavender);
            border: 1px solid #e9defb;
            color: var(--deep-plum);
            font-size: 10px;
            font-weight: 700;
        }

        .exchange-icon {
            color: #c09ac0;
            font-size: 13px;
        }

        /* Message section */

        .messages-area {
            flex: 1;
            min-height: 0;
            overflow-y: auto;
            padding: 24px clamp(15px, 5vw, 65px);
            background:
                radial-gradient(
                    circle at 85% 15%,
                    rgba(232, 218, 255, .38),
                    transparent 25%
                ),
                #fcfaff;
            scroll-behavior: smooth;
        }

        .messages-area::-webkit-scrollbar {
            width: 5px;
        }

        .messages-area::-webkit-scrollbar-thumb {
            border-radius: 20px;
            background: #d9cbed;
        }

        .message-row {
            display: flex;
            width: 100%;
            margin-bottom: 13px;
            animation: messageAppear .25s ease both;
        }

        @keyframes messageAppear {
            from {
                opacity: 0;
                transform: translateY(5px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .message-row.received {
            justify-content: flex-start;
        }

        .message-row.sent {
            justify-content: flex-end;
        }

        .message-content {
            display: flex;
            flex-direction: column;
            max-width: min(68%, 460px);
        }

        .message-row.sent .message-content {
            align-items: flex-end;
        }

        .message-row.received .message-content {
            align-items: flex-start;
        }

        /* Compact modern message bubbles */

        .message-bubble {
            display: inline-block;
            width: fit-content;
            max-width: 100%;
            padding: 11px 14px;
            border-radius: 18px;
            font-size: 13px;
            font-weight: 500;
            line-height: 1.55;
            overflow-wrap: anywhere;
            word-break: break-word;
            white-space: normal;
            transition: transform .18s ease;
        }

        .message-bubble:hover {
            transform: translateY(-1px);
        }

        .message-row.received .message-bubble {
            color: #4b4059;
            background: #fff;
            border: 1px solid #eee8f7;
            border-bottom-left-radius: 5px;
            box-shadow: 0 3px 12px rgba(83, 58, 125, .035);
        }

        .message-row.sent .message-bubble {
            color: #fff;
            background: linear-gradient(135deg, #8260d1, #6845b3);
            border-bottom-right-radius: 5px;
            box-shadow: 0 5px 14px rgba(109, 74, 192, .18);
        }

        .message-meta {
            display: flex;
            align-items: center;
            gap: 5px;
            margin-top: 5px;
            padding: 0 4px;
            color: #aaa0ba;
            font-size: 9px;
        }

        .message-row.sent .message-meta {
            justify-content: flex-end;
        }

        .read-receipt {
            color: #5e9fe6;
            font-size: 11px;
            font-weight: 700;
        }

        .read-receipt.unread {
            color: #b5a9c5;
        }

        /* Voice bubbles */

        .voice-bubble {
            display: flex;
            align-items: center;
            gap: 10px;
            max-width: 100%;
            padding: 10px 13px;
            border: 1px solid #eee8f7;
            border-radius: 18px;
            border-bottom-left-radius: 5px;
            background: white;
            box-shadow: 0 3px 12px rgba(83, 58, 125, .035);
        }

        .message-row.sent .voice-bubble {
            border-color: transparent;
            border-bottom-left-radius: 18px;
            border-bottom-right-radius: 5px;
            background: linear-gradient(135deg, #8260d1, #6845b3);
        }

        .voice-bubble audio {
            width: 210px;
            max-width: 100%;
            height: 32px;
        }

        .voice-duration {
            color: #968aa6;
            font-size: 10px;
            white-space: nowrap;
        }

        .message-row.sent .voice-duration {
            color: #eee7ff;
        }

        .empty-messages {
            padding: 55px 20px;
            text-align: center;
            color: var(--muted);
            font-size: 12px;
        }

        /* Composer */

        .composer {
            padding: 14px 18px 16px;
            background: white;
            border-top: 1px solid var(--border);
        }

        .composer-form {
            display: flex;
            align-items: flex-end;
            gap: 9px;
        }

        .message-input {
            flex: 1;
            min-width: 0;
            min-height: 43px;
            max-height: 105px;
            resize: none;
            overflow-y: auto;
            padding: 12px 15px;
            border: 1px solid #e5dcef;
            border-radius: 15px;
            outline: none;
            background: #fbf9ff;
            color: var(--text);
            font-size: 12px;
            line-height: 1.5;
            transition: .2s ease;
        }

        .message-input:focus {
            border-color: #a58adf;
            background: #fff;
            box-shadow: 0 0 0 4px #f0e9ff;
        }

        .composer-button,
        .send-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            cursor: pointer;
            transition: .2s ease;
        }

        .composer-button {
            width: 41px;
            height: 41px;
            border: 1px solid #e7ddf5;
            border-radius: 13px;
            background: #f7f2ff;
            color: var(--deep-plum);
            font-size: 17px;
        }

        .composer-button:hover {
            transform: translateY(-2px) rotate(-4deg);
            background: var(--lavender);
        }

        .send-button {
            width: 43px;
            height: 43px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, #9572df, #6845b3);
            color: white;
            font-size: 17px;
            box-shadow: 0 6px 15px rgba(109, 74, 192, .22);
        }

        .send-button:hover {
            transform: translateY(-2px) scale(1.03);
            box-shadow: 0 9px 20px rgba(109, 74, 192, .3);
        }

        .composer-tools {
            display: flex;
            align-items: center;
            gap: 7px;
            margin-top: 9px;
        }

        .tool-button {
            padding: 6px 10px;
            border: 1px solid #eee5f8;
            border-radius: 9px;
            background: #fffaff;
            color: #88769e;
            cursor: pointer;
            font-size: 10px;
            transition: .2s ease;
        }

        .tool-button:hover {
            background: var(--blush);
            border-color: #f3d5e3;
            color: #79516b;
        }

        /* Emoji panel */

        .emoji-panel {
            display: none;
            grid-template-columns: repeat(8, 1fr);
            gap: 5px;
            margin-bottom: 10px;
            padding: 10px;
            border: 1px solid #eee5f8;
            border-radius: 15px;
            background: #fff;
            box-shadow: 0 8px 25px rgba(80, 54, 130, .08);
        }

        .emoji-panel button {
            padding: 7px 3px;
            border: none;
            border-radius: 9px;
            background: transparent;
            cursor: pointer;
            font-size: 17px;
            transition: .15s ease;
        }

        .emoji-panel button:hover {
            background: var(--lavender);
            transform: scale(1.15);
        }

        .typing-indicator {
            display: none;
            margin: 0 0 8px 5px;
            color: #aaa0b9;
            font-size: 10px;
        }

        /* Mobile */

        @media (max-width: 700px) {
            .page {
                padding: 0;
            }

            .chat-card {
                width: 100%;
                height: 100vh;
                min-height: 100vh;
                border: none;
                border-radius: 0;
            }

            .chat-header {
                padding: 15px;
            }

            .partner-avatar,
            .avatar-fallback {
                width: 45px;
                height: 45px;
                border-radius: 15px;
            }

            .partner-name {
                font-size: 14px;
            }

            .header-button {
                min-width: 34px;
                height: 34px;
                padding: 0 9px;
                font-size: 10px;
            }

            .messages-area {
                padding: 17px 11px;
            }

            .message-content {
                max-width: 82%;
            }

            .message-bubble {
                padding: 9px 12px;
                font-size: 12px;
                line-height: 1.5;
            }

            .voice-bubble audio {
                width: 155px;
            }

            .composer {
                padding: 10px;
            }

            .composer-button {
                width: 38px;
                height: 38px;
            }

            .send-button {
                width: 40px;
                height: 40px;
            }

            .message-input {
                min-height: 40px;
                padding: 10px 12px;
            }

            .emoji-panel {
                grid-template-columns: repeat(8, 1fr);
            }
        }

        @media (max-width: 390px) {
            .message-content {
                max-width: 88%;
            }

            .message-bubble {
                font-size: 11.5px;
            }

            .voice-bubble audio {
                width: 125px;
            }

            .language-bar {
                font-size: 9px;
            }
        }
    </style>
</head>

<body>

<div class="page">

    <main class="chat-card">

        <!-- Header -->
        <header class="chat-header">

            <div class="partner-info">

                <div class="avatar-wrap">

                    <?php if (!empty($partner_picture)): ?>

                        <img
                            src="<?php echo e($partner_picture); ?>"
                            alt="<?php echo e($partner_name); ?>"
                            class="partner-avatar"
                        >

                    <?php else: ?>

                        <div class="avatar-fallback">
                            <?php echo e($partner_initials); ?>
                        </div>

                    <?php endif; ?>

                    <?php if ($partner_is_online): ?>
                        <span class="online-badge"></span>
                    <?php endif; ?>

                </div>

                <div>

                    <h1 class="partner-name">
                        <?php echo e($partner_name); ?>
                    </h1>

                    <div class="partner-status" id="partnerStatus">

                        <span
                            class="status-dot <?php echo $partner_is_online ? 'online' : ''; ?>"
                        ></span>

                        <span id="statusText">
                            <?php echo $partner_is_online ? "Online now" : "Offline"; ?>
                        </span>

                    </div>

                </div>

            </div>

            <div class="header-actions">

                <a
                    href="messages.php"
                    class="header-button"
                    title="Back to messages"
                >
                    ← Back
                </a>

            </div>

        </header>

        <!-- Language exchange -->
        <div class="language-bar">

            <span>Learning together</span>

            <span class="language-tag">
                <?php echo e($partner["native_language"]); ?>
            </span>

            <span class="exchange-icon">↔</span>

            <span class="language-tag">
                <?php echo e($partner["target_language"]); ?>
            </span>

        </div>

        <!-- Messages -->
        <section
            class="messages-area"
            id="messagesArea"
            aria-label="Chat messages"
        >

            <?php if (empty($all_messages)): ?>

                <div class="empty-messages">
                    ✨ Start your language exchange journey.
                </div>

            <?php else: ?>

                <?php foreach ($all_messages as $message): ?>

                    <?php
                    $is_sent =
                        (int) $message["sender_id"] === $current_user_id;

                    $row_class = $is_sent ? "sent" : "received";

                    $message_time = date(
                        "g:i A",
                        strtotime($message["sent_at"])
                    );
                    ?>

                    <div class="message-row <?php echo $row_class; ?>">

                        <div class="message-content">

                            <?php if ($message["type"] === "text"): ?>

                                <div class="message-bubble">
                                    <?php
                                    echo nl2br(
                                        e($message["message_text"])
                                    );
                                    ?>
                                </div>

                            <?php elseif ($message["type"] === "voice"): ?>

                                <?php
                                $audio_file = basename(
                                    str_replace(
                                        "\\",
                                        "/",
                                        $message["audio_file"]
                                    )
                                );

                                $audio_path =
                                    "uploads/voice_messages/" . $audio_file;
                                ?>

                                <div class="voice-bubble">

                                    <audio controls preload="metadata">
                                        <source
                                            src="<?php echo e($audio_path); ?>"
                                            type="audio/webm"
                                        >
                                        Your browser does not support audio.
                                    </audio>

                                    <?php if (!empty($message["duration"])): ?>

                                        <span class="voice-duration">
                                            <?php
                                            echo e($message["duration"]);
                                            ?>s
                                        </span>

                                    <?php endif; ?>

                                </div>

                            <?php endif; ?>

                            <div class="message-meta">

                                <span>
                                    <?php echo e($message_time); ?>
                                </span>

                                <?php if ($is_sent): ?>

                                    <?php if ((int) $message["is_read"] === 1): ?>

                                        <span class="read-receipt">
                                            ✓✓
                                        </span>

                                    <?php else: ?>

                                        <span class="read-receipt unread">
                                            ✓
                                        </span>

                                    <?php endif; ?>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

            <div
                id="typingIndicator"
                class="typing-indicator"
            >
                You are typing...
            </div>

        </section>

        <!-- Composer -->
        <footer class="composer">

            <!-- Emoji panel -->
            <div
                id="emojiPanel"
                class="emoji-panel"
            >
                <button type="button" onclick="addEmoji('😊')">😊</button>
                <button type="button" onclick="addEmoji('😂')">😂</button>
                <button type="button" onclick="addEmoji('🥰')">🥰</button>
                <button type="button" onclick="addEmoji('❤️')">❤️</button>
                <button type="button" onclick="addEmoji('😭')">😭</button>
                <button type="button" onclick="addEmoji('😅')">😅</button>
                <button type="button" onclick="addEmoji('👍')">👍</button>
                <button type="button" onclick="addEmoji('✨')">✨</button>
                <button type="button" onclick="addEmoji('🌸')">🌸</button>
                <button type="button" onclick="addEmoji('🥺')">🥺</button>
                <button type="button" onclick="addEmoji('😎')">😎</button>
                <button type="button" onclick="addEmoji('🤍')">🤍</button>
                <button type="button" onclick="addEmoji('🙏')">🙏</button>
                <button type="button" onclick="addEmoji('🎉')">🎉</button>
                <button type="button" onclick="addEmoji('🌍')">🌍</button>
                <button type="button" onclick="addEmoji('☕')">☕</button>
            </div>

            <form
                class="composer-form"
                action="send_message.php"
                method="POST"
            >

                <input
                    type="hidden"
                    name="receiver_id"
                    value="<?php echo $partner_id; ?>"
                >

                <button
                    type="button"
                    class="composer-button"
                    onclick="toggleEmojiPanel()"
                    title="Choose emoji"
                >
                    😊
                </button>

                <textarea
                    name="message_text"
                    id="messageInput"
                    class="message-input"
                    placeholder="Write something lovely..."
                    rows="1"
                    required
                ></textarea>

                <button
                    type="submit"
                    class="send-button"
                    title="Send message"
                >
                    ➤
                </button>

            </form>

            <div class="composer-tools">

                <button
                    type="button"
                    class="tool-button"
                    onclick="translateMessage()"
                >
                    🌐 Translate
                </button>

                <button
                    type="button"
                    class="tool-button"
                    onclick="showVoiceMessageNotice()"
                >
                    🎙 Voice message
                </button>

            </div>

        </footer>

    </main>

</div>

<script>
    const messagesArea =
        document.getElementById("messagesArea");

    const messageInput =
        document.getElementById("messageInput");

    const typingIndicator =
        document.getElementById("typingIndicator");

    /* Scroll to latest message */
    window.addEventListener("load", function () {
        messagesArea.scrollTop = messagesArea.scrollHeight;
    });

    /* Compact auto-growing textarea */
    messageInput.addEventListener("input", function () {

        this.style.height = "43px";

        this.style.height =
            Math.min(this.scrollHeight, 105) + "px";

        typingIndicator.style.display =
            this.value.trim() !== "" ? "block" : "none";

    });

    /* Submit with Ctrl + Enter */
    messageInput.addEventListener("keydown", function (event) {

        if (event.key === "Enter" && event.ctrlKey) {
            event.preventDefault();

            this.form.requestSubmit();
        }

    });

    /* Emoji panel */
    function toggleEmojiPanel() {

        const panel =
            document.getElementById("emojiPanel");

        panel.style.display =
            panel.style.display === "grid" ? "none" : "grid";

    }

    /* Add emoji */
    function addEmoji(emoji) {

        const start = messageInput.selectionStart;
        const end = messageInput.selectionEnd;

        messageInput.value =
            messageInput.value.substring(0, start) +
            emoji +
            messageInput.value.substring(end);

        messageInput.selectionStart =
            messageInput.selectionEnd =
            start + emoji.length;

        messageInput.focus();

        messageInput.dispatchEvent(new Event("input"));

    }

    /* Google Translate */
    function translateMessage() {

        const text = messageInput.value.trim();

        if (text === "") {
            alert("Write a message first.");
            return;
        }

        const translationUrl =
            "https://translate.google.com/?sl=auto&tl=en&text=" +
            encodeURIComponent(text) +
            "&op=translate";

        window.open(translationUrl, "_blank");

    }

    /* Voice feature notice */
    function showVoiceMessageNotice() {

        alert(
            "Keep your existing voice-recording feature connected here. " +
            "This button does not replace your recording system."
        );

    }
</script>

</body>
</html>
