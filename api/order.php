<?php
// api/order.php — Tạo đơn hàng, thanh toán, lưu tạm, hủy đơn và xem chi tiết hóa đơn
require_once __DIR__ . '/../core/auth.php';

$shift  = require_open_shift(true);
$method = $_SERVER['REQUEST_METHOD'];

/**
 * Lấy chi tiết đầy đủ 1 hóa đơn (kèm món, topping, khuyến mại)
 */
function get_order_detail(int $maDon): ?array {
    $order = db_fetch_one(
        "SELECT h.*, c.MaNV, nv.TenNV, c.ThoiGianMo
         FROM hoadon h
         JOIN calamviec c ON h.MaCa = c.MaCa
         JOIN nhanvien nv ON c.MaNV = nv.MaNV
         WHERE h.MaDon = ?",
        [$maDon]
    );
    if (!$order) {
        return null;
    }
    $order['MaCaHienThi'] = format_ma_ca((int)$order['MaCa'], $order['ThoiGianMo']);

    $items = db_fetch_all(
        "SELECT ct.*, bt.MaMon, bt.MaSize, m.TenMon
         FROM chitiethoadon ct
         JOIN bienthemon bt ON ct.MaBienThe = bt.MaBienThe
         JOIN mon m ON bt.MaMon = m.MaMon
         WHERE ct.MaDon = ?
         ORDER BY ct.MaCTHD",
        [$maDon]
    );

    foreach ($items as &$it) {
        $it['toppings'] = db_fetch_all(
            "SELECT ctp.*, t.TenTopping
             FROM cthd_topping ctp
             JOIN topping t ON ctp.MaTopping = t.MaTopping
             WHERE ctp.MaCTHD = ?
             ORDER BY t.TenTopping",
            [$it['MaCTHD']]
        );
    }
    unset($it);

    $promo = db_fetch_one(
        "SELECT hk.*, km.TenKM, km.HinhThucGiam, km.GiaTriGiam
         FROM hoadon_khuyenmai hk
         JOIN khuyenmai km ON hk.MaKM = km.MaKM
         WHERE hk.MaDon = ?",
        [$maDon]
    );

    $order['items']     = $items;
    $order['promotion'] = $promo;
    return $order;
}

switch ($method) {
    case 'GET':
        if (!empty($_GET['id'])) {
            $detail = get_order_detail((int)$_GET['id']);
            if (!$detail) {
                json_response(false, 'Không tìm thấy hóa đơn.', [], 404);
            }
            json_response(true, '', ['data' => $detail]);
        }

        $orders = db_fetch_all(
            "SELECT h.*,
                    (SELECT COUNT(*) FROM chitiethoadon ct WHERE ct.MaDon = h.MaDon) AS SoDongMon,
                    (SELECT COALESCE(SUM(ct.SoLuongMoiMon), 0) FROM chitiethoadon ct WHERE ct.MaDon = h.MaDon) AS TongSoLy
             FROM hoadon h
             WHERE h.MaCa = ?
             ORDER BY h.MaDon DESC",
            [$shift['MaCa']]
        );

        // Đính kèm danh sách món (và topping) riêng cho các đơn lưu tạm (ChuaThanhToan) để dễ phân biệt
        foreach ($orders as &$ord) {
            if ($ord['TrangThai'] === 'ChuaThanhToan') {
                $ordItems = db_fetch_all(
                    "SELECT ct.MaCTHD, ct.SoLuongMoiMon, ct.GhiChu, bt.MaSize, m.TenMon
                     FROM chitiethoadon ct
                     JOIN bienthemon bt ON ct.MaBienThe = bt.MaBienThe
                     JOIN mon m ON bt.MaMon = m.MaMon
                     WHERE ct.MaDon = ?
                     ORDER BY ct.MaCTHD",
                    [$ord['MaDon']]
                );
                foreach ($ordItems as &$it) {
                    $tps = db_fetch_all(
                        "SELECT t.TenTopping, ctp.SoLuongToppingMoiMon
                         FROM cthd_topping ctp
                         JOIN topping t ON ctp.MaTopping = t.MaTopping
                         WHERE ctp.MaCTHD = ?
                         ORDER BY t.TenTopping",
                        [$it['MaCTHD']]
                    );
                    $it['toppings'] = $tps;
                }
                unset($it);
                $ord['items'] = $ordItems;
            }
        }
        unset($ord);

        json_response(true, '', ['data' => $orders, 'shift' => $shift]);

    case 'POST':
        $input      = get_json_input();
        $action     = trim($input['action'] ?? 'pay'); // 'pay' | 'save'
        $itemsInput = $input['items'] ?? [];
        $ghiChu     = trim($input['GhiChu'] ?? '');
        $phuongThuc = trim($input['PhuongThuc'] ?? 'TienMat');
        $tienKhach  = filter_var($input['TienKhachTra'] ?? 0, FILTER_VALIDATE_FLOAT);

        if (!is_array($itemsInput) || empty($itemsInput)) {
            json_response(false, 'Đơn hàng phải có ít nhất 1 món.', [], 400);
        }
        if (!in_array($action, ['pay', 'save'], true)) {
            json_response(false, 'Action không hợp lệ.', [], 400);
        }
        if ($action === 'pay' && !in_array($phuongThuc, ['TienMat', 'ChuyenKhoan'], true)) {
            json_response(false, 'Phương thức thanh toán không hợp lệ.', [], 400);
        }

        $pdo = DB::connect();
        try {
            $pdo->beginTransaction();

            $computedItems = [];
            $tongTruocGiam = 0.0;

            $stmtBt = $pdo->prepare(
                "SELECT bt.MaBienThe, bt.MaMon, bt.MaSize, bt.GiaMon, m.TenMon, m.TrangThai
                 FROM bienthemon bt
                 JOIN mon m ON bt.MaMon = m.MaMon
                 WHERE bt.MaBienThe = ?"
            );
            $stmtTp = $pdo->prepare(
                "SELECT t.MaTopping, t.TenTopping, t.GiaTopping, mt.SoLuongToiDa
                 FROM mon_topping mt
                 JOIN topping t ON mt.MaTopping = t.MaTopping
                 WHERE mt.MaMon = ? AND mt.MaTopping = ? AND t.TrangThai = 'DangBan'"
            );

            foreach ($itemsInput as $row) {
                $maBienThe = (int)($row['MaBienThe'] ?? 0);
                $qty       = (int)($row['SoLuongMoiMon'] ?? 0);
                $itemNote  = trim($row['GhiChu'] ?? '');
                $tpsIn     = $row['toppings'] ?? [];

                if ($maBienThe <= 0 || $qty <= 0) {
                    throw new RuntimeException('Dữ liệu món hoặc số lượng không hợp lệ.');
                }

                $stmtBt->execute([$maBienThe]);
                $bt = $stmtBt->fetch();
                if (!$bt || $bt['TrangThai'] !== 'DangBan') {
                    throw new RuntimeException('Món đã ngừng bán hoặc không tồn tại.');
                }

                $donGia    = (float)$bt['GiaMon'];
                $tpPerCup  = 0.0;
                $validTps  = [];

                if (is_array($tpsIn)) {
                    foreach ($tpsIn as $tpRow) {
                        $maTp  = trim($tpRow['MaTopping'] ?? '');
                        $tpQty = (int)($tpRow['SoLuongToppingMoiMon'] ?? 0);
                        if ($maTp === '' || $tpQty <= 0) continue;

                        $stmtTp->execute([$bt['MaMon'], $maTp]);
                        $tpDb = $stmtTp->fetch();
                        if (!$tpDb) {
                            throw new RuntimeException("Topping $maTp không áp dụng cho món {$bt['TenMon']}.");
                        }
                        if ($tpQty > (int)$tpDb['SoLuongToiDa']) {
                            throw new RuntimeException("Topping {$tpDb['TenTopping']} vượt quá số lượng tối đa ({$tpDb['SoLuongToiDa']}).");
                        }
                        $tpGia = (float)$tpDb['GiaTopping'];
                        $tpPerCup += $tpGia * $tpQty;
                        $validTps[] = [
                            'MaTopping' => $maTp,
                            'SoLuong'   => $tpQty,
                            'DonGia'    => $tpGia,
                        ];
                    }
                }

                // Công thức chuẩn: (DonGia + TienTopping mỗi ly) * SoLuongMoiMon
                $thanhTien = ($donGia + $tpPerCup) * $qty;
                $tongTruocGiam += $thanhTien;

                $computedItems[] = [
                    'MaBienThe'   => $maBienThe,
                    'SoLuong'     => $qty,
                    'DonGia'      => $donGia,
                    'TienTopping' => $tpPerCup,
                    'ThanhTien'   => $thanhTien,
                    'GhiChu'      => $itemNote !== '' ? $itemNote : null,
                    'toppings'    => $validTps,
                ];
            }

            // Tự động chọn khuyến mại đang hoạt động có mức giảm cao nhất
            $maKM       = '';
            $soTienGiam = 0.0;
            $activePromos = $pdo->query(
                "SELECT * FROM khuyenmai
                 WHERE TrangThai = 'HoatDong'
                   AND NOW() BETWEEN ThoiGianMo AND ThoiGianDong"
            )->fetchAll();

            foreach ($activePromos as $km) {
                if ($tongTruocGiam < (float)$km['DonToiThieu']) {
                    continue;
                }
                if ($km['HinhThucGiam'] === 'PhanTram') {
                    $dis = round(($tongTruocGiam * (float)$km['GiaTriGiam'] / 100) / 1000) * 1000;
                    if ((float)$km['GiamToiDa'] > 0) {
                        $dis = min($dis, (float)$km['GiamToiDa']);
                    }
                } else {
                    $dis = (float)$km['GiaTriGiam'];
                }
                $dis = min($dis, $tongTruocGiam);
                if ($dis > $soTienGiam) {
                    $soTienGiam = $dis;
                    $maKM       = $km['MaKM'];
                }
            }

            $tienThanhToan = max(0.0, $tongTruocGiam - $soTienGiam);

            // Xử lý thanh toán ngay hoặc lưu tạm (ChuaThanhToan)
            if ($action === 'pay') {
                $trangThai = 'DaThanhToan';
                $thoiDiemTT = date('Y-m-d H:i:s');
                if ($phuongThuc === 'TienMat') {
                    if ($tienKhach === false || $tienKhach < $tienThanhToan) {
                        throw new RuntimeException('Tiền khách trả phải lớn hơn hoặc bằng số tiền cần thanh toán.');
                    }
                    $tienThoi = $tienKhach - $tienThanhToan;
                } else {
                    $tienKhach = $tienThanhToan;
                    $tienThoi  = 0.0;
                }
            } else {
                $trangThai  = 'ChuaThanhToan';
                $thoiDiemTT = null;
                $phuongThuc = null;
                $tienKhach  = 0.0;
                $tienThoi   = 0.0;
            }

            $stmtHd = $pdo->prepare(
                "INSERT INTO hoadon
                 (ThoiDiemTao, ThoiDiemThanhToan, TrangThai, PhuongThuc, TienKhachTra, TienThoi, TongTienTruocGiam, TienThanhToan, MaCa, GhiChu)
                 VALUES (NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmtHd->execute([
                $thoiDiemTT,
                $trangThai,
                $phuongThuc,
                $tienKhach,
                $tienThoi,
                $tongTruocGiam,
                $tienThanhToan,
                $shift['MaCa'],
                $ghiChu !== '' ? $ghiChu : null,
            ]);
            $maDon = (int)$pdo->lastInsertId();

            $stmtCthd = $pdo->prepare(
                "INSERT INTO chitiethoadon (MaDon, MaBienThe, SoLuongMoiMon, DonGia, TienTopping, ThanhTien, GhiChu)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmtCthdTp = $pdo->prepare(
                "INSERT INTO cthd_topping (MaCTHD, MaTopping, SoLuongToppingMoiMon, DonGia)
                 VALUES (?, ?, ?, ?)"
            );

            foreach ($computedItems as $it) {
                $stmtCthd->execute([
                    $maDon,
                    $it['MaBienThe'],
                    $it['SoLuong'],
                    $it['DonGia'],
                    $it['TienTopping'],
                    $it['ThanhTien'],
                    $it['GhiChu'],
                ]);
                $maCTHD = (int)$pdo->lastInsertId();

                foreach ($it['toppings'] as $tp) {
                    $stmtCthdTp->execute([$maCTHD, $tp['MaTopping'], $tp['SoLuong'], $tp['DonGia']]);
                }
            }

            if ($maKM !== '' && $soTienGiam > 0) {
                $pdo->prepare("INSERT INTO hoadon_khuyenmai (MaDon, MaKM, SoTienDaGiam) VALUES (?, ?, ?)")
                    ->execute([$maDon, $maKM, $soTienGiam]);
            }

            $pdo->commit();

            $detail = get_order_detail($maDon);
            json_response(true, $action === 'pay' ? 'Thanh toán thành công.' : 'Đã lưu tạm đơn chưa thanh toán.', [
                'data' => $detail,
            ], 201);
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            json_response(false, $e->getMessage(), [], 400);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log("Order INSERT Error: " . $e->getMessage());
            json_response(false, 'Lỗi hệ thống khi tạo đơn hàng.', [], 500);
        }

    case 'PUT':
        $input  = get_json_input();
        $maDon  = (int)($input['MaDon'] ?? 0);
        $action = trim($input['action'] ?? '');

        if ($maDon <= 0) {
            json_response(false, 'Thiếu mã đơn hàng.', [], 400);
        }

        $hd = db_fetch_one("SELECT * FROM hoadon WHERE MaDon = ? AND MaCa = ?", [$maDon, $shift['MaCa']]);
        if (!$hd) {
            json_response(false, 'Không tìm thấy đơn hàng trong ca hiện tại.', [], 404);
        }
        if ($hd['TrangThai'] !== 'ChuaThanhToan') {
            json_response(false, 'Chỉ thao tác được với đơn đang ở trạng thái Chưa thanh toán.', [], 409);
        }

        if ($action === 'cancel') {
            db_execute("UPDATE hoadon SET TrangThai = 'DaHuy' WHERE MaDon = ?", [$maDon]);
            json_response(true, 'Đã hủy đơn hàng #' . $maDon . '.');
        }

        if ($action === 'pay') {
            $phuongThuc = trim($input['PhuongThuc'] ?? 'TienMat');
            $tienKhach  = filter_var($input['TienKhachTra'] ?? 0, FILTER_VALIDATE_FLOAT);
            $canTT      = (float)$hd['TienThanhToan'];

            if (!in_array($phuongThuc, ['TienMat', 'ChuyenKhoan'], true)) {
                json_response(false, 'Phương thức thanh toán không hợp lệ.', [], 400);
            }
            if ($phuongThuc === 'TienMat') {
                if ($tienKhach === false || $tienKhach < $canTT) {
                    json_response(false, 'Tiền khách trả phải lớn hơn hoặc bằng số tiền cần thanh toán.', [], 400);
                }
                $tienThoi = $tienKhach - $canTT;
            } else {
                $tienKhach = $canTT;
                $tienThoi  = 0.0;
            }

            db_execute(
                "UPDATE hoadon
                 SET TrangThai = 'DaThanhToan', PhuongThuc = ?, TienKhachTra = ?, TienThoi = ?, ThoiDiemThanhToan = NOW()
                 WHERE MaDon = ?",
                [$phuongThuc, $tienKhach, $tienThoi, $maDon]
            );
            json_response(true, 'Thanh toán đơn hàng #' . $maDon . ' thành công.', [
                'data' => get_order_detail($maDon),
            ]);
        }

        json_response(false, 'Action không hợp lệ (pay / cancel).', [], 400);

    default:
        json_response(false, 'Phương thức không được hỗ trợ.', [], 405);
}
