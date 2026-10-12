
<?php

/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: register_process.php
 * Purpose: Register Process module for the LinguaLink language-exchange application.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
require_once "config/db.php";

// Only allow POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: register.php");
    exit();
}

// Get basic information
$name = trim($_POST["name"] ?? "");
$age = (int) ($_POST["age"] ?? 0);
$mbti = trim($_POST["mbti"] ?? "");
$country = trim($_POST["country"] ?? "");
$hobbies = trim($_POST["hobbies"] ?? "");

// Get account information
$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";
$confirm_password = $_POST["confirm_password"] ?? "";

// Get language information
$native_language = trim($_POST["native_language"] ?? "");
$target_language = trim($_POST["target_language"] ?? "");
$proficiency = trim($_POST["proficiency"] ?? "Beginner");
$bio = trim($_POST["bio"] ?? "");

// Validate required fields
if (
    empty($name) ||
    empty($email) ||
    empty($password) ||
    empty($confirm_password) ||
    empty($native_language) ||
    empty($target_language) ||
    empty($country) ||
    $age < 13 ||
    $age > 100
) {
    header("Location: register.php?message=Please fill in all required fields correctly.");
    exit();
}

// Validate name length
if (strlen($name) > 100) {
    header("Location: register.php?message=Name is too long.");
    exit();
}

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: register.php?message=Please enter a valid email address.");
    exit();
}

// Validate password length
if (strlen($password) < 8) {
    header("Location: register.php?message=Password must contain at least 8 characters.");
    exit();
}

// Check whether passwords match
if ($password !== $confirm_password) {
    header("Location: register.php?message=Passwords do not match.");
    exit();
}

// Validate MBTI
$valid_mbti = [
    "INTJ", "INTP", "ENTJ", "ENTP",
    "INFJ", "INFP", "ENFJ", "ENFP",
    "ISTJ", "ISFJ", "ESTJ", "ESFJ",
    "ISTP", "ISFP", "ESTP", "ESFP"
];

if (!empty($mbti) && !in_array($mbti, $valid_mbti, true)) {
    header("Location: register.php?message=Invalid MBTI type.");
    exit();
}

// Validate hobbies length
if (strlen($hobbies) > 500) {
    header("Location: register.php?message=Hobbies must be 500 characters or fewer.");
    exit();
}

// Validate country
$valid_countries = [
    "India",
    "China",
    "United States",
    "United Kingdom",
    "Japan",
    "South Korea",
    "Canada",
    "Australia",
    "Germany",
    "France",
    "Other"
];

if (!in_array($country, $valid_countries, true)) {
    header("Location: register.php?message=Please select a valid country.");
    exit();
}

// Validate proficiency
$valid_proficiency = [
    "Beginner",
    "Intermediate",
    "Advanced"
];

if (!in_array($proficiency, $valid_proficiency, true)) {
    header("Location: register.php?message=Invalid language proficiency.");
    exit();
}

// Generate country flag
$country_flags = [
    "India" => "🇮🇳",
    "China" => "🇨🇳",
    "United States" => "🇺🇸",
    "United Kingdom" => "🇬🇧",
    "Japan" => "🇯🇵",
    "South Korea" => "🇰🇷",
    "Canada" => "🇨🇦",
    "Australia" => "🇦🇺",
    "Germany" => "🇩🇪",
    "France" => "🇫🇷",
    "Other" => "🌍"
];

$country_flag = $country_flags[$country] ?? "🌍";

// Check if email already exists
$check_sql = "SELECT id FROM users WHERE email = ?";
$check_stmt = $conn->prepare($check_sql);

if (!$check_stmt) {
    header("Location: register.php?message=Database error. Please try again.");
    exit();
}

$check_stmt->bind_param("s", $email);
$check_stmt->execute();
$check_stmt->store_result();

if ($check_stmt->num_rows > 0) {
    $check_stmt->close();
    $conn->close();

    header("Location: register.php?message=This email is already registered.");
    exit();
}

$check_stmt->close();

// Securely hash the password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Insert new user
$insert_sql = "
    INSERT INTO users
    (
        name,
        age,
        mbti,
        country,
        country_flag,
        hobbies,
        email,
        password,
        native_language,
        target_language,
        proficiency,
        bio
    )
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
";

$insert_stmt = $conn->prepare($insert_sql);

if (!$insert_stmt) {
    $conn->close();

    header("Location: register.php?message=Database error. Please try again.");
    exit();
}

$insert_stmt->bind_param(
    "sissssssssss",
    $name,
    $age,
    $mbti,
    $country,
    $country_flag,
    $hobbies,
    $email,
    $hashed_password,
    $native_language,
    $target_language,
    $proficiency,
    $bio
);

// Execute insertion
if ($insert_stmt->execute()) {

    $insert_stmt->close();
    $conn->close();

    header("Location: register.php?message=Registration successful! You can now log in.");
    exit();

} else {

    $insert_stmt->close();
    $conn->close();

    header("Location: register.php?message=Registration failed. Please try again.");
    exit();

}

?>