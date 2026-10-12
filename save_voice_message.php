
<?php

/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: save_voice_message.php
 * Purpose: Save Voice Message module for the LinguaLink language-exchange application.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
session_start();

require_once "config/db.php";

header("Content-Type: application/json");

// Check login
if (!isset($_SESSION["user_id"])) {
    echo json_encode([
        "success" => false,
        "message" => "You must be logged in."
    ]);
    exit();
}

$current_user_id = (int) $_SESSION["user_id"];

// Check request method
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);
    exit();
}

// Receive partner ID
$partner_id = isset($_POST["partner_id"])
    ? (int) $_POST["partner_id"]
    : 0;

if ($partner_id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid partner."
    ]);
    exit();
}

// Prevent sending a voice message to yourself
if ($partner_id === $current_user_id) {
    echo json_encode([
        "success" => false,
        "message" => "You cannot send a voice message to yourself."
    ]);
    exit();
}

// Check whether an audio file was uploaded
if (
    !isset($_FILES["audio"]) ||
    $_FILES["audio"]["error"] !== UPLOAD_ERR_OK
) {
    echo json_encode([
        "success" => false,
        "message" => "No audio file was uploaded."
    ]);
    exit();
}

$audio = $_FILES["audio"];

// Maximum file size: 10 MB
$max_file_size = 10 * 1024 * 1024;

if ($audio["size"] > $max_file_size) {
    echo json_encode([
        "success" => false,
        "message" => "Voice message must be smaller than 10 MB."
    ]);
    exit();
}

// Check uploaded file MIME type
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime_type = finfo_file($finfo, $audio["tmp_name"]);
finfo_close($finfo);

$allowed_types = [
    "audio/webm",
    "video/webm",
    "audio/ogg",
    "application/ogg",
    "audio/mp4",
    "video/mp4",
    "audio/mpeg",
    "audio/wav",
    "audio/x-wav"
];

if (!in_array($mime_type, $allowed_types, true)) {
    echo json_encode([
        "success" => false,
        "message" => "Unsupported audio format: " . $mime_type
    ]);
    exit();
}

// Check that the partner exists
$user_sql = "
    SELECT id
    FROM users
    WHERE id = ?
    LIMIT 1
";

$user_stmt = $conn->prepare($user_sql);

if (!$user_stmt) {
    echo json_encode([
        "success" => false,
        "message" => "User query failed."
    ]);
    exit();
}

$user_stmt->bind_param("i", $partner_id);
$user_stmt->execute();

$user_result = $user_stmt->get_result();
$partner = $user_result->fetch_assoc();

$user_stmt->close();

if (!$partner) {
    echo json_encode([
        "success" => false,
        "message" => "Partner not found."
    ]);
    exit();
}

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
    echo json_encode([
        "success" => false,
        "message" => "Connection query failed."
    ]);
    exit();
}

$connection_stmt->bind_param(
    "iiii",
    $current_user_id,
    $partner_id,
    $partner_id,
    $current_user_id
);

$connection_stmt->execute();

$connection_result = $connection_stmt->get_result();
$connection = $connection_result->fetch_assoc();

$connection_stmt->close();

if (!$connection) {
    echo json_encode([
        "success" => false,
        "message" => "You are not connected with this user."
    ]);
    exit();
}

// Create upload directory
$upload_directory = __DIR__ . "/uploads/voice_messages/";

if (!is_dir($upload_directory)) {
    if (!mkdir($upload_directory, 0755, true)) {
        echo json_encode([
            "success" => false,
            "message" => "Could not create upload directory."
        ]);
        exit();
    }
}

// Determine file extension
$extension = "webm";

if (
    $mime_type === "audio/ogg" ||
    $mime_type === "application/ogg"
) {
    $extension = "ogg";
} elseif (
    $mime_type === "audio/mp4" ||
    $mime_type === "video/mp4"
) {
    $extension = "mp4";
} elseif ($mime_type === "audio/mpeg") {
    $extension = "mp3";
} elseif (
    $mime_type === "audio/wav" ||
    $mime_type === "audio/x-wav"
) {
    $extension = "wav";
}

// Generate a unique filename
$unique_filename = bin2hex(random_bytes(16)) . "." . $extension;

$audio_path = $upload_directory . $unique_filename;

// Move uploaded audio file
if (!move_uploaded_file($audio["tmp_name"], $audio_path)) {
    echo json_encode([
        "success" => false,
        "message" => "Could not save the audio file."
    ]);
    exit();
}

// Get optional duration
$duration = isset($_POST["duration"])
    ? (int) $_POST["duration"]
    : null;

// Insert voice message into database
$insert_sql = "
    INSERT INTO voice_messages
    (
        sender_id,
        receiver_id,
        audio_file,
        duration
    )
    VALUES (?, ?, ?, ?)
";

$insert_stmt = $conn->prepare($insert_sql);

if (!$insert_stmt) {
    if (file_exists($audio_path)) {
        unlink($audio_path);
    }

    echo json_encode([
        "success" => false,
        "message" => "Could not prepare voice message query."
    ]);
    exit();
}

$insert_stmt->bind_param(
    "iisi",
    $current_user_id,
    $partner_id,
    $unique_filename,
    $duration
);

if (!$insert_stmt->execute()) {
    if (file_exists($audio_path)) {
        unlink($audio_path);
    }

    $insert_stmt->close();

    echo json_encode([
        "success" => false,
        "message" => "Could not save voice message to database."
    ]);
    exit();
}

// Get the newly created voice message ID
$voice_message_id = $insert_stmt->insert_id;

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

    if ($sender && !empty($sender["name"])) {
        $sender_name = $sender["name"];
    }

    $sender_stmt->close();
}

// Create notification for the receiver
$notification_type = "message";

$notification_title = "New voice message from " . $sender_name;

$notification_message = $sender_name
    . " sent you a voice message.";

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
        $partner_id,
        $notification_type,
        $notification_title,
        $notification_message,
        $voice_message_id
    );

    $notification_stmt->execute();
    $notification_stmt->close();
}

$conn->close();

echo json_encode([
    "success" => true,
    "message" => "Voice message sent successfully.",
    "filename" => $unique_filename
]);

exit();

?>
