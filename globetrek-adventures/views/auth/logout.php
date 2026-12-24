<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear out session variables cleanly
$_SESSION = [];
session_destroy();

// FIXED: Redirect through your master routing clean path instead of a physical file
header("Location: /globetrek-adventures/login");
exit;