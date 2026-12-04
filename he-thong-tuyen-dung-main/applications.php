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

$u = $_SESSION['user'] ?? $_SESSION['username'] ?? null;
$userLabel = is_array($u)
    ? (string)($u['name'] ?? $u['full_name'] ?? $u['username'] ?? $u['email'] ?? 'Nguyễn Minh Anh')
    : (is_string($u) && $u !== '' ? $u : 'Nguyễn Minh Anh');

$defaultApps = [
    [
        'id' => 1,
        'job_id' => 1,
        'title' => 'Lập trình viên Frontend',
        'company' => 'Công ty Công nghệ ABC',
        'date' => '28/11/2026',
        'status' => 'Đang xem xét',
        'is_primary_link' => true,
        'expanded' => true,
        'timeline' => [
            ['date' => '28/11/2026', 'text' => 'Ứng tuyển vị trí', 'dot' => '#0b63d1'],
            ['date' => '29/11/2026', 'text' => 'Nhà tuyển dụng xem hồ sơ', 'dot' => '#0b63d1'],
            ['date' => '', 'text' => 'Đang xử lý...', 'dot' => '#94a3b8'],
        ],
    ],
    [
        'id' => 2,
        'job_id' => 5,
        'title' => 'Thiết kế UI/UX',
        'company' => 'Công ty Sáng tạo Nova',
        'date' => '28/11/2026',
        'status' => 'Đã nhận',
        'is_primary_link' => false,
        'expanded' => false,
        'timeline' => [
            ['date' => '28/11/2026', 'text' => 'Ứng tuyển vị trí', 'dot' => '#0b63d1'],
            ['date' => '29/11/2026', 'text' => 'Hồ sơ đã được tiếp nhận', 'dot' => '#16a34a'],
        ],
    ],
    [
        'id' => 3,
        'job_id' => 2,
        'title' => 'Nhân viên Marketing',
        'company' => 'Công ty Truyền thông Sen Việt',
        'date' => '24/11/2026',
        'status' => 'Mời phỏng vấn',
        'is_primary_link' => false,
        'expanded' => false,
        'timeline' => [
            ['date' => '24/11/2026', 'text' => 'Ứng tuyển vị trí', 'dot' => '#0b63d1'],
            ['date' => '26/11/2026', 'text' => 'Nhà tuyển dụng gửi lời mời phỏng vấn', 'dot' => '#7e22ce'],
        ],
    ],
    [
        'id' => 4,
        'job_id' => 3,
        'title' => 'Chuyên viên Kinh doanh',
        'company' => 'Công ty Thương mại Minh Long',
        'date' => '22/11/2026',
        'status' => 'Đã trúng tuyển',
        'is_primary_link' => false,
        'expanded' => false,
        'timeline' => [
            ['date' => '22/11/2026', 'text' => 'Ứng tuyển vị trí', 'dot' => '#0b63d1'],
            ['date' => '27/11/2026', 'text' => 'Chúc mừng bạn đã trúng tuyển', 'dot' => '#16a34a'],
        ],
    ],
];

$allApps = $defaultApps;

if (!empty($_SESSION['candidate_applications']) && is_array($_SESSION['candidate_applications'])) {
    foreach ($_SESSION['candidate_applications'] as $idx => $extra) {
        $allApps[] = [
            'id' => 100 + $idx,
            'job_id' => (int)($extra['job_id'] ?? 1),
            'title' => (string)($extra['job_title'] ?? 'Vị trí đã ứng tuyển'),
            'company' => (string)($extra['company'] ?? 'Doanh nghiệp tuyển dụng'),
            'date' => (string)($extra['date'] ?? date('d/m/Y')),
            'status' => (string)($extra['status'] ?? 'Đang xem xét'),
            'is_primary_link' => false,
            'expanded' => false,
            'timeline' => [
                ['date' => (string)($extra['date'] ?? date('d/m/Y')), 'text' => 'Ứng tuyển vị trí', 'dot' => '#0b63d1'],
                ['date' => '', 'text' => 'Đang xử lý...', 'dot' => '#94a3b8'],
            ],
        ];
    }
}

$statusFilter = trim((string)($_GET['status'] ?? ''));
$filteredApps = array_values(array_filter($allApps, function ($item) use ($statusFilter) {
    if ($statusFilter !== '' && ($item['status'] ?? '') !== $statusFilter) {
        return false;
    }
    return true;
}));

$displayCount = ($statusFilter === '' && count($filteredApps) === 4) ? 5 : count($filteredApps);

function app_status_badge(string $st): array {
    return match ($st) {
        'Đã nhận' => ['cls' => 'app-pill-accepted', 'icon' => '✓'],
        'Mời phỏng vấn' => ['cls' => 'app-pill-interview', 'icon' => '📅'],
        'Đã trúng tuyển' => ['cls' => 'app-pill-won', 'icon' => '🏆'],
        default => ['cls' => 'app-pill-review', 'icon' => '●'],
    };
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý đơn ứng tuyển — VIỆC ƠI</title>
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
            <a href="index.php" class="active">Trang chủ</a>
            <a href="jobs.php">Tìm việc</a>
            <a href="candidate.php">Giới thiệu</a>
        </nav>

        <div class="auth-actions">
            <a href="profile.php" style="color:var(--primary);font-weight:700;font-size:13.5px;">
                <?= htmlspecialchars($userLabel) ?> ▾
            </a>
        </div>
    </div>
</header>

<main class="emp-page-bg">
    <div class="emp-page-inner">
        <aside class="emp-sidebar-card">
            <div class="emp-sidebar-top">
                <span>NGƯỜI TÌM VIỆC</span>
            </div>

            <nav class="emp-nav-list">
                <a href="profile.php" class="emp-nav-link">
                    <span>👤</span>
                    <span><?= htmlspecialchars($userLabel) ?></span>
                </a>
                <a href="profile.php" class="emp-nav-link">
                    <span>📄</span>
                    <span>Hồ sơ cá nhân</span>
                </a>
                <a href="applications.php" class="emp-nav-link active">
                    <span>💼</span>
                    <span>Đơn ứng tuyển</span>
                </a>
                <a href="jobs.php" class="emp-nav-link">
                    <span>⭐</span>
                    <span>Việc làm đã lưu</span>
                </a>
                <a href="#notifications" class="emp-nav-link">
                    <span>🔔</span>
                    <span>Thông báo</span>
                </a>
                <a href="auth.php" class="emp-nav-link">
                    <span>⚙️</span>
                    <span>Cài đặt tài khoản</span>
                </a>
            </nav>

            <div class="cand-support-box">
                <span class="cand-support-icon">🎧</span>
                <div>
                    <div class="cand-support-label">Hỗ trợ nhà tuyển dụng</div>
                    <div class="cand-support-phone">1900 1234</div>
                </div>
            </div>
        </aside>

        <section class="emp-main-card">
            <div class="emp-heading-row">
                <span class="emp-heading-icon">💼</span>
                <h1 class="emp-main-title">Quản lý đơn ứng tuyển</h1>
            </div>
            <p class="emp-main-sub">Theo dõi và quản lý các đơn ứng tuyển của bạn.</p>

            <form action="applications.php" method="GET" class="app-filter-bar">
                <select name="status" class="cand-filter-select" onchange="this.form.submit()">
                    <option value="" <?= $statusFilter === '' ? 'selected' : '' ?>>Tất cả trạng thái</option>
                    <option value="Đang xem xét" <?= $statusFilter === 'Đang xem xét' ? 'selected' : '' ?>>Đang xem xét</option>
                    <option value="Đã nhận" <?= $statusFilter === 'Đã nhận' ? 'selected' : '' ?>>Đã nhận</option>
                    <option value="Mời phỏng vấn" <?= $statusFilter === 'Mời phỏng vấn' ? 'selected' : '' ?>>Mời phỏng vấn</option>
                    <option value="Đã trúng tuyển" <?= $statusFilter === 'Đã trúng tuyển' ? 'selected' : '' ?>>Đã trúng tuyển</option>
                </select>

                <div class="app-count-box"><?= (int)$displayCount ?> đơn ứng tuyển</div>
            </form>

            <div class="app-card-list">
                <?php foreach ($filteredApps as $idx => $app): ?>
                    <?php
                    $badge = app_status_badge((string)$app['status']);
                    $expanded = !empty($app['expanded']);
                    ?>
                    <article id="appCard<?= $idx ?>" class="app-item-card <?= $expanded ? 'is-expanded' : '' ?>">
                        <div class="app-item-head">
                            <div class="app-item-left">
                                <span class="app-num-circle"><?= $idx + 1 ?></span>
                                <div>
                                    <?php if (!empty($app['is_primary_link'])): ?>
                                        <div class="app-sub-label">Ứng tuyển vào vị trí</div>
                                        <a href="job_detail.php?id=<?= (int)$app['job_id'] ?>" class="app-job-link">
                                            <?= htmlspecialchars((string)$app['title']) ?>
                                        </a>
                                    <?php else: ?>
                                        <div class="app-job-title-plain"><?= htmlspecialchars((string)$app['title']) ?></div>
                                    <?php endif; ?>
                                    <div class="app-company-sub"><?= htmlspecialchars((string)$app['company']) ?></div>
                                </div>
                            </div>

                            <div class="app-item-right">
                                <span class="app-date-text">📅 <?= htmlspecialchars((string)$app['date']) ?></span>
                                <span class="<?= htmlspecialchars($badge['cls']) ?>">
                                    <?= $badge['icon'] ?> <?= htmlspecialchars((string)$app['status']) ?>
                                </span>
                                <button type="button" class="app-expand-btn" onclick="toggleAppDrawer('appDrawer<?= $idx ?>', 'appCard<?= $idx ?>', this)" aria-label="Mở chi tiết">
                                    <?= $expanded ? '⌄' : '›' ?>
                                </button>
                            </div>
                        </div>

                        <div id="appDrawer<?= $idx ?>" class="app-detail-drawer" style="display:<?= $expanded ? 'block' : 'none' ?>;">
                            <table class="app-detail-table">
                                <thead>
                                    <tr>
                                        <th>Công việc / Công ty</th>
                                        <th>Ngày nộp</th>
                                        <th>Trạng thái / Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>
                                            <div style="font-weight:800;color:var(--navy);"><?= htmlspecialchars((string)$app['title']) ?></div>
                                            <div style="color:var(--text-sub);margin-bottom:4px;"><?= htmlspecialchars((string)$app['company']) ?></div>
                                            <a href="job_detail.php?id=<?= (int)$app['job_id'] ?>" style="font-size:12px;font-weight:700;color:var(--primary);">Xem chi tiết ⌃</a>
                                        </td>
                                        <td style="font-weight:600;color:var(--text-sub);"><?= htmlspecialchars((string)$app['date']) ?></td>
                                        <td>
                                            <span class="app-status-chip-soft">🕒 <?= htmlspecialchars((string)$app['status']) ?></span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>

                            <div class="app-timeline-box">
                                <?php foreach ($app['timeline'] as $tl): ?>
                                    <div class="app-timeline-row">
                                        <span style="color:<?= htmlspecialchars((string)$tl['dot']) ?>;font-size:10px;">●</span>
                                        <span class="app-tl-date"><?= htmlspecialchars((string)$tl['date']) ?></span>
                                        <span><?= htmlspecialchars((string)$tl['text']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <div id="notifications" class="app-notice-card">
                <span class="app-notice-icon">📢</span>
                <div>
                    <div class="app-notice-title">Thông báo mới</div>
                    <div class="app-notice-sub">Nhà phỏng vấn - Công ty Truyền thông Sao Việt</div>
                    <p class="app-notice-body">
                        Hồ sơ của bạn vừa được đánh giá. Chúng tôi sẽ liên hệ với bạn sớm nhất qua email hoặc số điện thoại.
                    </p>
                    <a href="job_detail.php?id=2" class="app-notice-link">Xem thông báo chi tiết →</a>
                </div>
            </div>

            <div class="app-tip-strip">
                <span style="color:#eab308;font-size:16px;">💡</span>
                <span>Gợi ý: Hãy cập nhật hồ sơ thường xuyên để tăng cơ hội được nhà tuyển dụng chú ý và nhận được nhiều cơ hội việc làm hơn.</span>
            </div>
        </section>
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

        <div class="footer-info-inline">
            <span>✉️ <a href="mailto:lienhe@viecoi.vn">lienhe@viecoi.vn</a></span>
            <span>📞 1900 1234</span>
            <span>|</span>
            <span><a href="jobs.php">Điều khoản sử dụng</a> &nbsp;|&nbsp; <a href="auth.php">Chính sách bảo mật</a></span>
        </div>

        <div class="footer-social-row">
            <a href="index.php" class="social-circle">f</a>
            <a href="index.php" class="social-circle">▶</a>
            <a href="index.php" class="social-circle">in</a>
        </div>
    </div>
</footer>

<script>
function toggleAppDrawer(drawerId, cardId, btn) {
    const drawer = document.getElementById(drawerId);
    const card = document.getElementById(cardId);
    if (!drawer) return;
    const isOpen = drawer.style.display !== 'none';
    drawer.style.display = isOpen ? 'none' : 'block';
    if (card) {
        card.classList.toggle('is-expanded', !isOpen);
    }
    if (btn) {
        btn.textContent = isOpen ? '›' : '⌄';
    }
}
</script>
</body>
</html>