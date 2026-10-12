
<?php
/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: delete_voice_message.php
 * Purpose: Delete Voice Message module for the LinguaLink language-exchange application.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
session_start();

header("Content-Type: application/json");

require_once "config/db.php";

if (!isset($_SESSION["user_id"])) {
    echo json_encode([
        "success" => false,
        "message" => "You must be logged in."
    ]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);
    exit;
}

$current_user_id = (int) $_SESSION["user_id"];

$message_id = isset($_POST["message_id"])
    ? (int) $_POST["message_id"]
    : 0;

$delete_type = $_POST["delete_type"] ?? "";

if ($message_id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid voice message ID."
    ]);
    exit;
}

if (!in_array($delete_type, ["me", "everyone"], true)) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid delete option."
    ]);
    exit;
}

/*
    Get the voice message.

    We check both sender and receiver so that either person
    can use "Delete for me".
*/

$stmt = $conn->prepare("
    SELECT
        id,
        sender_id,
        receiver_id,
        audio_file
    FROM voice_messages
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param("i", $message_id);
$stmt->execute();

$result = $stmt->get_result();
$voice_message = $result->fetch_assoc();

$stmt->close();

if (!$voice_message) {
    echo json_encode([
        "success" => false,
        "message" => "Voice message not found."
    ]);
    exit;
}

$sender_id = (int) $voice_message["sender_id"];
$receiver_id = (int) $voice_message["receiver_id"];

/*
    Confirm that the current user is part of this conversation.
*/

if (
    $current_user_id !== $sender_id &&
    $current_user_id !== $receiver_id
) {
    echo json_encode([
        "success" => false,
        "message" => "You are not allowed to delete this message."
    ]);
    exit;
}

/*
    DELETE FOR ME

    The sender updates deleted_for_sender.
    The receiver updates deleted_for_receiver.

    The physical audio file is NOT removed because
    the other person may still need to hear it.
*/

if ($delete_type === "me") {

    if ($current_user_id === $sender_id) {

        $stmt = $conn->prepare("
            UPDATE voice_messages
            SET deleted_for_sender = 1
            WHERE id = ?
        ");

    } else {

        $stmt = $conn->prepare("
            UPDATE voice_messages
            SET deleted_for_receiver = 1
            WHERE id = ?
        ");
    }

    $stmt->bind_param("i", $message_id);

    if ($stmt->execute()) {

        echo json_encode([
            "success" => true,
            "message" => "Voice message deleted for you."
        ]);

    } else {

        echo json_encode([
            "success" => false,
            "message" => "Could not delete the voice message."
        ]);
    }

    $stmt->close();
    exit;
}

/*
    DELETE FOR EVERYONE

    Only the original sender can delete for everyone.
*/

if ($delete_type === "everyone") {

    if ($current_user_id !== $sender_id) {
        echo json_encode([
            "success" => false,
            "message" => "Only the sender can delete for everyone."
        ]);
        exit;
    }

    $stmt = $conn->prepare("
        UPDATE voice_messages
        SET deleted_for_everyone = 1
        WHERE id = ?
    ");

    $stmt->bind_param("i", $message_id);

    if (!$stmt->execute()) {
        echo json_encode([
            "success" => false,
            "message" => "Could not delete the voice message."
        ]);

        $stmt->close();
        exit;
    }

    $stmt->close();

    /*
        Delete the physical audio file.

        basename() prevents the stored filename from
        being used as a directory traversal path.
    */

    $audio_file = basename(
        str_replace("\\", "/", $voice_message["audio_file"])
    );

    $audio_path = __DIR__ . "/uploads/voice_messages/" . $audio_file;

    if (
        $audio_file !== "" &&
        $audio_file !== "." &&
        $audio_file !== ".." &&
        file_exists($audio_path) &&
        is_file($audio_path)
    ) {
        unlink($audio_path);
    }

    echo json_encode([
        "success" => true,
        "message" => "Voice message deleted for everyone."
    ]);

    exit;
}
?>
