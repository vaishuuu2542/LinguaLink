<?php

/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: delete_message.php
 * Purpose: Delete Message module for the LinguaLink language-exchange application.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
session_start();

require_once "config/db.php";

header("Content-Type: application/json");

if (!isset($_SESSION["user_id"])) {
    echo json_encode([
        "success" => false,
        "message" => "You must be logged in."
    ]);
    exit();
}

$current_user_id = (int) $_SESSION["user_id"];

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);
    exit();
}

$message_id = isset($_POST["message_id"])
    ? (int) $_POST["message_id"]
    : 0;

$delete_type = $_POST["delete_type"] ?? "";

if ($message_id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid message ID."
    ]);
    exit();
}

if (!in_array($delete_type, ["me", "everyone"], true)) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid deletion option."
    ]);
    exit();
}

/*
|--------------------------------------------------------------------------
| Find the message and verify ownership
|--------------------------------------------------------------------------
*/

$find_sql = "
    SELECT
        id,
        sender_id,
        receiver_id,
        deleted_for_everyone
    FROM messages
    WHERE id = ?
    LIMIT 1
";

$find_stmt = $conn->prepare($find_sql);

if (!$find_stmt) {
    echo json_encode([
        "success" => false,
        "message" => "Database error."
    ]);
    exit();
}

$find_stmt->bind_param("i", $message_id);
$find_stmt->execute();

$result = $find_stmt->get_result();
$message = $result->fetch_assoc();

$find_stmt->close();

if (!$message) {
    echo json_encode([
        "success" => false,
        "message" => "Message not found."
    ]);
    exit();
}

/*
|--------------------------------------------------------------------------
| Only the original sender can delete the message
|--------------------------------------------------------------------------
*/

if ((int) $message["sender_id"] !== $current_user_id) {
    echo json_encode([
        "success" => false,
        "message" => "You can only delete your own messages."
    ]);
    exit();
}

if ((int) $message["deleted_for_everyone"] === 1) {
    echo json_encode([
        "success" => false,
        "message" => "This message has already been deleted."
    ]);
    exit();
}

/*
|--------------------------------------------------------------------------
| Delete for me
|--------------------------------------------------------------------------
*/

if ($delete_type === "me") {
    $delete_sql = "
        UPDATE messages
        SET deleted_for_sender = 1
        WHERE id = ?
        AND sender_id = ?
        AND deleted_for_everyone = 0
    ";

    $delete_stmt = $conn->prepare($delete_sql);

    if (!$delete_stmt) {
        echo json_encode([
            "success" => false,
            "message" => "Database error."
        ]);
        exit();
    }

    $delete_stmt->bind_param(
        "ii",
        $message_id,
        $current_user_id
    );

    $delete_stmt->execute();
    $delete_stmt->close();

    echo json_encode([
        "success" => true,
        "message" => "Message deleted for you."
    ]);

    $conn->close();
    exit();
}

/*
|--------------------------------------------------------------------------
| Delete for everyone
|--------------------------------------------------------------------------
*/

$delete_sql = "
    UPDATE messages
    SET deleted_for_everyone = 1
    WHERE id = ?
    AND sender_id = ?
    AND deleted_for_everyone = 0
";

$delete_stmt = $conn->prepare($delete_sql);

if (!$delete_stmt) {
    echo json_encode([
        "success" => false,
        "message" => "Database error."
    ]);
    exit();
}

$delete_stmt->bind_param(
    "ii",
    $message_id,
    $current_user_id
);

$delete_stmt->execute();
$delete_stmt->close();

echo json_encode([
    "success" => true,
    "message" => "Message deleted for everyone."
]);

$conn->close();