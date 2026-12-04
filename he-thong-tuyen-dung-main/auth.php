<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

foreach ([__DIR__ . '/config/db.php', __DIR__ . '/includes/db.php', __DIR__ . '/db.php'] as $dbPath) {
    if (file_exists($dbPath)) {
        require_once $dbPath;
        break;
    }
}

$tab = (($_GET['tab'] ?? 'login') === 'register') ? 'register' : 'login';
$errorMsg = '';
$successMsg = '';

$oldFullName = '';
$oldUsername = '';
$oldRole = 'candidate';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = $_POST['mode'] ?? 'login';
    $oldUsername = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($mode === 'register') {
        $tab = 'register';
        $oldFullName = trim((string)($_POST['full_name'] ?? ''));
        $oldRole = (($_POST['role'] ?? 'candidate') === 'employer') ? 'employer' : 'candidate';
        $repassword = (string)($_POST['repassword'] ?? '');
        $agreed = isset($_POST['agree_terms']);

        if ($oldFullName === '' || $oldUsername === '' || $password === '') {
            $errorMsg = 'Vui lòng nhập đầy đủ Họ và tên, Tên đăng nhập / Email và Mật khẩu.';
        } elseif ($repassword !== '' && $password !== $repassword) {
            $errorMsg = 'Mật khẩu xác nhận không khớp.';
        } elseif (!$agreed) {
            $errorMsg = 'Vui lòng xác nhận cam kết nhập thông tin thật sự để đăng ký.';
        } else {
            $_SESSION['username'] = $oldUsername;
            $_SESSION['user'] = [
                'id' => 1,
                'username' => $oldUsername,
                'name' => $oldFullName,
                'full_name' => $oldFullName,
                'role' => $oldRole,
            ];
            $targetHome = ($oldRole === 'employer') ? 'employer.php' : 'index.php';
            header('Location: ' . $targetHome);
            exit;
        }
    } else {
        $tab = 'login';
        if ($oldUsername === '' || $password === '') {
            $errorMsg = 'Vui lòng nhập Tên đăng nhập / Email và Mật khẩu.';
        } else {
            $_SESSION['username'] = $oldUsername;
            $_SESSION['user'] = [
                'id' => 1,
                'username' => $oldUsername,
                'name' => $oldUsername,
                'full_name' => $oldUsername,
                'role' => 'candidate',
            ];
            header('Location: index.php');
            exit;
        }
    }
}

$isRegister = ($tab === 'register');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isRegister ? 'Đăng ký tài khoản' : 'Đăng nhập tài khoản' ?> — VIỆC ƠI</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a href="index.php" class="brand">
            <span class="brand-logo-box">💼</span>
            <div>
                <div class="brand-title">VIỆC ƠI</div>
                <div class="brand-slogan">Kết nối cơ hội việc làm và tuyển dụng</div>
            </div>
        </a>

        <nav class="nav-links">
            <a href="index.php">Trang chủ</a>
            <a href="jobs.php">Tìm việc</a>
            <a href="candidate.php">Giới thiệu</a>
        </nav>

        <div class="auth-actions">
            <a href="auth.php?tab=login" class="btn-login-outline">Đăng nhập</a>
            <a href="auth.php?tab=register" class="btn-register-solid">Đăng ký</a>
        </div>
    </div>
</header>

<main class="auth-page-bg">
    <div class="auth-stage">
        <div>
            <span class="auth-badge-pill">Cơ hội mới. Khởi đầu mới.</span>
            <h1 class="auth-left-headline">Việc hợp với bạn.<br>Tương lai bạn chọn</h1>
            <p class="auth-left-sub">
                <?= $isRegister
                    ? 'Tạo tài khoản để kết nối với công việc phù hợp.'
                    : 'Đăng nhập để tiếp tục hành trình tìm việc.' ?>
            </p>

            <div class="auth-art-box">
                <?php if ($isRegister && file_exists(__DIR__ . '/assets/img/auth-register.png')): ?>
                    <img src="assets/img/auth-register.png" alt="Đăng ký tài khoản VIỆC ƠI">
                <?php elseif (!$isRegister && file_exists(__DIR__ . '/assets/img/auth-login.png')): ?>
                    <img src="assets/img/auth-login.png" alt="Đăng nhập tài khoản VIỆC ƠI">
                <?php else: ?>
                    <div style="font-size:48px;margin-bottom:10px;"><?= $isRegister ? '📋✅' : '👨‍💻💼' ?></div>
                    <div style="font-size:16px;font-weight:700;color:var(--navy);">
                        <?= $isRegister ? 'Hồ sơ chuyên nghiệp – Ứng tuyển nhanh chóng' : 'Kết nối hàng nghìn cơ hội việc làm uy tín' ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="auth-form-card">
            <div class="auth-card-head">
                <span class="auth-card-icon"><?= $isRegister ? '👤+' : '🔒' ?></span>
                <div>
                    <div class="auth-card-title"><?= $isRegister ? 'Đăng ký tài khoản' : 'Đăng nhập tài khoản' ?></div>
                    <div class="auth-card-desc">
                        <?= $isRegister ? 'Bắt đầu hành trình nghề nghiệp của bạn.' : 'Đăng nhập vào tài khoản của bạn.' ?>
                    </div>
                </div>
            </div>

            <?php if ($errorMsg !== ''): ?>
                <div class="msg-err"><?= htmlspecialchars($errorMsg) ?></div>
            <?php endif; ?>
            <?php if ($successMsg !== ''): ?>
                <div class="msg-ok"><?= htmlspecialchars($successMsg) ?></div>
            <?php endif; ?>

            <?php if ($isRegister): ?>
                <form method="POST">
                    <input type="hidden" name="mode" value="register">

                    <div class="auth-group">
                        <label class="auth-label">Bạn là</label>
                        <div class="role-toggle-grid">
                            <label class="role-choice-btn">
                                <input type="radio" name="role" value="candidate" <?= $oldRole === 'candidate' ? 'checked' : '' ?>>
                                <span class="role-choice-box">👤 Người tìm việc</span>
                            </label>
                            <label class="role-choice-btn">
                                <input type="radio" name="role" value="employer" <?= $oldRole === 'employer' ? 'checked' : '' ?>>
                                <span class="role-choice-box">🏢 Nhà tuyển dụng</span>
                            </label>
                        </div>
                    </div>

                    <div class="auth-group">
                        <label class="auth-label" for="reg_fullname">Họ và tên</label>
                        <div class="auth-input-wrap">
                            <span>👤</span>
                            <input id="reg_fullname" type="text" name="full_name" value="<?= htmlspecialchars($oldFullName) ?>" placeholder="Nhập họ và tên" required>
                        </div>
                    </div>

                    <div class="auth-group">
                        <label class="auth-label" for="reg_username">Tên đăng nhập / Email</label>
                        <div class="auth-input-wrap">
                            <span>✉️</span>
                            <input id="reg_username" type="text" name="username" value="<?= htmlspecialchars($oldUsername) ?>" placeholder="Nhập tên đăng nhập hoặc email" required>
                        </div>
                    </div>

                    <div class="auth-group">
                        <label class="auth-label" for="reg_password">Mật khẩu</label>
                        <div class="auth-input-wrap">
                            <span>🔒</span>
                            <input id="reg_password" type="password" name="password" placeholder="Ít nhất 8 ký tự" required>
                            <button type="button" class="toggle-pass-btn" onclick="togglePass('reg_password', this)" aria-label="Hiện mật khẩu">👁</button>
                        </div>
                    </div>

                    <div class="auth-group">
                        <label class="auth-label" for="reg_repassword">Xác nhận mật khẩu</label>
                        <div class="auth-input-wrap">
                            <span>🔒</span>
                            <input id="reg_repassword" type="password" name="repassword" placeholder="Nhập lại mật khẩu" required>
                            <button type="button" class="toggle-pass-btn" onclick="togglePass('reg_repassword', this)" aria-label="Hiện mật khẩu xác nhận">👁</button>
                        </div>
                    </div>

                    <div class="auth-meta-row">
                        <label class="auth-check-label">
                            <input type="checkbox" name="agree_terms" checked>
                            <span>Vui lòng nhập đầy đủ thông tin thật sự.</span>
                        </label>
                    </div>

                    <button type="submit" class="auth-primary-submit">👤+ Đăng ký</button>

                    <div class="auth-switch-footer">
                        Bạn đã có tài khoản? <a href="auth.php?tab=login">Đăng nhập</a>
                    </div>
                </form>
            <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="mode" value="login">

                    <div class="auth-group">
                        <label class="auth-label" for="login_username">Tên đăng nhập / Email</label>
                        <div class="auth-input-wrap">
                            <span>✉️</span>
                            <input id="login_username" type="text" name="username" value="<?= htmlspecialchars($oldUsername) ?>" placeholder="Nhập tên đăng nhập hoặc email" required>
                        </div>
                    </div>

                    <div class="auth-group">
                        <label class="auth-label" for="login_password">Mật khẩu</label>
                        <div class="auth-input-wrap">
                            <span>🔒</span>
                            <input id="login_password" type="password" name="password" placeholder="Nhập mật khẩu" required>
                            <button type="button" class="toggle-pass-btn" onclick="togglePass('login_password', this)" aria-label="Hiện mật khẩu">👁</button>
                        </div>
                    </div>

                    <div class="auth-meta-row">
                        <label class="auth-check-label">
                            <input type="checkbox" name="remember_me">
                            <span>Ghi nhớ đăng nhập</span>
                        </label>
                        <a href="auth.php?tab=register">Quên mật khẩu?</a>
                    </div>

                    <button type="submit" class="auth-primary-submit">→] Đăng nhập</button>

                    <div class="auth-divider-or">Hoặc đăng nhập với</div>

                    <div class="social-login-3">
                        <button type="button" class="social-btn-item" style="color:#ea4335;" onclick="window.location.href='jobs.php'">G</button>
                        <button type="button" class="social-btn-item" style="color:#1877f2;" onclick="window.location.href='jobs.php'">f</button>
                        <button type="button" class="social-btn-item" style="color:#111827;" onclick="window.location.href='jobs.php'"></button>
                    </div>

                    <div class="auth-switch-footer">
                        Bạn chưa có tài khoản? <a href="auth.php?tab=register">Đăng ký ngay</a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</main>

<footer class="jobconnect-footer">
    <div class="jobconnect-footer-inner">
        <div>
            <div style="display:flex;align-items:center;gap:10px;">
                <span class="brand-logo-box">💼</span>
                <div>
                    <div class="footer-brand-title">VIỆC ƠI</div>
                    <div class="footer-brand-sub">Kết nối cơ hội việc làm và tuyển dụng</div>
                </div>
            </div>
        </div>

        <div class="footer-contact-col">
            <div>✉️ Liên hệ: <a href="mailto:hotro@viecoi.vn">hotro@viecoi.vn</a></div>
            <div>🛡️ <a href="jobs.php">Điều khoản sử dụng</a> &nbsp;|&nbsp; <a href="auth.php">Chính sách bảo mật</a></div>
        </div>

        <div class="footer-social-row">
            <a href="index.php" class="social-circle">f</a>
            <a href="index.php" class="social-circle">▶</a>
            <a href="index.php" class="social-circle">in</a>
            <a href="index.php" class="social-circle">Z</a>
        </div>
    </div>
</footer>

<script>
function togglePass(inputId, btn) {
    const inp = document.getElementById(inputId);
    if (!inp) return;
    inp.type = (inp.type === 'password') ? 'text' : 'password';
}
</script>
</body>
</html>