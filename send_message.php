
<?php

/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: send_message.php
 * Purpose: Send Message module for the LinguaLink language-exchange application.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
session_start();

require_once "config/db.php";

// Check if the user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$current_user_id = (int) $_SESSION["user_id"];

// Get receiver ID
$receiver_id = isset($_POST["receiver_id"])
    ? (int) $_POST["receiver_id"]
    : 0;

// Accept either message_text or message
$message = trim(
    $_POST["message_text"]
    ?? $_POST["message"]
    ?? ""
);

// Validate receiver
if ($receiver_id <= 0 || $receiver_id === $current_user_id) {
    header("Location: connections.php");
    exit();
}

// Validate message
if ($message === "") {
    header(
        "Location: chat.php?user_id=" . $receiver_id
    );
    exit();
}

// Check whether the receiver exists
$user_sql = "
    SELECT id
    FROM users
    WHERE id = ?
    LIMIT 1
";

$user_stmt = $conn->prepare($user_sql);

if (!$user_stmt) {
    die("Unable to check receiver.");
}

$user_stmt->bind_param(
    "i",
    $receiver_id
);

$user_stmt->execute();

$user_result = $user_stmt->get_result();

if ($user_result->num_rows === 0) {
    $user_stmt->close();

    header("Location: connections.php");
    exit();
}

$user_stmt->close();

// Check accepted connection
$connection_sql = "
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

$connection_stmt = $conn->prepare($connection_sql);

if (!$connection_stmt) {
    die("Unable to check connection.");
}

$connection_stmt->bind_param(
    "iiii",
    $current_user_id,
    $receiver_id,
    $receiver_id,
    $current_user_id
);

$connection_stmt->execute();

$connection_result = $connection_stmt->get_result();

if ($connection_result->num_rows === 0) {
    $connection_stmt->close();

    header("Location: connections.php");
    exit();
}

$connection_stmt->close();

// Insert message
$insert_sql = "
    INSERT INTO messages
    (sender_id, receiver_id, message_text)
    VALUES (?, ?, ?)
";

$insert_stmt = $conn->prepare($insert_sql);

if (!$insert_stmt) {
    die("Unable to prepare message query.");
}

$insert_stmt->bind_param(
    "iis",
    $current_user_id,
    $receiver_id,
    $message
);

if (!$insert_stmt->execute()) {
    $insert_stmt->close();
    $conn->close();

    die("Unable to save message.");
}

// Get message ID
$message_id = $insert_stmt->insert_id;

$insert_stmt->close();

// Get sender name
$sender_sql = "
    SELECT name
    FROM users
    WHERE id = ?
    LIMIT 1
";

$sender_stmt = $conn->prepare($sender_sql);

$sender_name = "Someone";

if ($sender_stmt) {

    $sender_stmt->bind_param(
        "i",
        $current_user_id
    );

    $sender_stmt->execute();

    $sender_result = $sender_stmt->get_result();
    $sender = $sender_result->fetch_assoc();

    if ($sender) {
        $sender_name = $sender["name"];
    }

    $sender_stmt->close();
}

// Create notification
$notification_title =
    "New message from " . $sender_name;

$notification_message =
    "You received a new message from " . $sender_name . ".";

$notification_type = "message";

$notification_sql = "
    INSERT INTO notifications
    (
        user_id,
        type,
        title,
        message,
        related_id
    )
    VALUES (?, ?, ?, ?, ?)
";

$notification_stmt = $conn->prepare($notification_sql);

if ($notification_stmt) {

    $notification_stmt->bind_param(
        "isssi",
        $receiver_id,
        $notification_type,
        $notification_title,
        $notification_message,
        $message_id
    );

    $notification_stmt->execute();
    $notification_stmt->close();
}

$conn->close();

// Return to the same conversation
header(
    "Location: chat.php?user_id=" . $receiver_id
);

exit();

?>
