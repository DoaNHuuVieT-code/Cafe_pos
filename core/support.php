<?php
// core/support.php — Các hàm hỗ trợ dùng chung cho API và View

/**
 * Trả về JSON response chuẩn và kết thúc script
 */
function json_response(bool $success, string $message = '', array $extra = [], int $statusCode = 200): never {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    $payload = ['success' => $success];
    if ($message !== '') {
        $payload['message'] = $message;
    }
    echo json_encode(array_merge($payload, $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Đọc JSON body từ request (fallback về $_POST nếu không phải JSON)
 */
function get_json_input(): array {
    $raw = file_get_contents('php://input');
    if ($raw !== false && $raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return $_POST;
}

/**
 * Định dạng mã ca hiển thị: CA-ddmmyy-XX
 */
function format_ma_ca(int $maCa, ?string $thoiGianMo = null): string {
    $ts = $thoiGianMo ? strtotime($thoiGianMo) : time();
    $datePart = date('dmy', $ts ?: time());
    return sprintf('CA-%s-%02d', $datePart, $maCa);
}

/**
 * Escape HTML an toàn khi render PHP template
 */
function e(?string $str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}
