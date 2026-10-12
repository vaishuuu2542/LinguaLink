
<?php
/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: daily_practice.php
 * Purpose: Daily Practice module for the LinguaLink language-exchange application.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
session_start();

require_once "config/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

$today = date("Y-m-d");
$message = "";
$error = "";

/*
|--------------------------------------------------------------------------
| Complete or uncomplete a task
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $task_id = filter_input(
        INPUT_POST,
        "task_id",
        FILTER_VALIDATE_INT
    );

    $action = $_POST["action"] ?? "";

    if (!$task_id || !in_array(
        $action,
        ["complete", "uncomplete"],
        true
    )) {
        $error = "Invalid practice task.";
    } else {

        /*
        | Verify that the selected task exists and is active.
        */

        $task_check = $conn->prepare(
            "SELECT id
             FROM practice_tasks
             WHERE id = ?
             AND is_active = 1"
        );

        $task_check->bind_param("i", $task_id);
        $task_check->execute();

        $task_result = $task_check->get_result();

        if ($task_result->num_rows === 0) {

            $error = "This practice task is not available.";

        } else {

            if ($action === "complete") {

                $insert = $conn->prepare(
                    "INSERT IGNORE INTO practice_completions
                    (user_id, task_id, completed_date)
                    VALUES (?, ?, ?)"
                );

                $insert->bind_param(
                    "iis",
                    $user_id,
                    $task_id,
                    $today
                );

                if ($insert->execute()) {
                    $message = "Task completed! Keep learning. 💜";
                } else {
                    $error = "Unable to complete the task.";
                }

                $insert->close();

            } elseif ($action === "uncomplete") {

                $delete = $conn->prepare(
                    "DELETE FROM practice_completions
                     WHERE user_id = ?
                     AND task_id = ?
                     AND completed_date = ?"
                );

                $delete->bind_param(
                    "iis",
                    $user_id,
                    $task_id,
                    $today
                );

                if ($delete->execute()) {
                    $message = "Task marked as incomplete.";
                } else {
                    $error = "Unable to update the task.";
                }

                $delete->close();
            }
        }

        $task_check->close();
    }
}

/*
|--------------------------------------------------------------------------
| Get today's practice tasks
|--------------------------------------------------------------------------
*/

$tasks = [];

$task_query = $conn->prepare(
    "SELECT
        t.id,
        t.title,
        t.description,
        t.icon,
        t.points,
        CASE
            WHEN c.id IS NOT NULL THEN 1
            ELSE 0
        END AS is_completed
     FROM practice_tasks t
     LEFT JOIN practice_completions c
        ON t.id = c.task_id
        AND c.user_id = ?
        AND c.completed_date = ?
     WHERE t.is_active = 1
     ORDER BY t.id ASC"
);

$task_query->bind_param(
    "is",
    $user_id,
    $today
);

$task_query->execute();

$task_result = $task_query->get_result();

while ($task = $task_result->fetch_assoc()) {
    $tasks[] = $task;
}

$task_query->close();

/*
|--------------------------------------------------------------------------
| Calculate today's progress
|--------------------------------------------------------------------------
*/

$total_tasks = count($tasks);
$completed_tasks = 0;
$total_points = 0;
$earned_points = 0;

foreach ($tasks as $task) {

    $total_points += (int) $task["points"];

    if ((int) $task["is_completed"] === 1) {
        $completed_tasks++;
        $earned_points += (int) $task["points"];
    }
}

$progress_percentage = 0;

if ($total_tasks > 0) {
    $progress_percentage = round(
        ($completed_tasks / $total_tasks) * 100
    );
}

/*
|--------------------------------------------------------------------------
| Calculate practice streak
|--------------------------------------------------------------------------
|
| A streak counts consecutive days on which the user
| completed at least one practice task.
|--------------------------------------------------------------------------
*/

$streak = 0;

$history_query = $conn->prepare(
    "SELECT DISTINCT completed_date
     FROM practice_completions
     WHERE user_id = ?
     ORDER BY completed_date DESC"
);

$history_query->bind_param("i", $user_id);
$history_query->execute();

$history_result = $history_query->get_result();

$completed_dates = [];

while ($history = $history_result->fetch_assoc()) {
    $completed_dates[] = $history["completed_date"];
}

$history_query->close();

$expected_date = new DateTime($today);

foreach ($completed_dates as $completed_date) {

    $date_object = new DateTime($completed_date);

    if ($date_object->format("Y-m-d") ===
        $expected_date->format("Y-m-d")) {

        $streak++;

        $expected_date->modify("-1 day");

    } else {

        break;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Daily Practice | LinguaLink</title>

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family:
                "Segoe UI",
                Arial,
                sans-serif;

            min-height: 100vh;

            background:
                linear-gradient(
                    135deg,
                    #f5f0ff,
                    #eee7ff,
                    #faf8ff
                );

            color: #29213f;
        }

        .page {
            width: min(1100px, 94%);
            margin: 0 auto;
            padding: 28px 0 50px;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 28px;
        }

        .brand {
            color: #7546d8;
            font-size: 27px;
            font-weight: 800;
            text-decoration: none;
        }

        .back-link {
            color: #6b46c1;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .hero {
            background:
                linear-gradient(
                    135deg,
                    #7044d5,
                    #9a6be9
                );

            color: white;
            border-radius: 28px;
            padding: 34px;
            margin-bottom: 24px;

            box-shadow:
                0 18px 45px rgba(108, 70, 190, 0.22);
        }

        .hero h1 {
            font-size: 31px;
            margin-bottom: 10px;
        }

        .hero p {
            color: #f0eaff;
            line-height: 1.6;
            max-width: 650px;
        }

        .stats {
            display: grid;
            grid-template-columns:
                repeat(3, minmax(0, 1fr));

            gap: 16px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: white;
            border: 1px solid #eee7fb;
            border-radius: 20px;
            padding: 22px;

            box-shadow:
                0 8px 25px rgba(91, 64, 146, 0.06);
        }

        .stat-icon {
            font-size: 25px;
            margin-bottom: 12px;
        }

        .stat-value {
            font-size: 28px;
            font-weight: 800;
            color: #6540bb;
        }

        .stat-label {
            margin-top: 5px;
            color: #817792;
            font-size: 13px;
        }

        .content {
            display: grid;
            grid-template-columns:
                minmax(0, 1.5fr)
                minmax(260px, 1fr);

            gap: 22px;
            align-items: start;
        }

        .card {
            background: white;
            border: 1px solid #eee7fb;
            border-radius: 24px;
            padding: 25px;

            box-shadow:
                0 8px 25px rgba(91, 64, 146, 0.06);
        }

        .card h2 {
            font-size: 21px;
            margin-bottom: 7px;
        }

        .card-subtitle {
            color: #817792;
            font-size: 13px;
            margin-bottom: 22px;
            line-height: 1.6;
        }

        .task {
            display: flex;
            align-items: center;
            gap: 14px;

            padding: 17px 0;
            border-bottom: 1px solid #f0ebf8;
        }

        .task:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .task-icon {
            width: 48px;
            height: 48px;

            display: flex;
            align-items: center;
            justify-content: center;

            background: #f0eaff;
            border-radius: 15px;

            font-size: 21px;
            flex-shrink: 0;
        }

        .task-details {
            flex: 1;
            min-width: 0;
        }

        .task-title {
            color: #34234f;
            font-weight: 700;
            font-size: 15px;
            margin-bottom: 5px;
        }

        .task-description {
            color: #8a7e9b;
            font-size: 12px;
            line-height: 1.5;
        }

        .task-points {
            color: #8a62d5;
            font-size: 12px;
            font-weight: 700;
            margin-top: 6px;
        }

        .task-button {
            border: none;
            border-radius: 12px;
            padding: 10px 13px;

            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;

            transition: 0.2s ease;
        }

        .complete-button {
            background: #eee7ff;
            color: #7044d5;
        }

        .complete-button:hover {
            background: #dfd1ff;
        }

        .completed-button {
            background: #dcfce7;
            color: #15803d;
        }

        .completed-button:hover {
            background: #bbf7d0;
        }

        .progress-container {
            margin-top: 20px;
        }

        .progress-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;

            color: #655776;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .progress-track {
            height: 12px;
            background: #eee9f7;
            border-radius: 50px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background:
                linear-gradient(
                    90deg,
                    #7650d7,
                    #b18af4
                );

            border-radius: 50px;
            transition: width 0.3s ease;
        }

        .motivation {
            margin-top: 24px;
            padding: 18px;

            background: #faf7ff;
            border: 1px solid #eee5ff;
            border-radius: 16px;

            color: #715b91;
            font-size: 13px;
            line-height: 1.6;
        }

        .message {
            background: #dcfce7;
            color: #166534;

            padding: 13px 16px;
            border-radius: 12px;
            margin-bottom: 20px;

            font-size: 14px;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;

            padding: 13px 16px;
            border-radius: 12px;
            margin-bottom: 20px;

            font-size: 14px;
        }

        .empty-state {
            color: #817792;
            font-size: 14px;
            line-height: 1.6;
        }

        @media (max-width: 800px) {

            .content {
                grid-template-columns: 1fr;
            }

            .stats {
                grid-template-columns:
                    repeat(3, minmax(0, 1fr));
            }

            .hero {
                padding: 26px;
            }

            .hero h1 {
                font-size: 26px;
            }
        }

        @media (max-width: 520px) {

            .page {
                width: 92%;
                padding-top: 20px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
                gap: 8px;
            }

            .stats {
                gap: 8px;
            }

            .stat-card {
                padding: 14px 10px;
                text-align: center;
            }

            .stat-value {
                font-size: 22px;
            }

            .stat-label {
                font-size: 11px;
            }

            .task {
                align-items: flex-start;
                flex-wrap: wrap;
            }

            .task-button {
                margin-left: 62px;
            }

            .card {
                padding: 20px;
            }
        }

    </style>
</head>

<body>

    <main class="page">

        <div class="topbar">

            <a
                href="dashboard.php"
                class="brand"
            >
                LinguaLink
            </a>

            <a
                href="dashboard.php"
                class="back-link"
            >
                ← Back to Dashboard
            </a>

        </div>

        <section class="hero">

            <h1>Daily Language Practice 🌸</h1>

            <p>
                Take a few minutes every day to improve your
                language skills. Complete your tasks, build
                consistency, and keep learning.
            </p>

        </section>

        <?php if (!empty($message)): ?>

            <div class="message">
                <?php echo e($message); ?>
            </div>

        <?php endif; ?>

        <?php if (!empty($error)): ?>

            <div class="error">
                <?php echo e($error); ?>
            </div>

        <?php endif; ?>

        <section class="stats">

            <div class="stat-card">

                <div class="stat-icon">✅</div>

                <div class="stat-value">
                    <?php echo $completed_tasks; ?>/<?php echo $total_tasks; ?>
                </div>

                <div class="stat-label">
                    Tasks completed today
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-icon">🔥</div>

                <div class="stat-value">
                    <?php echo $streak; ?>
                </div>

                <div class="stat-label">
                    Day streak
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-icon">⭐</div>

                <div class="stat-value">
                    <?php echo $earned_points; ?>
                </div>

                <div class="stat-label">
                    Points earned today
                </div>

            </div>

        </section>

        <section class="content">

            <div class="card">

                <h2>Today's Tasks</h2>

                <p class="card-subtitle">
                    Complete these fixed activities to
                    practice your target language.
                </p>

                <?php if (empty($tasks)): ?>

                    <p class="empty-state">
                        No practice tasks are available yet.
                    </p>

                <?php else: ?>

                    <?php foreach ($tasks as $task): ?>

                        <?php
                        $is_completed =
                            (int) $task["is_completed"] === 1;

                        $icon_map = [
                            "book-open" => "📚",
                            "pencil" => "✍️",
                            "message-circle" => "💬",
                            "headphones" => "🎧",
                            "refresh-cw" => "🔄"
                        ];

                        $task_icon =
                            $icon_map[$task["icon"]]
                            ?? "📖";
                        ?>

                        <div class="task">

                            <div class="task-icon">
                                <?php echo $task_icon; ?>
                            </div>

                            <div class="task-details">

                                <div class="task-title">
                                    <?php
                                    echo e($task["title"]);
                                    ?>
                                </div>

                                <div class="task-description">
                                    <?php
                                    echo e($task["description"]);
                                    ?>
                                </div>

                                <div class="task-points">
                                    +<?php
                                    echo (int) $task["points"];
                                    ?> points
                                </div>

                            </div>

                            <form
                                method="POST"
                                action="daily_practice.php"
                            >

                                <input
                                    type="hidden"
                                    name="task_id"
                                    value="<?php
                                    echo (int) $task["id"];
                                    ?>"
                                >

                                <?php if ($is_completed): ?>

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="uncomplete"
                                    >

                                    <button
                                        type="submit"
                                        class="task-button completed-button"
                                    >
                                        ✓ Done
                                    </button>

                                <?php else: ?>

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="complete"
                                    >

                                    <button
                                        type="submit"
                                        class="task-button complete-button"
                                    >
                                        Complete
                                    </button>

                                <?php endif; ?>

                            </form>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

            <div class="card">

                <h2>Your Progress</h2>

                <p class="card-subtitle">
                    Small steps every day can help you
                    maintain a consistent learning routine.
                </p>

                <div class="progress-header">

                    <span>Daily completion</span>

                    <span>
                        <?php echo $progress_percentage; ?>%
                    </span>

                </div>

                <div class="progress-track">

                    <div
                        class="progress-fill"
                        style="width: <?php
                        echo $progress_percentage;
                        ?>%;"
                    ></div>

                </div>

                <div class="motivation">

                    <?php if ($progress_percentage === 100): ?>

                        🎉 Amazing! You completed all your
                        practice tasks today.

                    <?php elseif ($progress_percentage > 0): ?>

                        🌱 Good progress! Keep going and
                        complete another task.

                    <?php else: ?>

                        💜 Start with one small task today.
                        Every practice session counts.

                    <?php endif; ?>

                </div>

                <div class="motivation">

                    🔥 <strong>Your streak:</strong>

                    <?php echo $streak; ?> day(s).

                    <br><br>

                    Complete at least one task on
                    consecutive days to build your streak.

                </div>

            </div>

        </section>

    </main>

</body>

</html>
