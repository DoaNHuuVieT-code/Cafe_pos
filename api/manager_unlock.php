<?php
// api/manager_unlock.php — Mở khóa / khóa lại chế độ chỉnh sửa thực đơn bằng mã PIN chủ quán
require_once __DIR__ . '/../core/auth.php';

require_login(true);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    json_response(true, '', ['unlocked' => is_manager_unlocked()]);
}

if ($method === 'POST') {
    $input  = get_json_input();
    $action = trim($input['action'] ?? 'unlock');

    if ($action === 'lock') {
        lock_manager_mode();
        json_response(true, 'Đã khóa lại chế độ chỉnh sửa thực đơn.', ['unlocked' => false]);
    }

    $pin = (string)($input['pin'] ?? '');
    if ($pin === '') {
        json_response(false, 'Vui lòng nhập mã PIN quản lý.', ['unlocked' => false], 400);
    }

    if (!unlock_manager_mode($pin)) {
        json_response(false, 'Mã PIN quản lý không đúng.', ['unlocked' => false], 401);
    }

    json_response(true, 'Đã mở khóa chế độ chỉnh sửa thực đơn.', ['unlocked' => true]);
}

json_response(false, 'Phương thức không được hỗ trợ.', [], 405);
