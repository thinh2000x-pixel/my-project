<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = '127.0.0.1';
$db   = 'ql_tuyendung';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die("Lỗi kết nối cơ sở dữ liệu ql_tuyendung: " . htmlspecialchars($e->getMessage()));
}

function e(?string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function formatSalary($min, $max, $negotiable = 0): string {
    if ($negotiable) return "Thỏa thuận";
    if (!$min && !$max) return "Thỏa thuận";
    $fMin = $min ? number_format((float)$min / 1000000, 0) . ' triệu' : '';
    $fMax = $max ? number_format((float)$max / 1000000, 0) . ' triệu' : '';
    return ($fMin && $fMax) ? "$fMin - $fMax" : ($fMin ?: $fMax);
}

function statusLabel(string $status): string {
    $map = [
        'pending'    => 'Chờ duyệt',
        'approved'   => 'Đang mở',
        'rejected'   => 'Từ chối',
        'closed'     => 'Đã đóng',
        'submitted'  => 'Đã nhận',
        'viewed'     => 'Đang xem xét',
        'interview'  => 'Mời phỏng vấn',
        'accepted'   => 'Đã trúng tuyển',
        'withdrawn'  => 'Đã rút hồ sơ',
    ];
    return $map[$status] ?? $status;
}