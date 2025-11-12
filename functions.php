<?php
function sanitize($str) {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

function redirect_if_not_logged_in() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: index.php");
        exit;
    }
}

function redirect_if_not_admin() {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: index.php");
        exit;
    }
}

function logout() {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit;
}
?>
