
<?php

/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: rate_partner.php
 * Purpose: Rate Partner module for the LinguaLink language-exchange application.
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

if (!isset($_GET["user_id"]) || !is_numeric($_GET["user_id"])) {
    die("Invalid user ID.");
}

$rated_user_id = (int) $_GET["user_id"];

if ($rated_user_id <= 0 || $rated_user_id === $current_user_id) {
    die("Invalid rating request.");
}

// Get the partner's name
$stmt = $conn->prepare(
    "SELECT id, name
     FROM users
     WHERE id = ?"
);

$stmt->bind_param("i", $rated_user_id);
$stmt->execute();

$result = $stmt->get_result();
$partner = $result->fetch_assoc();

$stmt->close();

if (!$partner) {
    die("User not found.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Rate Partner - LinguaLink</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 30px;
        }

        .rating-container {
            max-width: 500px;
            margin: 40px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        h1 {
            text-align: center;
            color: #333;
        }

        .partner-name {
            text-align: center;
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-top: 15px;
            margin-bottom: 8px;
            font-weight: bold;
        }

        select,
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
        }

        textarea {
            resize: vertical;
        }

        button {
            width: 100%;
            padding: 12px;
            margin-top: 20px;
            background-color: #4f46e5;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
        }

        button:hover {
            background-color: #3730a3;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #4f46e5;
            text-decoration: none;
        }

    </style>

</head>

<body>

    <div class="rating-container">

        <h1>Rate Your Partner ⭐</h1>

        <div class="partner-name">

            <?php echo htmlspecialchars($partner["name"]); ?>

        </div>

        <form action="submit_rating.php" method="POST">

            <input
                type="hidden"
                name="rated_user_id"
                value="<?php echo $rated_user_id; ?>"
            >

            <label for="stars">
                Choose Rating
            </label>

            <select name="stars" id="stars" required>

                <option value="">Select stars</option>

                <option value="5">⭐⭐⭐⭐⭐ - Excellent</option>

                <option value="4">⭐⭐⭐⭐ - Very Good</option>

                <option value="3">⭐⭐⭐ - Good</option>

                <option value="2">⭐⭐ - Needs Improvement</option>

                <option value="1">⭐ - Poor</option>

            </select>

            <label for="comment">
                Write a Review
            </label>

            <textarea
                name="comment"
                id="comment"
                rows="5"
                placeholder="Share your experience with this language partner..."
            ></textarea>

            <button type="submit">
                Submit Rating
            </button>

        </form>

        <a href="connections.php" class="back-link">
            Back to Connections
        </a>

    </div>

</body>

</html>