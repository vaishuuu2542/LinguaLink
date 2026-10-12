
<?php
/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: update_activity.php
 * Purpose: Update Activity module for the LinguaLink language-exchange application.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
session_start();

require_once "config/db.php";

header("Content-Type: application/json");

if (!isset($_SESSION["user_id"])) {
    echo json_encode([
        "success" => false,
        "message" => "Not logged in"
    ]);
    exit;
}

$user_id = (int) $_SESSION["user_id"];

$sql = "
    UPDATE users
    SET
        is_online = 1,
        last_seen = NOW()
    WHERE id = ?
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    echo json_encode([
        "success" => false,
        "message" => "Database error"
    ]);
    exit;
}

mysqli_stmt_bind_param($stmt, "i", $user_id);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode([
        "success" => true,
        "message" => "Activity updated"
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Could not update activity"
    ]);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>
