<?php
// api/password_change.php — Đổi mật khẩu nhân viên đang đăng nhập
require_once __DIR__ . '/../core/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Chỉ hỗ trợ POST.', [], 405);
}

$user  = require_login(true);
$input = get_json_input();

$oldPass = (string)($input['MatKhauCu'] ?? '');
$newPass = (string)($input['MatKhauMoi'] ?? '');

if ($oldPass === '' || $newPass === '') {
    json_response(false, 'Vui lòng nhập đầy đủ mật khẩu cũ và mật khẩu mới.', [], 400);
}
if (strlen($newPass) < 4) {
    json_response(false, 'Mật khẩu mới phải có ít nhất 4 ký tự.', [], 400);
}

$nv = db_fetch_one("SELECT MaNV, MatKhau FROM nhanvien WHERE MaNV = ?", [$user['MaNV']]);
if (!$nv || !password_verify($oldPass, $nv['MatKhau'])) {
    json_response(false, 'Mật khẩu hiện tại không đúng.', [], 401);
}

$hash = password_hash($newPass, PASSWORD_DEFAULT);
db_execute("UPDATE nhanvien SET MatKhau = ? WHERE MaNV = ?", [$hash, $user['MaNV']]);

json_response(true, 'Đổi mật khẩu thành công.');
