<?php
class DB {
    private static ?PDO $instance = null;

    private const HOST     = 'localhost';
    private const DBNAME   = 'cafe_pos';
    private const USERNAME = 'root';
    private const PASSWORD = '';
    private const CHARSET  = 'utf8mb4';

    public static function connect(): PDO {
        if (self::$instance === null) {
            $dsn = sprintf(
                "mysql:host=%s;dbname=%s;charset=%s",
                self::HOST,
                self::DBNAME,
                self::CHARSET
            );

            $options = [
                // Bật bắn Exception khi có lỗi truy vấn để dễ try/catch hoặc rollback transaction
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                // Trả về dữ liệu dạng mảng kết hợp (key là tên cột)
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // TẮT giả lập Prepared Statements: Ép MySQL Server thực thi chuẩn 2 pha tách biệt
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, self::USERNAME, self::PASSWORD, $options);
                self::$instance->exec("SET time_zone = '+07:00'");
            } catch (PDOException $e) {
                // Ghi log vào file nội bộ của server
                error_log("Database Connection Error: " . $e->getMessage());
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(500);
                echo json_encode([
                    'success' => false, 
                    'message' => 'Lỗi kết nối cơ sở dữ liệu nội bộ.'
                ]);
                exit;
            }
        }

        return self::$instance;
    }
}