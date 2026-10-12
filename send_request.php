
<?php

/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: send_request.php
 * Purpose: Send Request module for the LinguaLink language-exchange application.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
session_start();

require_once "config/db.php";

// Make sure the user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php?message=Please log in first.");
    exit();
}

$sender_id = (int) $_SESSION["user_id"];

$receiver_id = (int) ($_GET["receiver_id"] ?? 0);

// Validate receiver ID
if ($receiver_id <= 0 || $receiver_id === $sender_id) {
    header("Location: partners.php?message=Invalid connection request.");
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
    header("Location: partners.php?message=User query failed.");
    exit();
}

$user_stmt->bind_param(
    "i",
    $receiver_id
);

$user_stmt->execute();

$user_result = $user_stmt->get_result();

if ($user_result->num_rows !== 1) {
    $user_stmt->close();
    $conn->close();

    header("Location: partners.php?message=User not found.");
    exit();
}

$user_stmt->close();

// Check whether an accepted connection already exists
$accepted_sql = "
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

$accepted_stmt = $conn->prepare($accepted_sql);

if (!$accepted_stmt) {
    header("Location: partners.php?message=Connection check failed.");
    exit();
}

$accepted_stmt->bind_param(
    "iiii",
    $sender_id,
    $receiver_id,
    $receiver_id,
    $sender_id
);

$accepted_stmt->execute();

$accepted_result = $accepted_stmt->get_result();

if ($accepted_result->num_rows > 0) {
    $accepted_stmt->close();
    $conn->close();

    header("Location: partners.php?message=You are already connected.");
    exit();
}

$accepted_stmt->close();

// Check for an existing pending request in either direction
$check_sql = "
    SELECT id
    FROM connection_requests
    WHERE status = 'pending'
    AND (
        (sender_id = ? AND receiver_id = ?)
        OR
        (sender_id = ? AND receiver_id = ?)
    )
    LIMIT 1
";

$check_stmt = $conn->prepare($check_sql);

if (!$check_stmt) {
    header("Location: partners.php?message=Request check failed.");
    exit();
}

$check_stmt->bind_param(
    "iiii",
    $sender_id,
    $receiver_id,
    $receiver_id,
    $sender_id
);

$check_stmt->execute();

$check_result = $check_stmt->get_result();

if ($check_result->num_rows > 0) {
    $check_stmt->close();
    $conn->close();

    header("Location: partners.php?message=Request already exists.");
    exit();
}

$check_stmt->close();

// Insert the connection request
$insert_sql = "
    INSERT INTO connection_requests
    (sender_id, receiver_id, status)
    VALUES (?, ?, 'pending')
";

$insert_stmt = $conn->prepare($insert_sql);

if (!$insert_stmt) {
    $conn->close();

    header("Location: partners.php?message=Unable to prepare request.");
    exit();
}

$insert_stmt->bind_param(
    "ii",
    $sender_id,
    $receiver_id
);

if (!$insert_stmt->execute()) {
    $insert_stmt->close();
    $conn->close();

    header("Location: partners.php?message=Unable to send request.");
    exit();
}

// Get the newly created request ID
$request_id = $insert_stmt->insert_id;

$insert_stmt->close();

// Get the sender's name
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
        $sender_id
    );

    $sender_stmt->execute();

    $sender_result = $sender_stmt->get_result();
    $sender = $sender_result->fetch_assoc();

    if ($sender && !empty($sender["name"])) {
        $sender_name = $sender["name"];
    }

    $sender_stmt->close();
}

// Create a notification for the receiver
$notification_type = "connection_request";

$notification_title = "New connection request from " . $sender_name;

$notification_message = $sender_name
    . " wants to connect with you.";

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
        $request_id
    );

    $notification_stmt->execute();
    $notification_stmt->close();
}

$conn->close();

header(
    "Location: partners.php?message=Connection request sent successfully."
);

exit();

?>
