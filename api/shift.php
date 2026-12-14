<?php
// api/shift.php — Quản lý Ca làm việc (Mở ca, Theo dõi ca hiện tại, Đóng ca & Đối chiếu tiền mặt)
require_once __DIR__ . '/../core/auth.php';

$user   = require_login(true);
$method = $_SERVER['REQUEST_METHOD'];

/**
 * Tính tổng hợp doanh thu & đối chiếu tiền mặt cho 1 ca
 */
function get_shift_summary(array $shift): array {
    $maCa = (int)$shift['MaCa'];
    $agg  = db_fetch_one(
        "SELECT
            COUNT(*) AS TongDon,
            SUM(CASE WHEN TrangThai = 'DaThanhToan' THEN 1 ELSE 0 END) AS DonDaThanhToan,
            SUM(CASE WHEN TrangThai = 'ChuaThanhToan' THEN 1 ELSE 0 END) AS DonChuaThanhToan,
            SUM(CASE WHEN TrangThai = 'DaHuy' THEN 1 ELSE 0 END) AS DonDaHuy,
            COALESCE(SUM(CASE WHEN TrangThai = 'DaThanhToan' AND PhuongThuc = 'TienMat' THEN TienThanhToan ELSE 0 END), 0) AS DoanhThuTienMat,
            COALESCE(SUM(CASE WHEN TrangThai = 'DaThanhToan' AND PhuongThuc = 'ChuyenKhoan' THEN TienThanhToan ELSE 0 END), 0) AS DoanhThuChuyenKhoan,
            COALESCE(SUM(CASE WHEN TrangThai = 'DaThanhToan' THEN TienThanhToan ELSE 0 END), 0) AS TongDoanhThu
         FROM hoadon
         WHERE MaCa = ?",
        [$maCa]
    );

    $tienDauCa       = (float)$shift['TienDauCa'];
    $doanhThuTienMat = (float)($agg['DoanhThuTienMat'] ?? 0);
    $tienKyVong      = $tienDauCa + $doanhThuTienMat;
    $tienCuoiCa      = $shift['TienCuoiCa'] !== null ? (float)$shift['TienCuoiCa'] : null;
    $chenhLech       = $tienCuoiCa !== null ? ($tienCuoiCa - $tienKyVong) : null;

    return array_merge($shift, [
        'MaCaHienThi'         => format_ma_ca($maCa, $shift['ThoiGianMo']),
        'TongDon'             => (int)($agg['TongDon'] ?? 0),
        'DonDaThanhToan'      => (int)($agg['DonDaThanhToan'] ?? 0),
        'DonChuaThanhToan'    => (int)($agg['DonChuaThanhToan'] ?? 0),
        'DonDaHuy'            => (int)($agg['DonDaHuy'] ?? 0),
        'DoanhThuTienMat'     => $doanhThuTienMat,
        'DoanhThuChuyenKhoan' => (float)($agg['DoanhThuChuyenKhoan'] ?? 0),
        'TongDoanhThu'        => (float)($agg['TongDoanhThu'] ?? 0),
        'TienKyVong'          => $tienKyVong,
        'ChenhLech'           => $chenhLech,
    ]);
}

switch ($method) {
    case 'GET':
        $openShift = get_open_shift();
        $history   = db_fetch_all(
            "SELECT c.*, nv.TenNV
             FROM calamviec c
             JOIN nhanvien nv ON c.MaNV = nv.MaNV
             WHERE c.TrangThai = 'DaDong'
             ORDER BY c.MaCa DESC
             LIMIT 10"
        );
        $historySummary = array_map('get_shift_summary', $history);

        json_response(true, '', [
            'current_user' => $user,
            'open_shift'   => $openShift ? get_shift_summary($openShift) : null,
            'history'      => $historySummary,
        ]);

    case 'POST':
        $input  = get_json_input();
        $action = trim($input['action'] ?? 'open');

        if ($action === 'open') {
            $maNV      = $user['MaNV'];
            $tienDauCa = filter_var($input['TienDauCa'] ?? 0, FILTER_VALIDATE_FLOAT);

            if ($tienDauCa === false || $tienDauCa < 0) {
                json_response(false, 'Tiền đầu ca không hợp lệ.', [], 400);
            }

            $nv = db_fetch_one("SELECT MaNV, TenNV FROM nhanvien WHERE MaNV = ?", [$maNV]);
            if (!$nv) {
                json_response(false, 'Nhân viên không tồn tại.', [], 404);
            }

            $pdo = DB::connect();
            try {
                $pdo->beginTransaction();

                // Khóa dòng ca đang mở trong Transaction (FOR UPDATE) kết hợp chỉ mục duy nhất uk_one_open_shift
                $existing = $pdo->query(
                    "SELECT MaCa FROM calamviec WHERE TrangThai = 'DangMo' FOR UPDATE"
                )->fetch();
                if ($existing) {
                    $pdo->rollBack();
                    json_response(false, 'Hiện đang có ca chưa đóng. Vui lòng đóng ca hiện tại trước khi mở ca mới.', [], 409);
                }

                $stmtIns = $pdo->prepare(
                    "INSERT INTO calamviec (ThoiGianMo, TienDauCa, MaNV, TrangThai) VALUES (NOW(), ?, ?, 'DangMo')"
                );
                $stmtIns->execute([$tienDauCa, $maNV]);
                $newId = (int)$pdo->lastInsertId();

                $pdo->commit();
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                // Mã lỗi 1062 (SQLSTATE 23000): vi phạm chỉ mục duy nhất uk_one_open_shift
                if ($e->getCode() === '23000' || str_contains($e->getMessage(), 'uk_one_open_shift')) {
                    json_response(false, 'Hiện đang có ca chưa đóng. Vui lòng đóng ca hiện tại trước khi mở ca mới.', [], 409);
                }
                error_log("Shift OPEN Error: " . $e->getMessage());
                json_response(false, 'Lỗi hệ thống khi mở ca làm việc.', [], 500);
            }

            $created = db_fetch_one(
                "SELECT c.*, nv.TenNV FROM calamviec c JOIN nhanvien nv ON c.MaNV = nv.MaNV WHERE c.MaCa = ?",
                [$newId]
            );

            json_response(true, 'Mở ca làm việc thành công.', [
                'shift' => get_shift_summary($created),
            ], 201);
        }

        if ($action === 'close') {
            $openShift = get_open_shift();
            if (!$openShift) {
                json_response(false, 'Không có ca làm việc nào đang mở.', [], 404);
            }

            $tienCuoiCa = filter_var($input['TienCuoiCa'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($tienCuoiCa === false || $tienCuoiCa < 0) {
                json_response(false, 'Vui lòng nhập số tiền thực tế cuối ca hợp lệ (>= 0).', [], 400);
            }

            $summary = get_shift_summary($openShift);
            if ($summary['DonChuaThanhToan'] > 0) {
                json_response(
                    false,
                    "Còn {$summary['DonChuaThanhToan']} đơn chưa thanh toán. Vui lòng thanh toán hoặc hủy trước khi đóng ca.",
                    [],
                    409
                );
            }

            db_execute(
                "UPDATE calamviec SET ThoiGianDong = NOW(), TienCuoiCa = ?, TrangThai = 'DaDong' WHERE MaCa = ?",
                [$tienCuoiCa, $openShift['MaCa']]
            );

            $closed = db_fetch_one(
                "SELECT c.*, nv.TenNV FROM calamviec c JOIN nhanvien nv ON c.MaNV = nv.MaNV WHERE c.MaCa = ?",
                [$openShift['MaCa']]
            );
            $summaryClosed = get_shift_summary($closed);

            // Đóng ca xong tự động đăng xuất để bàn giao cho ca tiếp theo
            logout_user();

            json_response(true, 'Đóng ca, đối chiếu tiền mặt và đăng xuất thành công.', [
                'shift'      => $summaryClosed,
                'logged_out' => true,
            ]);
        }

        json_response(false, 'Action không hợp lệ (chỉ hỗ trợ open / close).', [], 400);

    default:
        json_response(false, 'Phương thức không được hỗ trợ.', [], 405);
}
