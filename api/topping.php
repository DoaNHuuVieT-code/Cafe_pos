<?php
//CRUD Topping
require_once __DIR__ . '/../core/auth.php';
require_login(true);

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {

    // ===================== READ =====================
    case 'GET':
        // GET ?id=TP01  → lấy 1 topping
        // GET           → lấy tất cả
        if (!empty($_GET['id'])) {
            $topping = db_fetch_one(
                "SELECT * FROM topping WHERE MaTopping = ?",
                [$_GET['id']]
            );
            if ($topping) {
                echo json_encode(['success' => true, 'data' => $topping]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Không tìm thấy topping.']);
            }
        } else {
            $list = db_fetch_all("SELECT * FROM topping ORDER BY MaTopping");
            echo json_encode(['success' => true, 'data' => $list]);
        }
        break;

    // ===================== CREATE =====================
    case 'POST':
        require_manager_unlocked(true);
        $input = json_decode(file_get_contents('php://input'), true);

        $ma  = trim($input['MaTopping']  ?? '');
        $ten = trim($input['TenTopping'] ?? '');
        $gia = $input['GiaTopping'] ?? 0;

        // --- Validate ---
        if ($ma === '' || $ten === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Mã topping và tên topping không được để trống.']);
            break;
        }

        // Kiểm tra trùng mã
        $existing = db_fetch_one("SELECT MaTopping FROM topping WHERE MaTopping = ?", [$ma]);
        if ($existing) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Mã topping đã tồn tại.']);
            break;
        }

        try {
            db_execute(
                "INSERT INTO topping (MaTopping, TenTopping, GiaTopping) VALUES (?, ?, ?)",
                [$ma, $ten, $gia]
            );
            http_response_code(201);
            echo json_encode(['success' => true, 'message' => 'Thêm topping thành công.']);
        } catch (PDOException $e) {
            error_log("Topping INSERT Error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Lỗi khi thêm topping.']);
        }
        break;

    // ===================== UPDATE =====================
    case 'PUT':
        require_manager_unlocked(true);
        $input = json_decode(file_get_contents('php://input'), true);

        $ma  = trim($input['MaTopping']  ?? '');
        $ten = trim($input['TenTopping'] ?? '');
        $gia = $input['GiaTopping'] ?? 0;

        if ($ma === '' || $ten === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Mã topping và tên topping không được để trống.']);
            break;
        }

        // Kiểm tra tồn tại
        $existing = db_fetch_one("SELECT MaTopping FROM topping WHERE MaTopping = ?", [$ma]);
        if (!$existing) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy topping để cập nhật.']);
            break;
        }

        try {
            db_execute(
                "UPDATE topping SET TenTopping = ?, GiaTopping = ? WHERE MaTopping = ?",
                [$ten, $gia, $ma]
            );
            echo json_encode(['success' => true, 'message' => 'Cập nhật topping thành công.']);
        } catch (PDOException $e) {
            error_log("Topping UPDATE Error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Lỗi khi cập nhật topping.']);
        }
        break;

    // ===================== PATCH STATUS (KHÔNG CẦN PIN) =====================
    case 'PATCH':
        $input     = get_json_input();
        $ma        = trim($input['MaTopping'] ?? '');
        $trangThai = trim($input['TrangThai'] ?? '');

        if ($ma === '' || !in_array($trangThai, ['DangBan', 'NgungBan'], true)) {
            json_response(false, 'Thiếu MaTopping hoặc TrangThai không hợp lệ.', [], 400);
        }
        if (!db_fetch_one("SELECT MaTopping FROM topping WHERE MaTopping = ?", [$ma])) {
            json_response(false, 'Không tìm thấy topping.', [], 404);
        }

        db_execute("UPDATE topping SET TrangThai = ? WHERE MaTopping = ?", [$trangThai, $ma]);
        $label = $trangThai === 'DangBan' ? 'Đang bán (Còn hàng)' : 'Ngừng bán (Hết hàng)';
        json_response(true, "Đã chuyển trạng thái topping {$ma} sang {$label}.");

    // ===================== DELETE =====================
    case 'DELETE':
        require_manager_unlocked(true);
        $input = json_decode(file_get_contents('php://input'), true);
        $ma = trim($input['MaTopping'] ?? $_GET['id'] ?? '');

        if ($ma === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Thiếu mã topping.']);
            break;
        }

        // Kiểm tra tồn tại
        $existing = db_fetch_one("SELECT MaTopping FROM topping WHERE MaTopping = ?", [$ma]);
        if (!$existing) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy topping để xóa.']);
            break;
        }

        try {
            db_execute("DELETE FROM topping WHERE MaTopping = ?", [$ma]);
            echo json_encode(['success' => true, 'message' => 'Xóa topping thành công.']);
        } catch (PDOException $e) {
            // FK constraint từ mon_topping hoặc cthd_topping sẽ chặn xóa
            if (str_contains($e->getMessage(), 'foreign key constraint fails')) {
                http_response_code(409);
                echo json_encode([
                    'success' => false,
                    'message' => 'Không thể xóa: topping đang được sử dụng trong món hoặc hóa đơn.'
                ]);
            } else {
                error_log("Topping DELETE Error: " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Lỗi khi xóa topping.']);
            }
        }
        break;

    // ===================== METHOD NOT ALLOWED =====================
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Phương thức không được hỗ trợ.']);
        break;
}
