<?php
/**
 * Readify - Logout
 * Script untuk logout
 */

include 'koneksi.php';

// Destroy session
session_destroy();

// Redirect ke login
header("Location: login.php?logout=true");
exit();

?>
