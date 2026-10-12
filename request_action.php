
<?php

/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: request_action.php
 * Purpose: Request Action module for the LinguaLink language-exchange application.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
session_start();

require_once "config/db.php";

/*
|--------------------------------------------------------------------------
| Check login
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$current_user_id = (int) $_SESSION["user_id"];

/*
|--------------------------------------------------------------------------
| Get request ID and action
|--------------------------------------------------------------------------
|
| This file expects:
| request_action.php?id=12&action=accept
|
*/

$request_id = isset($_GET["id"])
    ? (int) $_GET["id"]
    : 0;

$action = $_GET["action"] ?? "";

/*
|--------------------------------------------------------------------------
| Validate request ID and action
|--------------------------------------------------------------------------
*/

if ($request_id <= 0) {

    header(
        "Location: requests.php?message=" .
        urlencode("Invalid request.")
    );

    exit();
}

if (
    $action !== "accept" &&
    $action !== "decline"
) {

    header(
        "Location: requests.php?message=" .
        urlencode("Invalid action.")
    );

    exit();
}

/*
|--------------------------------------------------------------------------
| Get the pending request
|--------------------------------------------------------------------------
|
| Only the receiver can accept or decline the request.
|
*/

$get_request_sql = "
    SELECT
        sender_id,
        receiver_id,
        status
    FROM connection_requests
    WHERE id = ?
      AND receiver_id = ?
      AND status = 'pending'
    LIMIT 1
";

$get_request_stmt = $conn->prepare(
    $get_request_sql
);

if (!$get_request_stmt) {

    header(
        "Location: requests.php?message=" .
        urlencode("Database error. Please try again.")
    );

    exit();
}

$get_request_stmt->bind_param(
    "ii",
    $request_id,
    $current_user_id
);

$get_request_stmt->execute();

$request_result = $get_request_stmt->get_result();

if ($request_result->num_rows === 0) {

    $get_request_stmt->close();

    header(
        "Location: requests.php?message=" .
        urlencode("Request not found or already processed.")
    );

    exit();
}

$request_data = $request_result->fetch_assoc();

$sender_id = (int) $request_data["sender_id"];

$get_request_stmt->close();

/*
|--------------------------------------------------------------------------
| Set the new request status
|--------------------------------------------------------------------------
*/

$new_status = ($action === "accept")
    ? "accepted"
    : "declined";

/*
|--------------------------------------------------------------------------
| Update the request
|--------------------------------------------------------------------------
*/

$update_sql = "
    UPDATE connection_requests
    SET status = ?
    WHERE id = ?
      AND receiver_id = ?
      AND status = 'pending'
";

$update_stmt = $conn->prepare($update_sql);

if (!$update_stmt) {

    header(
        "Location: requests.php?message=" .
        urlencode("Database error. Please try again.")
    );

    exit();
}

$update_stmt->bind_param(
    "sii",
    $new_status,
    $request_id,
    $current_user_id
);

$update_success = $update_stmt->execute();

if (
    !$update_success ||
    $update_stmt->affected_rows <= 0
) {

    $update_stmt->close();

    header(
        "Location: requests.php?message=" .
        urlencode("Request not found or already processed.")
    );

    exit();
}

$update_stmt->close();

/*
|--------------------------------------------------------------------------
| Create notification after acceptance
|--------------------------------------------------------------------------
*/

if ($action === "accept") {

    /*
    | Get the name of the person who accepted
    */

    $receiver_name_sql = "
        SELECT name
        FROM users
        WHERE id = ?
        LIMIT 1
    ";

    $receiver_name_stmt = $conn->prepare(
        $receiver_name_sql
    );

    $receiver_name = "Someone";

    if ($receiver_name_stmt) {

        $receiver_name_stmt->bind_param(
            "i",
            $current_user_id
        );

        $receiver_name_stmt->execute();

        $receiver_name_result =
            $receiver_name_stmt->get_result();

        if ($receiver_name_result->num_rows > 0) {

            $receiver_data =
                $receiver_name_result->fetch_assoc();

            $receiver_name =
                $receiver_data["name"];
        }

        $receiver_name_stmt->close();
    }

    /*
    | Notification details
    */

    $notification_type =
        "connection_accepted";

    $notification_title =
        "Connection request accepted";

    $notification_message =
        $receiver_name .
        " accepted your connection request.";

    /*
    | Insert notification for the original sender
    */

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

    $notification_stmt = $conn->prepare(
        $notification_sql
    );

    if ($notification_stmt) {

        $notification_stmt->bind_param(
            "isssi",
            $sender_id,
            $notification_type,
            $notification_title,
            $notification_message,
            $request_id
        );

        $notification_stmt->execute();

        $notification_stmt->close();
    }

    $message =
        "Connection request accepted successfully.";

} else {

    $message =
        "Connection request declined.";
}

/*
|--------------------------------------------------------------------------
| Close database connection
|--------------------------------------------------------------------------
*/

$conn->close();

/*
|--------------------------------------------------------------------------
| Redirect back to requests.php
|--------------------------------------------------------------------------
*/

header(
    "Location: requests.php?message=" .
    urlencode($message)
);

exit();

?>
