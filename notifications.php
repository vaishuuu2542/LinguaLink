
<?php
/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: notifications.php
 * Purpose: User notification listing and notification actions.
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
| Mark All Notifications As Read
|--------------------------------------------------------------------------
*/

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["mark_all_read"])
) {
    $mark_read_query = "
        UPDATE notifications
        SET is_read = 1
        WHERE user_id = ?
    ";

    $mark_read_stmt = $conn->prepare($mark_read_query);

    if ($mark_read_stmt) {
        $mark_read_stmt->bind_param("i", $user_id);
        $mark_read_stmt->execute();
    }

    header("Location: notifications.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| Mark One Notification As Read
|--------------------------------------------------------------------------
*/

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["mark_read"])
) {
    $notification_id = (int) $_POST["notification_id"];

    $mark_one_query = "
        UPDATE notifications
        SET is_read = 1
        WHERE id = ?
        AND user_id = ?
    ";

    $mark_one_stmt = $conn->prepare($mark_one_query);

    if ($mark_one_stmt) {
        $mark_one_stmt->bind_param(
            "ii",
            $notification_id,
            $user_id
        );

        $mark_one_stmt->execute();
    }

    header("Location: notifications.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| Delete One Notification
|--------------------------------------------------------------------------
*/

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["delete_notification"])
) {
    $notification_id = (int) $_POST["notification_id"];

    $delete_query = "
        DELETE FROM notifications
        WHERE id = ?
        AND user_id = ?
    ";

    $delete_stmt = $conn->prepare($delete_query);

    if ($delete_stmt) {
        $delete_stmt->bind_param(
            "ii",
            $notification_id,
            $user_id
        );

        $delete_stmt->execute();
    }

    header("Location: notifications.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| Get Notifications
|--------------------------------------------------------------------------
*/

$notifications = [];

$notification_query = "
    SELECT
        id,
        type,
        title,
        message,
        related_id,
        is_read,
        created_at
    FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC
";

$notification_stmt = $conn->prepare($notification_query);

if ($notification_stmt) {
    $notification_stmt->bind_param("i", $user_id);
    $notification_stmt->execute();

    $notification_result = $notification_stmt->get_result();

    while ($notification = $notification_result->fetch_assoc()) {
        $notifications[] = $notification;
    }
}

/*
|--------------------------------------------------------------------------
| Count Unread Notifications
|--------------------------------------------------------------------------
*/

$unread_count = 0;

$unread_query = "
    SELECT COUNT(*) AS total
    FROM notifications
    WHERE user_id = ?
    AND is_read = 0
";

$unread_stmt = $conn->prepare($unread_query);

if ($unread_stmt) {
    $unread_stmt->bind_param("i", $user_id);
    $unread_stmt->execute();

    $unread_result = $unread_stmt->get_result();
    $unread_data = $unread_result->fetch_assoc();

    $unread_count = (int) ($unread_data["total"] ?? 0);
}

/*
|--------------------------------------------------------------------------
| Notification Icons
|--------------------------------------------------------------------------
*/

function getNotificationIcon($type)
{
    switch ($type) {
        case "connection_request":
            return "🤝";

        case "connection_accepted":
            return "✅";

        case "message":
            return "💬";

        case "rating":
            return "⭐";

        case "achievement":
            return "🏆";

        default:
            return "🔔";
    }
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

    <title>Notifications | LinguaLink</title>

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
            max-width: 850px;
            margin: 35px auto;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 25px;
        }

        .page-header h1 {
            margin: 0;
            color: #3a2b60;
            font-size: 30px;
        }

        .unread-badge {
            display: inline-block;
            margin-top: 8px;
            padding: 6px 11px;
            border-radius: 20px;
            background: #eee7ff;
            color: #7654d8;
            font-size: 13px;
            font-weight: bold;
        }

        .mark-all-button {
            padding: 11px 16px;
            border: none;
            border-radius: 12px;
            background: #7654d8;
            color: #ffffff;
            cursor: pointer;
            font-size: 13px;
            font-weight: bold;

            transition:
                background 0.25s ease,
                transform 0.25s ease;
        }

        .mark-all-button:hover {
            background: #6242bd;
            transform: translateY(-2px);
        }

        .notification-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .notification-card {
            display: flex;
            align-items: flex-start;
            gap: 16px;
            padding: 20px;
            border: 1px solid #eee8ff;
            border-radius: 20px;
            background: #ffffff;
            box-shadow:
                0 7px 22px rgba(81, 57, 135, 0.05);

            transition:
                transform 0.25s ease,
                box-shadow 0.25s ease,
                border-color 0.25s ease;
        }

        .notification-card:hover {
            transform: translateY(-3px);
            border-color: #d4c6f7;
            box-shadow:
                0 12px 28px rgba(118, 84, 216, 0.12);
        }

        .notification-card.unread {
            border-left: 5px solid #7654d8;
            background: #fcfaff;
        }

        .notification-icon {
            display: flex;
            justify-content: center;
            align-items: center;
            min-width: 52px;
            width: 52px;
            height: 52px;
            border-radius: 16px;
            background: #f0eaff;
            font-size: 25px;
        }

        .notification-content {
            flex: 1;
            min-width: 0;
        }

        .notification-content h3 {
            margin: 0 0 7px;
            color: #3a2b60;
            font-size: 17px;
        }

        .notification-content p {
            margin: 0 0 10px;
            color: #777080;
            font-size: 14px;
            line-height: 1.5;
        }

        .notification-date {
            color: #9991a8;
            font-size: 12px;
        }

        .notification-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 8px;
        }

        .action-button {
            padding: 8px 10px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 12px;
            font-weight: bold;
        }

        .read-button {
            background: #eee7ff;
            color: #6542c2;
        }

        .delete-button {
            background: #ffe9ed;
            color: #b33c56;
        }

        .action-button:hover {
            opacity: 0.8;
        }

        .empty-state {
            padding: 60px 25px;
            border: 1px solid #eee8ff;
            border-radius: 22px;
            background: #ffffff;
            text-align: center;
            box-shadow:
                0 8px 25px rgba(81, 57, 135, 0.05);
        }

        .empty-icon {
            margin-bottom: 15px;
            font-size: 50px;
        }

        .empty-state h2 {
            margin: 0 0 10px;
            color: #3a2b60;
            font-size: 22px;
        }

        .empty-state p {
            margin: 0;
            color: #777080;
            font-size: 14px;
        }

        @media (max-width: 650px) {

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

            .page-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .page-header h1 {
                font-size: 26px;
            }

            .mark-all-button {
                width: 100%;
            }

            .notification-card {
                gap: 12px;
                padding: 15px;
            }

            .notification-icon {
                min-width: 43px;
                width: 43px;
                height: 43px;
                font-size: 21px;
            }

            .notification-content h3 {
                font-size: 15px;
            }

            .notification-content p {
                font-size: 13px;
            }

            .notification-actions {
                justify-content: flex-start;
                margin-top: 10px;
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

        <div class="page-header">

            <div>

                <h1>🔔 Notifications</h1>

                <span class="unread-badge">

                    <?php echo $unread_count; ?>

                    unread

                </span>

            </div>

            <?php if ($unread_count > 0): ?>

                <form method="POST">

                    <button
                        type="submit"
                        name="mark_all_read"
                        class="mark-all-button"
                    >
                        ✓ Mark All as Read
                    </button>

                </form>

            <?php endif; ?>

        </div>

        <?php if (count($notifications) > 0): ?>

            <section class="notification-list">

                <?php foreach ($notifications as $notification): ?>

                    <article
                        class="notification-card <?php echo ((int) $notification["is_read"] === 0) ? "unread" : ""; ?>"
                    >

                        <div class="notification-icon">

                            <?php
                            echo getNotificationIcon(
                                $notification["type"]
                            );
                            ?>

                        </div>

                        <div class="notification-content">

                            <h3>
                                <?php echo e($notification["title"]); ?>
                            </h3>

                            <p>
                                <?php echo e($notification["message"]); ?>
                            </p>

                            <div class="notification-date">

                                <?php
                                echo e(
                                    date(
                                        "d M Y, h:i A",
                                        strtotime(
                                            $notification["created_at"]
                                        )
                                    )
                                );
                                ?>

                            </div>

                            <div class="notification-actions">

                                <?php if ((int) $notification["is_read"] === 0): ?>

                                    <form method="POST">

                                        <input
                                            type="hidden"
                                            name="notification_id"
                                            value="<?php echo (int) $notification["id"]; ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="mark_read"
                                            class="action-button read-button"
                                        >
                                            ✓ Mark Read
                                        </button>

                                    </form>

                                <?php endif; ?>

                                <form method="POST">

                                    <input
                                        type="hidden"
                                        name="notification_id"
                                        value="<?php echo (int) $notification["id"]; ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="delete_notification"
                                        class="action-button delete-button"
                                    >
                                        🗑️ Delete
                                    </button>

                                </form>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </section>

        <?php else: ?>

            <section class="empty-state">

                <div class="empty-icon">
                    🔔
                </div>

                <h2>
                    No notifications yet
                </h2>

                <p>
                    Your connection requests, messages,
                    and other updates will appear here.
                </p>

            </section>

        <?php endif; ?>

    </main>

</body>

</html>
