<?php
// api/menu.php — Thực đơn: danh sách, chi tiết (kèm size & topping) và CRUD món
require_once __DIR__ . '/../core/auth.php';

header('Content-Type: application/json; charset=utf-8');
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $maMon = trim($_GET['mamon'] ?? '');
        $showAll = isset($_GET['all']) && $_GET['all'] === '1';

        // ─── Chi tiết 1 món (kèm sizes + toppings) ───────────────────────
        if ($maMon !== '') {
            $where = $showAll ? "MaMon = ?" : "MaMon = ? AND TrangThai = 'DangBan'";
            $mon = db_fetch_one("SELECT * FROM mon WHERE $where", [$maMon]);
            if (!$mon) {
                json_response(false, 'Không tìm thấy món.', [], 404);
            }

            $sizes = db_fetch_all(
                "SELECT bt.MaBienThe, bt.MaSize, bt.GiaMon, s.ThuTu
                 FROM bienthemon bt
                 JOIN size s ON bt.MaSize = s.MaSize
                 WHERE bt.MaMon = ?
                 ORDER BY s.ThuTu",
                [$maMon]
            );

            $toppings = db_fetch_all(
                "SELECT t.MaTopping, t.TenTopping, t.GiaTopping, mt.SoLuongToiDa
                 FROM mon_topping mt
                 JOIN topping t ON mt.MaTopping = t.MaTopping
                 WHERE mt.MaMon = ? AND t.TrangThai = 'DangBan'
                 ORDER BY t.TenTopping",
                [$maMon]
            );

            $mon['sizes']    = $sizes;
            $mon['toppings'] = $toppings;

            json_response(true, '', ['data' => $mon]);
        }

        // ─── Danh sách tất cả món (kèm giá cơ bản hoặc toàn bộ cho quản lý) ─
        if ($showAll) {
            require_login(true);
            $items = db_fetch_all("SELECT * FROM mon ORDER BY LoaiMon, MaMon");
            $sizes = db_fetch_all("SELECT * FROM size ORDER BY ThuTu");
            $variants = db_fetch_all(
                "SELECT bt.*, s.ThuTu FROM bienthemon bt JOIN size s ON bt.MaSize = s.MaSize ORDER BY bt.MaMon, s.ThuTu"
            );
            $toppings = db_fetch_all("SELECT * FROM topping ORDER BY MaTopping");
            $monToppings = db_fetch_all("SELECT * FROM mon_topping ORDER BY MaMon, MaTopping");

            json_response(true, '', [
                'data'         => $items,
                'sizes'        => $sizes,
                'variants'     => $variants,
                'toppings'     => $toppings,
                'mon_toppings' => $monToppings,
            ]);
        }

        $loai   = trim($_GET['loai'] ?? '');
        $params = [];

        $sql = "SELECT m.MaMon, m.TenMon, m.LoaiMon, m.TrangThai,
                       bt.MaBienThe AS MaBienTheCoban,
                       bt.GiaMon    AS GiaCoban,
                       bt.MaSize    AS SizeCoban
                FROM mon m
                JOIN bienthemon bt ON bt.MaMon = m.MaMon
                JOIN size s ON bt.MaSize = s.MaSize
                WHERE m.TrangThai = 'DangBan'
                  AND s.ThuTu = (
                      SELECT MIN(s2.ThuTu) FROM bienthemon bt2
                      JOIN size s2 ON bt2.MaSize = s2.MaSize
                      WHERE bt2.MaMon = m.MaMon
                  )";

        if ($loai !== '') {
            $sql     .= " AND m.LoaiMon = ?";
            $params[] = $loai;
        }
        $sql .= " ORDER BY m.LoaiMon, m.MaMon";

        $items = db_fetch_all($sql, $params);
        $categories = db_fetch_all(
            "SELECT LoaiMon, COUNT(*) AS SoLuong
             FROM mon WHERE TrangThai = 'DangBan'
             GROUP BY LoaiMon ORDER BY LoaiMon"
        );

        json_response(true, '', [
            'data'       => $items,
            'categories' => $categories,
            'total'      => count($items),
        ]);

    case 'POST':
        require_manager_unlocked(true);
        $input = get_json_input();

        $maMon     = trim($input['MaMon'] ?? '');
        $tenMon    = trim($input['TenMon'] ?? '');
        $loaiMon   = trim($input['LoaiMon'] ?? '');
        $trangThai = trim($input['TrangThai'] ?? 'DangBan');

        if ($maMon === '' || $tenMon === '' || $loaiMon === '') {
            json_response(false, 'MaMon, TenMon và LoaiMon không được để trống.', [], 400);
        }
        if (!in_array($trangThai, ['DangBan', 'NgungBan'], true)) {
            json_response(false, 'TrangThai không hợp lệ.', [], 400);
        }
        if (db_fetch_one("SELECT MaMon FROM mon WHERE MaMon = ?", [$maMon])) {
            json_response(false, 'Mã món đã tồn tại.', [], 409);
        }

        $pdo = DB::connect();
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO mon (MaMon, TenMon, LoaiMon, TrangThai) VALUES (?, ?, ?, ?)");
            $stmt->execute([$maMon, $tenMon, $loaiMon, $trangThai]);

            // Nếu truyền kèm sizes [{ MaSize, GiaMon }]
            if (!empty($input['sizes']) && is_array($input['sizes'])) {
                $stmtBt = $pdo->prepare("INSERT INTO bienthemon (MaMon, MaSize, GiaMon) VALUES (?, ?, ?)");
                foreach ($input['sizes'] as $sz) {
                    $ms  = trim($sz['MaSize'] ?? '');
                    $gia = filter_var($sz['GiaMon'] ?? -1, FILTER_VALIDATE_FLOAT);
                    if ($ms !== '' && $gia !== false && $gia >= 0) {
                        $stmtBt->execute([$maMon, $ms, $gia]);
                    }
                }
            }

            // Nếu truyền kèm toppings [{ MaTopping, SoLuongToiDa }]
            if (!empty($input['toppings']) && is_array($input['toppings'])) {
                $stmtTp = $pdo->prepare("INSERT INTO mon_topping (MaMon, MaTopping, SoLuongToiDa) VALUES (?, ?, ?)");
                foreach ($input['toppings'] as $tp) {
                    $mt  = trim($tp['MaTopping'] ?? '');
                    $max = max(1, (int)($tp['SoLuongToiDa'] ?? 1));
                    if ($mt !== '') {
                        $stmtTp->execute([$maMon, $mt, $max]);
                    }
                }
            }

            $pdo->commit();
            json_response(true, 'Thêm món thành công.', ['MaMon' => $maMon], 201);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log("Menu INSERT Error: " . $e->getMessage());
            json_response(false, 'Lỗi khi thêm món.', [], 500);
        }

    case 'PUT':
        require_manager_unlocked(true);
        $input = get_json_input();

        $maMon     = trim($input['MaMon'] ?? '');
        $tenMon    = trim($input['TenMon'] ?? '');
        $loaiMon   = trim($input['LoaiMon'] ?? '');
        $trangThai = trim($input['TrangThai'] ?? 'DangBan');

        if ($maMon === '' || $tenMon === '' || $loaiMon === '') {
            json_response(false, 'MaMon, TenMon và LoaiMon không được để trống.', [], 400);
        }
        if (!in_array($trangThai, ['DangBan', 'NgungBan'], true)) {
            json_response(false, 'TrangThai không hợp lệ.', [], 400);
        }
        if (!db_fetch_one("SELECT MaMon FROM mon WHERE MaMon = ?", [$maMon])) {
            json_response(false, 'Không tìm thấy món.', [], 404);
        }

        $pdo = DB::connect();
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("UPDATE mon SET TenMon = ?, LoaiMon = ?, TrangThai = ? WHERE MaMon = ?");
            $stmt->execute([$tenMon, $loaiMon, $trangThai, $maMon]);

            // Cập nhật cấu hình topping cho món nếu có truyền toppings
            if (isset($input['toppings']) && is_array($input['toppings'])) {
                $pdo->prepare("DELETE FROM mon_topping WHERE MaMon = ?")->execute([$maMon]);
                $stmtTp = $pdo->prepare("INSERT INTO mon_topping (MaMon, MaTopping, SoLuongToiDa) VALUES (?, ?, ?)");
                foreach ($input['toppings'] as $tp) {
                    $mt  = trim($tp['MaTopping'] ?? '');
                    $max = max(1, (int)($tp['SoLuongToiDa'] ?? 1));
                    if ($mt !== '') {
                        $stmtTp->execute([$maMon, $mt, $max]);
                    }
                }
            }

            $pdo->commit();
            json_response(true, 'Cập nhật món thành công.');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log("Menu UPDATE Error: " . $e->getMessage());
            json_response(false, 'Lỗi khi cập nhật món.', [], 500);
        }

    case 'PATCH':
        // Nhân viên được phép đổi trạng thái Còn hàng (DangBan) / Hết hàng (NgungBan) mà không cần PIN quản lý
        require_login(true);
        $input     = get_json_input();
        $maMon     = trim($input['MaMon'] ?? '');
        $trangThai = trim($input['TrangThai'] ?? '');

        if ($maMon === '' || !in_array($trangThai, ['DangBan', 'NgungBan'], true)) {
            json_response(false, 'Thiếu MaMon hoặc TrangThai không hợp lệ.', [], 400);
        }
        if (!db_fetch_one("SELECT MaMon FROM mon WHERE MaMon = ?", [$maMon])) {
            json_response(false, 'Không tìm thấy món.', [], 404);
        }

        db_execute("UPDATE mon SET TrangThai = ? WHERE MaMon = ?", [$trangThai, $maMon]);
        $label = $trangThai === 'DangBan' ? 'Đang bán (Còn hàng)' : 'Ngừng bán (Hết hàng)';
        json_response(true, "Đã chuyển trạng thái món {$maMon} sang {$label}.");

    case 'DELETE':
        require_manager_unlocked(true);
        $input = get_json_input();
        $maMon = trim($input['MaMon'] ?? $_GET['mamon'] ?? '');

        if ($maMon === '') {
            json_response(false, 'Thiếu mã món.', [], 400);
        }
        if (!db_fetch_one("SELECT MaMon FROM mon WHERE MaMon = ?", [$maMon])) {
            json_response(false, 'Không tìm thấy món.', [], 404);
        }

        try {
            db_execute("DELETE FROM mon WHERE MaMon = ?", [$maMon]);
            json_response(true, 'Xóa món thành công.');
        } catch (PDOException $e) {
            if (str_contains($e->getMessage(), 'foreign key constraint fails')) {
                json_response(false, 'Không thể xóa: món đã phát sinh hóa đơn. Hãy chuyển trạng thái sang Ngừng bán.', [], 409);
            }
            error_log("Menu DELETE Error: " . $e->getMessage());
            json_response(false, 'Lỗi khi xóa món.', [], 500);
        }

    default:
        json_response(false, 'Phương thức không được hỗ trợ.', [], 405);
}
