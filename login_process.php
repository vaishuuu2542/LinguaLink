
<?php

/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: login_process.php
 * Purpose: Login Process module for the LinguaLink language-exchange application.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
session_start();

require_once "config/db.php";

// Only allow POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit();
}

// Get form values
$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

// Validate fields
if (empty($email) || empty($password)) {
    header("Location: login.php?message=Please enter your email and password.");
    exit();
}

// Find user by email
$sql = "
    SELECT
        id,
        name,
        email,
        password,
        native_language,
        target_language,
        proficiency,
        bio
    FROM users
    WHERE email = ?
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    header("Location: login.php?message=Something went wrong. Please try again.");
    exit();
}

$stmt->bind_param("s", $email);
$stmt->execute();

$result = $stmt->get_result();

// Check whether the user exists
if ($result->num_rows !== 1) {

    $stmt->close();
    $conn->close();

    header("Location: login.php?message=Invalid email or password.");
    exit();
}

$user = $result->fetch_assoc();

// Verify the password
if (!password_verify($password, $user["password"])) {

    $stmt->close();
    $conn->close();

    header("Location: login.php?message=Invalid email or password.");
    exit();
}

// Regenerate session ID after successful login
session_regenerate_id(true);

// Store user information in the session
$_SESSION["user_id"] = $user["id"];
$_SESSION["user_name"] = $user["name"];
$_SESSION["user_email"] = $user["email"];
$_SESSION["native_language"] = $user["native_language"];
$_SESSION["target_language"] = $user["target_language"];
$_SESSION["proficiency"] = $user["proficiency"];
$_SESSION["bio"] = $user["bio"];

// Close resources
$stmt->close();
$conn->close();

// Redirect to dashboard
header("Location: dashboard.php");
exit();

?>