<?php
// Absolute first thing - no whitespace, no BOM, nothing before this
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include necessary files
include_once 'config.php';
include_once 'Database.php';
include_once 'Auth.php';

// Prevent any output
ob_start();
?>