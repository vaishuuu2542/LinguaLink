
<?php

/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: create_post.php
 * Purpose: Create Post module for the LinguaLink language-exchange application.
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

// Get the submitted content
$content = trim($_POST["content"] ?? "");

// Check that the content is not empty
if ($content === "") {

    header("Location: feed.php?message=Please write something before posting.");
    exit();

}

// Limit the post length
if (mb_strlen($content) > 2000) {

    header("Location: feed.php?message=Your post must be 2000 characters or fewer.");
    exit();

}

// Insert the post into the database
$sql = "
    INSERT INTO feed_posts
    (user_id, content)
    VALUES (?, ?)
";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "is",
    $current_user_id,
    $content
);

if ($stmt->execute()) {

    $message = "Your post was published successfully.";

} else {

    $message = "Unable to publish your post. Please try again.";

}

$stmt->close();
$conn->close();

header(
    "Location: feed.php?message="
    . urlencode($message)
);

exit();

?>