
<?php

/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: submit_rating.php
 * Purpose: Submit Rating module for the LinguaLink language-exchange application.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
session_start();

require_once "config/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
}

$current_user_id = (int) $_SESSION["user_id"];

// Check whether the request uses POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: connections.php");
    exit();
}

// Get submitted values
$rated_user_id = filter_input(
    INPUT_POST,
    "rated_user_id",
    FILTER_VALIDATE_INT
);

$stars = filter_input(
    INPUT_POST,
    "stars",
    FILTER_VALIDATE_INT
);

$comment = trim($_POST["comment"] ?? "");

// Validate user ID
if (!$rated_user_id || $rated_user_id <= 0) {
    die("Invalid partner ID.");
}

// Prevent rating yourself
if ($rated_user_id === $current_user_id) {
    die("You cannot rate yourself.");
}

// Validate stars
if (!$stars || $stars < 1 || $stars > 5) {
    die("Please select a rating between 1 and 5 stars.");
}

// Limit the comment length
if (strlen($comment) > 2000) {
    die("Your review is too long. Please use fewer than 2000 characters.");
}

// Check whether both users have an accepted connection
$stmt = $conn->prepare(
    "SELECT id
     FROM connection_requests
     WHERE status = 'accepted'
     AND (
         (sender_id = ? AND receiver_id = ?)
         OR
         (sender_id = ? AND receiver_id = ?)
     )
     LIMIT 1"
);

$stmt->bind_param(
    "iiii",
    $current_user_id,
    $rated_user_id,
    $rated_user_id,
    $current_user_id
);

$stmt->execute();

$result = $stmt->get_result();
$connection = $result->fetch_assoc();

$stmt->close();

if (!$connection) {
    die("You can only rate an accepted language partner.");
}

// Check whether the user has already rated this partner
$stmt = $conn->prepare(
    "SELECT id
     FROM ratings
     WHERE rater_id = ?
     AND rated_user_id = ?
     LIMIT 1"
);

$stmt->bind_param(
    "ii",
    $current_user_id,
    $rated_user_id
);

$stmt->execute();

$result = $stmt->get_result();
$existing_rating = $result->fetch_assoc();

$stmt->close();

if ($existing_rating) {
    die("You have already rated this partner.");
}

// Insert the rating
$stmt = $conn->prepare(
    "INSERT INTO ratings
     (rater_id, rated_user_id, stars, comment)
     VALUES (?, ?, ?, ?)"
);

$stmt->bind_param(
    "iiis",
    $current_user_id,
    $rated_user_id,
    $stars,
    $comment
);

if ($stmt->execute()) {

    $stmt->close();

    header(
        "Location: connections.php?message=Rating submitted successfully"
    );

    exit();

} else {

    echo "Error submitting rating: "
        . htmlspecialchars($stmt->error);

    $stmt->close();

}

?>