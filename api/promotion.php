<?php
// api/promotion.php — Danh sách, kiểm tra và CRUD khuyến mại
require_once __DIR__ . '/../core/auth.php';

require_login(true);
$method = $_SERVER['REQUEST_METHOD'];

/**
 * Tính số tiền giảm cho 1 khuyến mại dựa trên TongTienTruocGiam
 */
function calc_promo_discount(array $km, float $subtotal): float {
    if ($subtotal < (float)$km['DonToiThieu']) {
        return 0.0;
    }
    if ($km['HinhThucGiam'] === 'PhanTram') {
        $dis = round(($subtotal * (float)$km['GiaTriGiam'] / 100) / 1000) * 1000;
        if ((float)$km['GiamToiDa'] > 0) {
            $dis = min($dis, (float)$km['GiamToiDa']);
        }
        return min($dis, $subtotal);
    }
    // CoDinh
    return min((float)$km['GiaTriGiam'], $subtotal);
}

/**
 * Chuẩn hóa chuỗi datetime từ input (hỗ trợ cả datetime-local "YYYY-MM-DDTHH:MM")
 */
function normalize_promo_datetime(string $raw): ?string {
    $raw = trim($raw);
    if ($raw === '') {
        return null;
    }
    $raw = str_replace('T', ' ', $raw);
    $ts = strtotime($raw);
    if ($ts === false) {
        return null;
    }
    return date('Y-m-d H:i:s', $ts);
}

/**
 * Kiểm tra & chuẩn hóa dữ liệu đầu vào khi tạo / cập nhật khuyến mại
 */
function validate_promo_input(array $input): array {
    $maKM        = strtoupper(trim($input['MaKM'] ?? ''));
    $tenKM       = trim($input['TenKM'] ?? '');
    $hinhThuc    = trim($input['HinhThucGiam'] ?? '');
    $giaTriGiam  = filter_var($input['GiaTriGiam'] ?? null, FILTER_VALIDATE_FLOAT);
    $donToiThieu = filter_var($input['DonToiThieu'] ?? 0, FILTER_VALIDATE_FLOAT);
    $giamToiDa   = filter_var($input['GiamToiDa'] ?? 0, FILTER_VALIDATE_FLOAT);
    $thoiGianMo  = normalize_promo_datetime((string)($input['ThoiGianMo'] ?? ''));
    $thoiGianDong = normalize_promo_datetime((string)($input['ThoiGianDong'] ?? ''));
    $trangThai   = trim($input['TrangThai'] ?? 'HoatDong');

    if ($maKM === '' || $tenKM === '') {
        json_response(false, 'Mã khuyến mại và tên khuyến mại không được để trống.', [], 400);
    }
    if (strlen($maKM) > 30) {
        json_response(false, 'Mã khuyến mại tối đa 30 ký tự.', [], 400);
    }
    if (!in_array($hinhThuc, ['PhanTram', 'CoDinh'], true)) {
        json_response(false, 'Hình thức giảm phải là PhanTram hoặc CoDinh.', [], 400);
    }
    if ($giaTriGiam === false || $giaTriGiam <= 0) {
        json_response(false, 'Giá trị giảm phải lớn hơn 0.', [], 400);
    }
    if ($hinhThuc === 'PhanTram' && $giaTriGiam > 100) {
        json_response(false, 'Giảm theo phần trăm không được vượt quá 100%.', [], 400);
    }
    if ($donToiThieu === false || $donToiThieu < 0) {
        json_response(false, 'Đơn tối thiểu không hợp lệ.', [], 400);
    }
    if ($giamToiDa === false || $giamToiDa < 0) {
        json_response(false, 'Giảm tối đa không hợp lệ.', [], 400);
    }
    if ($hinhThuc === 'CoDinh') {
        $giamToiDa = $giaTriGiam;
    }
    if ($thoiGianMo === null || $thoiGianDong === null) {
        json_response(false, 'Vui lòng chọn đầy đủ thời gian mở và thời gian đóng hợp lệ.', [], 400);
    }
    if (strtotime($thoiGianDong) <= strtotime($thoiGianMo)) {
        json_response(false, 'Thời gian đóng phải lớn hơn thời gian mở.', [], 400);
    }
    if (!in_array($trangThai, ['HoatDong', 'Ngung'], true)) {
        json_response(false, 'Trạng thái khuyến mại không hợp lệ.', [], 400);
    }

    return [
        'MaKM'         => $maKM,
        'TenKM'        => $tenKM,
        'HinhThucGiam' => $hinhThuc,
        'GiaTriGiam'   => $giaTriGiam,
        'DonToiThieu'  => $donToiThieu,
        'GiamToiDa'    => $giamToiDa,
        'ThoiGianMo'   => $thoiGianMo,
        'ThoiGianDong' => $thoiGianDong,
        'TrangThai'    => $trangThai,
    ];
}

switch ($method) {
    case 'GET':
        if (isset($_GET['all']) && $_GET['all'] === '1') {
            $all = db_fetch_all(
                "SELECT * FROM khuyenmai ORDER BY TrangThai ASC, ThoiGianDong DESC, MaKM ASC"
            );
            json_response(true, '', ['data' => $all]);
        }

        $code  = trim($_GET['code'] ?? '');
        $total = (float)($_GET['total'] ?? 0);

        if ($code !== '') {
            $km = db_fetch_one(
                "SELECT * FROM khuyenmai
                 WHERE MaKM = ? AND TrangThai = 'HoatDong'
                   AND NOW() BETWEEN ThoiGianMo AND ThoiGianDong",
                [$code]
            );
            if (!$km) {
                json_response(false, 'Mã khuyến mại không tồn tại hoặc đã hết hạn.', [], 404);
            }
            if ($total < (float)$km['DonToiThieu']) {
                json_response(
                    false,
                    'Đơn tối thiểu phải từ ' . number_format((float)$km['DonToiThieu'], 0, ',', '.') . ' đ để áp dụng mã này.',
                    [],
                    400
                );
            }
            $discount = calc_promo_discount($km, $total);
            json_response(true, 'Áp dụng khuyến mại hợp lệ.', [
                'data'     => $km,
                'discount' => $discount,
            ]);
        }

        $list = db_fetch_all(
            "SELECT * FROM khuyenmai
             WHERE TrangThai = 'HoatDong'
               AND NOW() BETWEEN ThoiGianMo AND ThoiGianDong
             ORDER BY DonToiThieu ASC"
        );
        json_response(true, '', ['data' => $list]);

    case 'POST':
        require_manager_unlocked(true);
        $data = validate_promo_input(get_json_input());

        if (db_fetch_one("SELECT MaKM FROM khuyenmai WHERE MaKM = ?", [$data['MaKM']])) {
            json_response(false, 'Mã khuyến mại đã tồn tại.', [], 409);
        }

        try {
            db_execute(
                "INSERT INTO khuyenmai
                 (MaKM, TenKM, HinhThucGiam, GiaTriGiam, DonToiThieu, GiamToiDa, ThoiGianMo, ThoiGianDong, TrangThai)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $data['MaKM'],
                    $data['TenKM'],
                    $data['HinhThucGiam'],
                    $data['GiaTriGiam'],
                    $data['DonToiThieu'],
                    $data['GiamToiDa'],
                    $data['ThoiGianMo'],
                    $data['ThoiGianDong'],
                    $data['TrangThai'],
                ]
            );
            json_response(true, "Thêm khuyến mại {$data['MaKM']} thành công.", ['MaKM' => $data['MaKM']], 201);
        } catch (PDOException $e) {
            error_log("Promotion INSERT Error: " . $e->getMessage());
            json_response(false, 'Lỗi khi thêm khuyến mại.', [], 500);
        }

    case 'PUT':
        require_manager_unlocked(true);
        $data = validate_promo_input(get_json_input());

        if (!db_fetch_one("SELECT MaKM FROM khuyenmai WHERE MaKM = ?", [$data['MaKM']])) {
            json_response(false, 'Không tìm thấy khuyến mại để cập nhật.', [], 404);
        }

        try {
            db_execute(
                "UPDATE khuyenmai
                 SET TenKM = ?, HinhThucGiam = ?, GiaTriGiam = ?, DonToiThieu = ?, GiamToiDa = ?,
                     ThoiGianMo = ?, ThoiGianDong = ?, TrangThai = ?
                 WHERE MaKM = ?",
                [
                    $data['TenKM'],
                    $data['HinhThucGiam'],
                    $data['GiaTriGiam'],
                    $data['DonToiThieu'],
                    $data['GiamToiDa'],
                    $data['ThoiGianMo'],
                    $data['ThoiGianDong'],
                    $data['TrangThai'],
                    $data['MaKM'],
                ]
            );
            json_response(true, "Cập nhật khuyến mại {$data['MaKM']} thành công.");
        } catch (PDOException $e) {
            error_log("Promotion UPDATE Error: " . $e->getMessage());
            json_response(false, 'Lỗi khi cập nhật khuyến mại.', [], 500);
        }

    case 'PATCH':
        require_manager_unlocked(true);
        $input     = get_json_input();
        $maKM      = strtoupper(trim($input['MaKM'] ?? ''));
        $trangThai = trim($input['TrangThai'] ?? '');

        if ($maKM === '' || !in_array($trangThai, ['HoatDong', 'Ngung'], true)) {
            json_response(false, 'Thiếu MaKM hoặc TrangThai không hợp lệ.', [], 400);
        }
        if (!db_fetch_one("SELECT MaKM FROM khuyenmai WHERE MaKM = ?", [$maKM])) {
            json_response(false, 'Không tìm thấy khuyến mại.', [], 404);
        }

        db_execute("UPDATE khuyenmai SET TrangThai = ? WHERE MaKM = ?", [$trangThai, $maKM]);
        $label = $trangThai === 'HoatDong' ? 'Đang hoạt động' : 'Ngừng áp dụng';
        json_response(true, "Đã chuyển khuyến mại {$maKM} sang {$label}.");

    case 'DELETE':
        require_manager_unlocked(true);
        $input = get_json_input();
        $maKM  = strtoupper(trim($input['MaKM'] ?? $_GET['makm'] ?? $_GET['id'] ?? ''));

        if ($maKM === '') {
            json_response(false, 'Thiếu mã khuyến mại.', [], 400);
        }
        if (!db_fetch_one("SELECT MaKM FROM khuyenmai WHERE MaKM = ?", [$maKM])) {
            json_response(false, 'Không tìm thấy khuyến mại để xóa.', [], 404);
        }

        try {
            db_execute("DELETE FROM khuyenmai WHERE MaKM = ?", [$maKM]);
            json_response(true, "Xóa khuyến mại {$maKM} thành công.");
        } catch (PDOException $e) {
            if (str_contains($e->getMessage(), 'foreign key constraint fails')) {
                json_response(
                    false,
                    'Không thể xóa: khuyến mại đã được áp dụng trong hóa đơn. Hãy chuyển trạng thái sang Ngừng áp dụng.',
                    [],
                    409
                );
            }
            error_log("Promotion DELETE Error: " . $e->getMessage());
            json_response(false, 'Lỗi khi xóa khuyến mại.', [], 500);
        }

    default:
        json_response(false, 'Phương thức không được hỗ trợ.', [], 405);
}
