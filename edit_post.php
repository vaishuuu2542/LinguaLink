
<?php

/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: edit_post.php
 * Purpose: Edit Post module for the LinguaLink language-exchange application.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
session_start();

require_once "config/db.php";

// Check whether the user is logged in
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

// Fetch only the logged-in user's post
$sql = "
    SELECT id, content
    FROM feed_posts
    WHERE id = ?
    AND user_id = ?
";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "ii",
    $post_id,
    $current_user_id
);

$stmt->execute();

$result = $stmt->get_result();

$post = $result->fetch_assoc();

$stmt->close();

// Check whether the post exists and belongs to the user
if (!$post) {

    $conn->close();

    header(
        "Location: feed.php?message=Post not found or you do not own this post."
    );

    exit();

}

// Handle the updated post
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $content = trim($_POST["content"] ?? "");

    // Check for empty content
    if ($content === "") {

        $error = "Post content cannot be empty.";

    }

    // Check maximum length
    elseif (mb_strlen($content) > 2000) {

        $error = "Your post must be 2000 characters or fewer.";

    }

    else {

        // Update only the user's own post
        $update_sql = "
            UPDATE feed_posts
            SET content = ?
            WHERE id = ?
            AND user_id = ?
        ";

        $update_stmt = $conn->prepare($update_sql);

        $update_stmt->bind_param(
            "sii",
            $content,
            $post_id,
            $current_user_id
        );

        if ($update_stmt->execute()) {

            $update_stmt->close();
            $conn->close();

            header(
                "Location: feed.php?message="
                . urlencode("Your post was updated successfully.")
            );

            exit();

        } else {

            $error = "Unable to update the post. Please try again.";

        }

        $update_stmt->close();

    }

} else {

    $error = "";

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit Post | LinguaLink</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #F5F4FF;
            color: #2E2560;
        }

        .page {
            max-width: 700px;
            margin: 0 auto;
            padding: 45px 20px;
        }

        .edit-card {
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 5px 18px rgba(46, 37, 96, 0.07);
        }

        h1 {
            margin-top: 0;
            margin-bottom: 10px;
            font-size: 27px;
        }

        .subtitle {
            color: #777;
            font-size: 14px;
            margin-bottom: 25px;
        }

        .error {
            background: #FFF0EE;
            color: #A93226;
            padding: 12px 15px;
            border-radius: 9px;
            font-size: 14px;
            margin-bottom: 18px;
        }

        .post-input {
            width: 100%;
            min-height: 150px;
            resize: vertical;
            border: 1px solid #DDD8F5;
            border-radius: 10px;
            padding: 14px;
            font-family: Arial, sans-serif;
            font-size: 14px;
            line-height: 1.6;
            outline: none;
        }

        .post-input:focus {
            border-color: #5B4FE0;
        }

        .button-row {
            display: flex;
            gap: 12px;
            margin-top: 18px;
        }

        .update-button,
        .cancel-button {
            display: inline-block;
            text-decoration: none;
            border: none;
            border-radius: 9px;
            padding: 12px 20px;
            font-size: 14px;
            cursor: pointer;
        }

        .update-button {
            background: #5B4FE0;
            color: white;
        }

        .update-button:hover {
            background: #2E2560;
        }

        .cancel-button {
            background: #EAE8F8;
            color: #2E2560;
        }

        .cancel-button:hover {
            background: #DDD8F5;
        }

        @media (max-width: 600px) {

            .edit-card {
                padding: 22px;
            }

            .button-row {
                flex-direction: column;
            }

            .update-button,
            .cancel-button {
                text-align: center;
                width: 100%;
            }

        }

    </style>

</head>

<body>

    <div class="page">

        <div class="edit-card">

            <h1>Edit Your Post</h1>

            <p class="subtitle">
                Update your post and share your thoughts with the community.
            </p>


            <?php if (!empty($error)): ?>

                <div class="error">

                    <?php echo htmlspecialchars($error); ?>

                </div>

            <?php endif; ?>


            <form
                method="POST"
                action="edit_post.php?id=<?php echo (int) $post_id; ?>"
            >

                <textarea
                    name="content"
                    class="post-input"
                    maxlength="2000"
                    required
                ><?php echo htmlspecialchars(
                    $_SERVER["REQUEST_METHOD"] === "POST"
                        ? ($_POST["content"] ?? "")
                        : $post["content"]
                ); ?></textarea>


                <div class="button-row">

                    <button
                        type="submit"
                        class="update-button"
                    >
                        Update Post
                    </button>

                    <a
                        href="feed.php"
                        class="cancel-button"
                    >
                        Cancel
                    </a>

                </div>

            </form>

        </div>

    </div>

</body>

</html>

<?php

$conn->close();

?>