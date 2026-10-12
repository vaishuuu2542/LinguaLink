
<?php
/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: check_online_status.php
 * Purpose: Check Online Status module for the LinguaLink language-exchange application.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
require_once "config/db.php";

header("Content-Type: application/json");

$user_id = isset($_GET["user_id"])
    ? (int) $_GET["user_id"]
    : 0;

if ($user_id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid user"
    ]);
    exit;
}

$sql = "
    SELECT
        name,
        is_online,
        last_seen
    FROM users
    WHERE id = ?
    LIMIT 1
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
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if (!$user) {
    echo json_encode([
        "success" => false,
        "message" => "User not found"
    ]);
    exit;
}

$is_online = false;

if (!empty($user["last_seen"])) {
    $last_seen_timestamp = strtotime($user["last_seen"]);
    $current_timestamp = time();

    // Consider the user online if active within the last 2 minutes.
    if (($current_timestamp - $last_seen_timestamp) <= 120) {
        $is_online = true;
    }
}

echo json_encode([
    "success" => true,
    "name" => $user["name"],
    "is_online" => $is_online,
    "last_seen" => $user["last_seen"]
]);

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>
