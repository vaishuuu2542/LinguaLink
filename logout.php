
<?php

/* ==========================================================================
 * LINGUALINK DOCUMENTATION HEADER
 * File: logout.php
 * Purpose: Session termination and logout workflow.
 * Notes: This file has been annotated for readability. Application logic,
 *        statements, variable names, queries, and markup are preserved.
 * ========================================================================== */
session_start();

$_SESSION = [];

session_destroy();

header("Location: login.php?message=You have been logged out successfully.");
exit();

?>