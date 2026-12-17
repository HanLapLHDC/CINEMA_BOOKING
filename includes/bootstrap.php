<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/database.php';

function e(?string $value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function require_login(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? 'index.php'));
        exit;
    }
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf(): void {
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(419); exit('Invalid or expired request token. Please go back and try again.');
    }
}
function money($amount): string { return number_format((float)$amount, 0, ',', '.') . ' đ'; }
function page_header(string $title): void { ?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($title)?> · Aurora Cinema</title><link rel="stylesheet" href="assets/css/style.css"></head><body>
<div class="ambient ambient-one"></div><div class="ambient ambient-two"></div>
<header class="topbar"><a class="brand" href="index.php"><span class="brand-mark">✦</span><span>AURORA <small>CINEMA</small></span></a><nav><a href="index.php">Phim đang chiếu</a><?php if (!empty($_SESSION['user_id'])): ?><a href="my_bookings.php">Vé của tôi</a><span class="user-chip">👤 <?=e($_SESSION['full_name'] ?? 'Thành viên')?></span><a class="nav-cta" href="logout.php">Đăng xuất</a><?php else: ?><a href="login.php">Đăng nhập</a><a class="nav-cta" href="register.php">Đăng ký</a><?php endif; ?></nav></header>
<main class="container">
<?php }
function page_footer(): void { ?>
</main><footer class="footer">✦ AURORA CINEMA <span>•</span> A brighter way to watch movies</footer><script src="assets/js/app.js"></script></body></html>
<?php }
