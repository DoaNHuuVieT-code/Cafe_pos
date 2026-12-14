<?php
// core/auth.php — Quản lý Session, Đăng nhập, Ca làm việc và Mã PIN quản lý
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/query.php';
require_once __DIR__ . '/support.php';

date_default_timezone_set(APP_TIMEZONE);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Lấy thông tin nhân viên đang đăng nhập từ session (hoặc null)
 */
function current_user(): ?array {
    if (empty($_SESSION['user']['MaNV'])) {
        return null;
    }
    return $_SESSION['user'];
}

/**
 * Đăng nhập nhân viên và lưu vào session
 */
function login_user(array $nv): void {
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'MaNV'  => $nv['MaNV'],
        'TenNV' => $nv['TenNV'],
    ];
}

/**
 * Đăng xuất (xóa session)
 */
function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

/**
 * Lấy ca làm việc đang mở hiện tại trong hệ thống (nếu có)
 */
function get_open_shift(): ?array {
    $shift = db_fetch_one(
        "SELECT c.*, nv.TenNV
         FROM calamviec c
         JOIN nhanvien nv ON c.MaNV = nv.MaNV
         WHERE c.TrangThai = 'DangMo' AND c.ThoiGianDong IS NULL
         ORDER BY c.MaCa DESC
         LIMIT 1"
    );
    if ($shift) {
        $shift['MaCaHienThi'] = format_ma_ca((int)$shift['MaCa'], $shift['ThoiGianMo']);
    }
    return $shift;
}

/**
 * Bắt buộc đã đăng nhập
 */
function require_login(bool $isApi = false): array {
    $user = current_user();
    if (!$user) {
        if ($isApi) {
            json_response(false, 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.', [], 401);
        }
        header('Location: login.php');
        exit;
    }
    return $user;
}

/**
 * Bắt buộc phải có ca làm việc đang mở và đúng nhân viên phụ trách ca đó
 */
function require_open_shift(bool $isApi = false): array {
    $user  = require_login($isApi);
    $shift = get_open_shift();
    if (!$shift) {
        if ($isApi) {
            json_response(false, 'Chưa có ca làm việc nào đang mở. Vui lòng mở ca trước khi bán hàng.', [], 409);
        }
        header('Location: shift.php');
        exit;
    }
    if ($shift['MaNV'] !== $user['MaNV']) {
        $msg = "Ca làm việc {$shift['MaCaHienThi']} hiện đang do nhân viên {$shift['MaNV']} — {$shift['TenNV']} phụ trách. Vui lòng đăng nhập đúng tài khoản này hoặc đóng ca trước khi đổi nhân viên.";
        if ($isApi) {
            json_response(false, $msg, [], 403);
        }
        logout_user();
        header('Location: login.php');
        exit;
    }
    return $shift;
}

/**
 * Kiểm tra phiên hiện tại đã mở khóa chế độ chỉnh sửa (nhập mã PIN chủ quán) chưa
 */
function is_manager_unlocked(): bool {
    return !empty($_SESSION['manager_unlocked']);
}

/**
 * Lấy trạng thái số lần nhập sai & khóa tạm thời của Mã PIN quản lý (lưu trong Session)
 */
function get_manager_pin_attempt_state(): array {
    if (empty($_SESSION['manager_pin_attempts'])) {
        return ['count' => 0, 'locked_until' => 0, 'remaining_lock' => 0, 'is_locked' => false];
    }
    $rec         = $_SESSION['manager_pin_attempts'];
    $count       = (int)($rec['count'] ?? 0);
    $lockedUntil = (int)($rec['locked_until'] ?? 0);
    $now         = time();

    if ($lockedUntil > 0 && $now >= $lockedUntil) {
        unset($_SESSION['manager_pin_attempts']);
        return ['count' => 0, 'locked_until' => 0, 'remaining_lock' => 0, 'is_locked' => false];
    }

    $remaining = $lockedUntil > $now ? ($lockedUntil - $now) : 0;
    return [
        'count'          => $count,
        'locked_until'   => $lockedUntil,
        'remaining_lock' => $remaining,
        'is_locked'      => $remaining > 0,
    ];
}

/**
 * Xác thực mã PIN chủ quán (so sánh với mã băm bcrypt) kèm giới hạn số lần nhập sai
 * Trả về: ['success' => bool, 'message' => string, 'locked' => bool, 'remaining_lock' => int]
 */
function unlock_manager_mode(string $pin): array {
    $state = get_manager_pin_attempt_state();
    if ($state['is_locked']) {
        $mins = intdiv($state['remaining_lock'], 60);
        $secs = $state['remaining_lock'] % 60;
        $wait = $mins > 0 ? "{$mins} phút {$secs} giây" : "{$secs} giây";
        return [
            'success'        => false,
            'message'        => "Nhập sai mã PIN quá " . MANAGER_PIN_MAX_ATTEMPTS . " lần. Vui lòng thử lại sau {$wait}.",
            'locked'         => true,
            'remaining_lock' => $state['remaining_lock'],
        ];
    }

    if (password_verify(trim($pin), (string)MANAGER_EDIT_PIN_HASH)) {
        unset($_SESSION['manager_pin_attempts']);
        $_SESSION['manager_unlocked'] = true;
        return [
            'success'        => true,
            'message'        => 'Đã mở khóa chế độ chỉnh sửa thực đơn.',
            'locked'         => false,
            'remaining_lock' => 0,
        ];
    }

    $count       = $state['count'] + 1;
    $lockedUntil = $count >= MANAGER_PIN_MAX_ATTEMPTS ? (time() + MANAGER_PIN_LOCK_SECONDS) : 0;
    $_SESSION['manager_pin_attempts'] = [
        'count'        => $count,
        'locked_until' => $lockedUntil,
    ];

    if ($lockedUntil > 0) {
        $mins = intdiv(MANAGER_PIN_LOCK_SECONDS, 60);
        return [
            'success'        => false,
            'message'        => "Bạn đã nhập sai mã PIN {$count}/" . MANAGER_PIN_MAX_ATTEMPTS . " lần. Tạm khóa thử PIN trong {$mins} phút.",
            'locked'         => true,
            'remaining_lock' => MANAGER_PIN_LOCK_SECONDS,
        ];
    }

    $left = MANAGER_PIN_MAX_ATTEMPTS - $count;
    return [
        'success'        => false,
        'message'        => "Mã PIN quản lý không đúng. (Sai {$count}/" . MANAGER_PIN_MAX_ATTEMPTS . " lần — còn {$left} lần thử)",
        'locked'         => false,
        'remaining_lock' => 0,
    ];
}

/**
 * Khóa lại chế độ chỉnh sửa thực đơn
 */
function lock_manager_mode(): void {
    unset($_SESSION['manager_unlocked']);
}

/**
 * Bắt buộc đã mở khóa bằng mã PIN chủ quán trước khi thêm/sửa/xóa thực đơn
 */
function require_manager_unlocked(bool $isApi = true): void {
    require_login($isApi);
    if (!is_manager_unlocked()) {
        if ($isApi) {
            json_response(
                false,
                'Chức năng chỉnh sửa thực đơn đang bị khóa. Nhân viên chỉ được phép đổi trạng thái Còn hàng / Hết hàng. Vui lòng mở khóa bằng mã PIN quản lý.',
                ['require_pin' => true],
                403
            );
        }
        header('Location: menu.php');
        exit;
    }
}
