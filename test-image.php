<?php
/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: test-image.php
 * Purpose: Test Image module for the LinguaLink language-exchange application.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
$image = "uploads/profile_pictures/YOUR_IMAGE_FILENAME.jpg";

if (file_exists($image)) {
    echo "Image file exists.<br>";
    echo "File path: " . htmlspecialchars($image) . "<br>";
    echo '<img src="' . htmlspecialchars($image) . '" width="250">';
} else {
    echo "Image file does not exist.";
}
?>