
<?php

/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: ratings.php
 * Purpose: Ratings module for the LinguaLink language-exchange application.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
session_start();

require_once "config/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
}

if (!isset($_GET["user_id"]) || !is_numeric($_GET["user_id"])) {
    die("Invalid user ID.");
}

$rated_user_id = (int) $_GET["user_id"];

if ($rated_user_id <= 0) {
    die("Invalid user ID.");
}

// Get the user's name
$stmt = $conn->prepare(
    "SELECT id, name
     FROM users
     WHERE id = ?"
);

$stmt->bind_param("i", $rated_user_id);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

$stmt->close();

if (!$user) {
    die("User not found.");
}

// Get average rating and total reviews
$stmt = $conn->prepare(
    "SELECT
         COALESCE(AVG(stars), 0) AS average_rating,
         COUNT(*) AS total_reviews
     FROM ratings
     WHERE rated_user_id = ?"
);

$stmt->bind_param("i", $rated_user_id);
$stmt->execute();

$result = $stmt->get_result();
$summary = $result->fetch_assoc();

$stmt->close();

// Get all reviews
$stmt = $conn->prepare(
    "SELECT
         ratings.stars,
         ratings.comment,
         ratings.created_at,
         users.name AS reviewer_name
     FROM ratings
     INNER JOIN users
         ON ratings.rater_id = users.id
     WHERE ratings.rated_user_id = ?
     ORDER BY ratings.created_at DESC"
);

$stmt->bind_param("i", $rated_user_id);
$stmt->execute();

$reviews = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Ratings & Reviews - LinguaLink</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 30px;
        }

        .container {
            max-width: 750px;
            margin: 30px auto;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        h1 {
            text-align: center;
            color: #333;
        }

        .summary {
            text-align: center;
        }

        .average {
            font-size: 32px;
            font-weight: bold;
            color: #4f46e5;
        }

        .review {
            border-top: 1px solid #e5e7eb;
            padding-top: 18px;
            margin-top: 18px;
        }

        .stars {
            font-size: 20px;
        }

        .reviewer {
            font-weight: bold;
            margin-top: 8px;
        }

        .date {
            color: #777;
            font-size: 13px;
        }

        .comment {
            margin-top: 10px;
            line-height: 1.5;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #4f46e5;
            text-decoration: none;
        }

        .no-reviews {
            text-align: center;
            color: #777;
        }

    </style>

</head>

<body>

    <div class="container">

        <div class="card summary">

            <h1>
                <?php echo htmlspecialchars($user["name"]); ?>
            </h1>

            <div class="average">

                <?php
                echo number_format(
                    (float) $summary["average_rating"],
                    1
                );
                ?>

                ⭐

            </div>

            <p>

                <?php echo (int) $summary["total_reviews"]; ?>

                review(s)

            </p>

        </div>

        <div class="card">

            <h2>Reviews</h2>

            <?php if ($reviews->num_rows > 0): ?>

                <?php while ($review = $reviews->fetch_assoc()): ?>

                    <div class="review">

                        <div class="stars">

                            <?php
                            echo str_repeat(
                                "⭐",
                                (int) $review["stars"]
                            );
                            ?>

                        </div>

                        <div class="reviewer">

                            <?php
                            echo htmlspecialchars(
                                $review["reviewer_name"]
                            );
                            ?>

                        </div>

                        <div class="date">

                            <?php
                            echo htmlspecialchars(
                                $review["created_at"]
                            );
                            ?>

                        </div>

                        <?php if (
                            !empty($review["comment"])
                        ): ?>

                            <div class="comment">

                                <?php
                                echo nl2br(
                                    htmlspecialchars(
                                        $review["comment"]
                                    )
                                );
                                ?>

                            </div>

                        <?php endif; ?>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p class="no-reviews">
                    No reviews yet.
                </p>

            <?php endif; ?>

        </div>

        <a href="connections.php" class="back-link">
            Back to Connections
        </a>

    </div>

</body>

</html>

<?php

$stmt->close();

?>