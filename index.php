<?php
// index.php — Điểm vào chính của hệ thống POS
require_once __DIR__ . '/core/auth.php';

if (!current_user()) {
    header('Location: view/login.php');
    exit;
}

if (!get_open_shift()) {
    header('Location: view/shift.php');
    exit;
}

header('Location: view/main.php');
exit;
