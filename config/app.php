<?php
// config/app.php — Cấu hình ứng dụng cục bộ (múi giờ & bảo mật Mã PIN quản lý)

// Múi giờ chuẩn Việt Nam đồng bộ giữa PHP và MySQL (+07:00)
if (!defined('APP_TIMEZONE')) {
    define('APP_TIMEZONE', 'Asia/Ho_Chi_Minh');
}

// Mã băm bcrypt của Mã PIN quản lý (mặc định môi trường dev: 1234)
// Tạo mã mới bằng: php -r "echo password_hash('PIN_MOI', PASSWORD_DEFAULT);"
if (!defined('MANAGER_EDIT_PIN_HASH')) {
    define('MANAGER_EDIT_PIN_HASH', '$2y$10$9dI9/LsNSdjivpe3l1GERu8akZPuk3mOfVtL4f7f17Cvobjgdq8TS');
}

// Giới hạn số lần nhập sai Mã PIN quản lý liên tiếp trước khi tạm khóa thử PIN
if (!defined('MANAGER_PIN_MAX_ATTEMPTS')) {
    define('MANAGER_PIN_MAX_ATTEMPTS', 5);
}

// Thời gian tạm khóa nhập Mã PIN (giây) — 5 phút
if (!defined('MANAGER_PIN_LOCK_SECONDS')) {
    define('MANAGER_PIN_LOCK_SECONDS', 300);
}
