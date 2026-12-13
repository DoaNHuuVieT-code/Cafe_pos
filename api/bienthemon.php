<?php
// api/bienthemon.php — CRUD Biến Thể Món
require_once __DIR__ . '/../core/auth.php';
require_login(true);

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {

    // ===================== READ =====================
    // GET ?id=5               → 1 biến thể theo MaBienThe
    // GET ?mamon=CF01         → tất cả biến thể của 1 món (sắp xếp theo ThuTu)
    // GET ?mamon=CF01&masize=M → 1 biến thể theo MaMon + MaSize
    // GET                     → tất cả (kèm tên món, sắp xếp theo ThuTu)
    case 'GET':
        $id     = trim($_GET['id']     ?? '');
        $maMon  = trim($_GET['mamon']  ?? '');
        $maSize = trim($_GET['masize'] ?? '');

        if ($id !== '') {
            // Lấy theo MaBienThe
            $row = db_fetch_one(
                "SELECT bt.*, m.TenMon, s.ThuTu
                 FROM bienthemon bt
                 JOIN mon m ON bt.MaMon = m.MaMon
                 JOIN size s ON bt.MaSize = s.MaSize
                 WHERE bt.MaBienThe = ?",
                [$id]
            );
            if ($row) {
                echo json_encode(['success' => true, 'data' => $row]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Không tìm thấy biến thể món.']);
            }

        } elseif ($maMon !== '' && $maSize !== '') {
            // Lấy theo MaMon + MaSize (unique)
            $row = db_fetch_one(
                "SELECT bt.*, m.TenMon, s.ThuTu
                 FROM bienthemon bt
                 JOIN mon m ON bt.MaMon = m.MaMon
                 JOIN size s ON bt.MaSize = s.MaSize
                 WHERE bt.MaMon = ? AND bt.MaSize = ?",
                [$maMon, $maSize]
            );
            if ($row) {
                echo json_encode(['success' => true, 'data' => $row]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Không tìm thấy biến thể món.']);
            }

        } elseif ($maMon !== '') {
            // Tất cả biến thể của 1 món, sắp xếp theo ThuTu
            $list = db_fetch_all(
                "SELECT bt.*, m.TenMon, s.ThuTu
                 FROM bienthemon bt
                 JOIN mon m ON bt.MaMon = m.MaMon
                 JOIN size s ON bt.MaSize = s.MaSize
                 WHERE bt.MaMon = ?
                 ORDER BY s.ThuTu",
                [$maMon]
            );
            echo json_encode(['success' => true, 'data' => $list]);

        } else {
            // Tất cả biến thể, sắp xếp theo MaMon rồi ThuTu
            $list = db_fetch_all(
                "SELECT bt.*, m.TenMon, s.ThuTu
                 FROM bienthemon bt
                 JOIN mon m ON bt.MaMon = m.MaMon
                 JOIN size s ON bt.MaSize = s.MaSize
                 ORDER BY bt.MaMon, s.ThuTu"
            );
            echo json_encode(['success' => true, 'data' => $list]);
        }
        break;

    // ===================== CREATE =====================
    // Body: { "MaMon": "CF01", "MaSize": "S", "GiaMon": 20000 }
    // Trả về MaBienThe vừa tạo
    case 'POST':
        require_manager_unlocked(true);
        $input  = json_decode(file_get_contents('php://input'), true);

        $maMon  = trim($input['MaMon']  ?? '');
        $maSize = trim($input['MaSize'] ?? '');
        $giaMon = $input['GiaMon'] ?? 0;

        // --- Validate ---
        if ($maMon === '' || $maSize === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'MaMon và MaSize không được để trống.']);
            break;
        }

        $giaMon = filter_var($giaMon, FILTER_VALIDATE_FLOAT);
        if ($giaMon === false || $giaMon < 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'GiaMon không hợp lệ.']);
            break;
        }

        // Kiểm tra mon tồn tại
        if (!db_fetch_one("SELECT MaMon FROM mon WHERE MaMon = ?", [$maMon])) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy món.']);
            break;
        }

        // Kiểm tra size hợp lệ
        if (!db_fetch_one("SELECT MaSize FROM size WHERE MaSize = ?", [$maSize])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'MaSize không hợp lệ.']);
            break;
        }

        // Kiểm tra trùng UNIQUE KEY (MaMon, MaSize)
        if (db_fetch_one(
            "SELECT MaBienThe FROM bienthemon WHERE MaMon = ? AND MaSize = ?",
            [$maMon, $maSize]
        )) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Biến thể này đã tồn tại.']);
            break;
        }

        try {
            $newId = db_execute(
                "INSERT INTO bienthemon (MaMon, MaSize, GiaMon) VALUES (?, ?, ?)",
                [$maMon, $maSize, $giaMon]
            );
            http_response_code(201);
            echo json_encode([
                'success'    => true,
                'message'    => 'Thêm biến thể món thành công.',
                'MaBienThe'  => $newId,
            ]);
        } catch (PDOException $e) {
            error_log("BienTheMon INSERT Error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Lỗi khi thêm biến thể món.']);
        }
        break;

    // ===================== UPDATE =====================
    // Nhận MaBienThe hoặc (MaMon + MaSize) để định vị, chỉ cập nhật GiaMon
    // Body: { "MaBienThe": 5, "GiaMon": 22000 }
    //    hoặc { "MaMon": "CF01", "MaSize": "S", "GiaMon": 22000 }
    case 'PUT':
        require_manager_unlocked(true);
        $input     = json_decode(file_get_contents('php://input'), true);

        $maBienThe = trim($input['MaBienThe'] ?? '');
        $maMon     = trim($input['MaMon']     ?? '');
        $maSize    = trim($input['MaSize']    ?? '');
        $giaMon    = $input['GiaMon'] ?? null;

        if ($giaMon === null) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Thiếu GiaMon.']);
            break;
        }

        $giaMon = filter_var($giaMon, FILTER_VALIDATE_FLOAT);
        if ($giaMon === false || $giaMon < 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'GiaMon không hợp lệ.']);
            break;
        }

        // Định vị bản ghi: ưu tiên MaBienThe, fallback MaMon+MaSize
        if ($maBienThe !== '') {
            $existing = db_fetch_one(
                "SELECT MaBienThe FROM bienthemon WHERE MaBienThe = ?",
                [$maBienThe]
            );
            $whereClause = "MaBienThe = ?";
            $whereParam  = [$maBienThe];
        } elseif ($maMon !== '' && $maSize !== '') {
            $existing = db_fetch_one(
                "SELECT MaBienThe FROM bienthemon WHERE MaMon = ? AND MaSize = ?",
                [$maMon, $maSize]
            );
            $whereClause = "MaMon = ? AND MaSize = ?";
            $whereParam  = [$maMon, $maSize];
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Cần cung cấp MaBienThe hoặc (MaMon + MaSize).']);
            break;
        }

        if (!$existing) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy biến thể để cập nhật.']);
            break;
        }

        try {
            db_execute(
                "UPDATE bienthemon SET GiaMon = ? WHERE $whereClause",
                array_merge([$giaMon], $whereParam)
            );
            echo json_encode(['success' => true, 'message' => 'Cập nhật giá biến thể thành công.']);
        } catch (PDOException $e) {
            error_log("BienTheMon UPDATE Error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Lỗi khi cập nhật biến thể.']);
        }
        break;

    // ===================== DELETE =====================
    // Body: { "MaBienThe": 5 }
    //    hoặc { "MaMon": "CF01", "MaSize": "S" }
    //    hoặc ?id=5  |  ?mamon=CF01&masize=S
    case 'DELETE':
        require_manager_unlocked(true);
        $input     = json_decode(file_get_contents('php://input'), true);

        $maBienThe = trim($input['MaBienThe'] ?? $_GET['id']     ?? '');
        $maMon     = trim($input['MaMon']     ?? $_GET['mamon']  ?? '');
        $maSize    = trim($input['MaSize']    ?? $_GET['masize'] ?? '');

        if ($maBienThe !== '') {
            $existing = db_fetch_one(
                "SELECT MaBienThe FROM bienthemon WHERE MaBienThe = ?",
                [$maBienThe]
            );
            $whereClause = "MaBienThe = ?";
            $whereParam  = [$maBienThe];
        } elseif ($maMon !== '' && $maSize !== '') {
            $existing = db_fetch_one(
                "SELECT MaBienThe FROM bienthemon WHERE MaMon = ? AND MaSize = ?",
                [$maMon, $maSize]
            );
            $whereClause = "MaMon = ? AND MaSize = ?";
            $whereParam  = [$maMon, $maSize];
        } else {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Cần cung cấp MaBienThe hoặc (MaMon + MaSize).']);
            break;
        }

        if (!$existing) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy biến thể để xóa.']);
            break;
        }

        try {
            db_execute("DELETE FROM bienthemon WHERE $whereClause", $whereParam);
            echo json_encode(['success' => true, 'message' => 'Xóa biến thể món thành công.']);
        } catch (PDOException $e) {
            error_log("BienTheMon DELETE Error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Lỗi khi xóa biến thể.']);
        }
        break;

    // ===================== METHOD NOT ALLOWED =====================
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Phương thức không được hỗ trợ.']);
        break;
}
