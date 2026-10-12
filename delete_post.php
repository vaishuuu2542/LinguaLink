
<?php

/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: delete_post.php
 * Purpose: Delete Post module for the LinguaLink language-exchange application.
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

// Get the post ID from the URL
$post_id = isset($_GET["id"])
    ? (int) $_GET["id"]
    : 0;

// Validate the post ID
if ($post_id <= 0) {

    header("Location: feed.php?message=Invalid post.");
    exit();

}

// Delete only the logged-in user's own post
$sql = "
    DELETE FROM feed_posts
    WHERE id = ?
    AND user_id = ?
";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "ii",
    $post_id,
    $current_user_id
);

if ($stmt->execute()) {

    if ($stmt->affected_rows > 0) {

        $message = "Your post was deleted successfully.";

    } else {

        $message = "Post not found or you do not own this post.";

    }

} else {

    $message = "Unable to delete the post. Please try again.";

}

$stmt->close();
$conn->close();

header(
    "Location: feed.php?message="
    . urlencode($message)
);

exit();

?>