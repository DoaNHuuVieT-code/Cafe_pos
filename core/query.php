<?php
// core/query.php
require_once __DIR__ . '/../config/database.php';

/**
 * Lấy một dòng duy nhất (SELECT ... LIMIT 1)
 */
function db_fetch_one(string $sql, array $params = []): ?array {
    $pdo = DB::connect();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $result = $stmt->fetch();
    return $result ?: null;
}

/**
 * Lấy toàn bộ danh sách kết quả (SELECT nhiều dòng)
 */
function db_fetch_all(string $sql, array $params = []): array {
    $pdo = DB::connect();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Thực thi câu lệnh INSERT, UPDATE, DELETE
 * Trả về: ID vừa insert (nếu có) hoặc số dòng bị ảnh hưởng
 */
function db_execute(string $sql, array $params = []): int|string {
    $pdo = DB::connect();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    // Nếu là câu lệnh INSERT, trả về lastInsertId
    $lastId = $pdo->lastInsertId();
    if ($lastId && $lastId !== "0") {
        return $lastId;
    }
    
    // Nếu là UPDATE hoặc DELETE, trả về số dòng bị ảnh hưởng
    return $stmt->rowCount();
}