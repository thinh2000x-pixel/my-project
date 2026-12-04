<?php
require_once __DIR__ . '/../config/db.php';

function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function requireRole(array $roles): void {
    $u = currentUser();
    if (!$u) {
        header("Location: auth.php?mode=login");
        exit;
    }
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        die("Bạn không có quyền truy cập chức năng này.");
    }
}

function renderHeader(string $active = 'home'): void {
    $u = currentUser();
    ?>
    <header class="topbar">
      <div class="topbar-inner">
        <a href="index.php" class="brand">VIỆC ƠI <small>Quản lý tuyển dụng</small></a>
        <nav class="nav-links">
          <a href="index.php" class="<?= $active === 'home' ? 'active' : '' ?>">Trang chủ</a>
          <a href="jobs.php" class="<?= $active === 'jobs' ? 'active' : '' ?>">Tìm việc</a>
          <?php if ($u && $u['role'] === 'candidate'): ?>
            <a href="candidate.php" class="<?= $active === 'candidate' ? 'active' : '' ?>">Hồ sơ & Đơn ứng tuyển</a>
          <?php elseif ($u && $u['role'] === 'employer'): ?>
            <a href="employer.php" class="<?= $active === 'employer' ? 'active' : '' ?>">Quản lý tuyển dụng</a>
          <?php elseif ($u && $u['role'] === 'admin'): ?>
            <a href="admin.php" class="<?= $active === 'admin' ? 'active' : '' ?>">Quản trị Admin</a>
          <?php endif; ?>
        </nav>
        <div class="auth-actions">
          <?php if ($u): ?>
            <span class="user-chip"><?= e($u['username']) ?> (<?= e($u['role']) ?>)</span>
            <a href="logout.php" class="btn btn-outline btn-sm">Đăng xuất</a>
          <?php else: ?>
            <a href="auth.php?mode=login" class="btn btn-outline btn-sm">Đăng nhập</a>
            <a href="auth.php?mode=register" class="btn btn-primary btn-sm">Đăng ký</a>
          <?php endif; ?>
        </div>
      </div>
    </header>
    <?php
}

function renderFooter(): void {
    ?>
    <footer class="footer">
      <div class="footer-inner">
        <div><strong>VIỆC ƠI</strong> — Kết nối cơ hội việc làm và tuyển dụng (<code>ql_tuyendung</code>)</div>
        <div>Liên hệ: hotro@viecoi.vn • Điều khoản sử dụng • Chính sách bảo mật</div>
      </div>
    </footer>
    <?php
}