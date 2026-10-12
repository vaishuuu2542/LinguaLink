<?php

/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: mark_messages_read.php
 * Purpose: Mark Messages Read module for the LinguaLink language-exchange application.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
session_start();

header("Content-Type: application/json");

require_once "config/db.php";

if (!isset($_SESSION["user_id"])) {
    echo json_encode([
        "success" => false,
        "message" => "Not logged in."
    ]);
    exit;
}

$current_user_id = (int) $_SESSION["user_id"];

$partner_id = isset($_POST["partner_id"])
    ? (int) $_POST["partner_id"]
    : 0;

if ($partner_id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid partner."
    ]);
    exit;
}

/*
|--------------------------------------------------------------------------
| Mark received text messages as read
|--------------------------------------------------------------------------
*/

$text_query = "
    UPDATE messages
    SET
        is_read = 1,
        read_at = NOW()
    WHERE sender_id = ?
      AND receiver_id = ?
      AND is_read = 0
";

$text_statement = $conn->prepare($text_query);

if ($text_statement) {
    $text_statement->bind_param(
        "ii",
        $partner_id,
        $current_user_id
    );

    $text_statement->execute();
    $text_statement->close();
}

/*
|--------------------------------------------------------------------------
| Mark received voice messages as read
|--------------------------------------------------------------------------
*/

$voice_query = "
    UPDATE voice_messages
    SET
        is_read = 1,
        read_at = NOW()
    WHERE sender_id = ?
      AND receiver_id = ?
      AND is_read = 0
";

$voice_statement = $conn->prepare($voice_query);

if ($voice_statement) {
    $voice_statement->bind_param(
        "ii",
        $partner_id,
        $current_user_id
    );

    $voice_statement->execute();
    $voice_statement->close();
}

echo json_encode([
    "success" => true,
    "message" => "Messages marked as read."
]);

$conn->close();

?>