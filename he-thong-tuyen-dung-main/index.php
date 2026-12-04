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
    ? (string)($u['name'] ?? $u['full_name'] ?? $u['username'] ?? $u['email'] ?? 'Tài khoản')
    : (is_string($u) ? $u : '');

$popularCategories = [
    ['name' => 'Công nghệ thông tin', 'icon' => '&lt;/&gt;', 'theme' => 'cat-theme-1'],
    ['name' => 'Marketing', 'icon' => '📣', 'theme' => 'cat-theme-2'],
    ['name' => 'Kinh doanh', 'icon' => '📈', 'theme' => 'cat-theme-3'],
    ['name' => 'Tài chính – Kế toán', 'icon' => '⚙️', 'theme' => 'cat-theme-4'],
];

$featuredJobs = [];
try {
    if (isset($pdo) && $pdo instanceof PDO) {
        $stmt = $pdo->query("SELECT * FROM jobs ORDER BY id DESC LIMIT 3");
        $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        foreach ($rows as $r) {
            $company = $r['company_name'] ?? $r['company'] ?? 'Công ty Công nghệ ABC';
            $featuredJobs[] = [
                'id' => $r['id'] ?? 1,
                'title' => $r['title'] ?? $r['job_title'] ?? 'Lập trình viên Frontend',
                'company' => $company,
                'logo_text' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $company), 0, 7)) ?: 'ABC',
                'logo_color' => '#0b63d1',
                'salary' => $r['salary'] ?? '15–25 triệu',
                'location' => $r['location'] ?? 'Hà Nội',
                'decor' => '💻',
            ];
        }
    } elseif (isset($conn) && $conn instanceof mysqli) {
        $res = @$conn->query("SELECT * FROM jobs ORDER BY id DESC LIMIT 3");
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $company = $r['company_name'] ?? $r['company'] ?? 'Công ty Công nghệ ABC';
                $featuredJobs[] = [
                    'id' => $r['id'] ?? 1,
                    'title' => $r['title'] ?? $r['job_title'] ?? 'Lập trình viên Frontend',
                    'company' => $company,
                    'logo_text' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $company), 0, 7)) ?: 'ABC',
                    'logo_color' => '#0b63d1',
                    'salary' => $r['salary'] ?? '15–25 triệu',
                    'location' => $r['location'] ?? 'Hà Nội',
                    'decor' => '💻',
                ];
            }
        }
    }
} catch (Throwable $e) {
    // Fallback sang dữ liệu mẫu nếu bảng chưa tồn tại
}

if (empty($featuredJobs)) {
    $featuredJobs = [
        [
            'id' => 1,
            'title' => 'Lập trình viên Frontend',
            'company' => 'Công ty Công nghệ FPT',
            'logo_text' => 'FPT',
            'logo_color' => '#16a34a',
            'salary' => '15–25 triệu',
            'location' => 'Hà Nội',
            'decor' => '💻',
        ],
        [
            'id' => 2,
            'title' => 'Nhân viên Marketing',
            'company' => 'Công ty TNHH VNG Corporation',
            'logo_text' => 'VNG',
            'logo_color' => '#ea580c',
            'salary' => '10–15 triệu',
            'location' => 'TP. Hồ Chí Minh',
            'decor' => '📢',
        ],
        [
            'id' => 3,
            'title' => 'Chuyên viên Kinh doanh',
            'company' => 'Tập đoàn Công nghiệp – Viễn thông Quân đội',
            'logo_text' => 'viettel',
            'logo_color' => '#dc2626',
            'salary' => '12–20 triệu',
            'location' => 'Đà Nẵng',
            'decor' => '📊',
        ],
    ];
}

$topCompanies = [
    [
        'name' => 'Công ty Cổ phần Công nghệ FPT',
        'code' => 'FPT',
        'color' => '#16a34a',
        'query' => 'FPT',
    ],
    [
        'name' => 'Công ty Truyền thông Số Việt',
        'code' => 'VNG',
        'color' => '#ea580c',
        'query' => 'VNG',
    ],
    [
        'name' => 'Công ty Thương mại Minh Long',
        'code' => 'viettel',
        'color' => '#dc2626',
        'query' => 'Viettel',
    ],
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VIỆC ƠI — Việc hợp với bạn. Tương lai bạn chọn.</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a href="index.php" class="brand">
            <span class="brand-logo-box">💼</span>
            <span class="brand-title">VIỆC ƠI</span>
        </a>

        <nav class="nav-links">
            <a href="index.php" class="active">Trang chủ</a>
            <a href="jobs.php">Tìm việc</a>
            <a href="candidate.php">Giới thiệu</a>
        </nav>

        <div class="auth-actions">
            <?php if ($userLabel !== ''): ?>
                <span class="user-pill"><?= htmlspecialchars($userLabel) ?></span>
                <a href="logout.php" class="btn-login-outline">Đăng xuất</a>
            <?php else: ?>
                <a href="auth.php?tab=login" class="btn-login-outline">Đăng nhập</a>
                <a href="auth.php?tab=register" class="btn-register-solid">Đăng ký</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<section class="hero-section">
    <div class="hero-inner">
        <div>
            <h1 class="hero-headline">Việc hợp với bạn.<br><span>Tương lai</span> bạn chọn.</h1>
            <p class="hero-desc">Kết nối người tìm việc với doanh nghiệp phù hợp trên một nền tảng.</p>

            <div class="search-box-wrap">
                <div class="search-box-tab">💼 Tìm cơ hội việc làm của bạn</div>
                <form action="jobs.php" method="GET" class="search-form-grid">
                    <div>
                        <label class="search-label" for="hero_q">Từ khóa</label>
                        <div class="search-input-group">
                            <span>🔍</span>
                            <input id="hero_q" type="text" name="q" placeholder="Ví dụ: lập trình viên, marketing...">
                        </div>
                    </div>
                    <div>
                        <label class="search-label" for="hero_loc">Địa điểm</label>
                        <div class="search-input-group">
                            <span>📍</span>
                            <select id="hero_loc" name="location">
                                <option value="">Tất cả địa điểm</option>
                                <option value="Hà Nội">Hà Nội</option>
                                <option value="TP. Hồ Chí Minh">TP. Hồ Chí Minh</option>
                                <option value="Đà Nẵng">Đà Nẵng</option>
                                <option value="Gia Lai">Gia Lai</option>
                                <option value="Bình Định">Bình Định</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn-search-main">🔍 Tìm Kiếm</button>
                </form>
            </div>
        </div>

        <div class="hero-right-visual">
            <span class="hero-badge-float">Good Job!</span>
            <?php if (file_exists(__DIR__ . '/assets/img/hero-banner.png')): ?>
                <img src="assets/img/hero-banner.png" alt="Tìm việc nhanh tại VIỆC ƠI">
            <?php else: ?>
                <div style="font-size:48px;margin-bottom:8px;">🎓💼</div>
                <div style="font-size:15px;font-weight:700;color:var(--navy);">Cơ hội nghề nghiệp rộng mở</div>
                <div style="font-size:12.5px;color:var(--text-sub);margin-top:4px;">Đặt ảnh minh họa tại <code>assets/img/hero-banner.png</code></div>
            <?php endif; ?>
        </div>
    </div>
</section>

<main class="main-container">
    <div class="block-heading">
        <h2>Ngành nghề phổ biến</h2>
        <a href="jobs.php">Xem tất cả →</a>
    </div>

    <div class="popular-cats-grid">
        <?php foreach ($popularCategories as $cat): ?>
            <a href="jobs.php?cat=<?= urlencode($cat['name']) ?>" class="pop-cat-card <?= htmlspecialchars($cat['theme']) ?>">
                <span class="pop-cat-icon"><?= $cat['icon'] ?></span>
                <span><?= htmlspecialchars($cat['name']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="block-heading">
        <h2>Việc làm nổi bật</h2>
        <a href="jobs.php">Xem tất cả →</a>
    </div>

    <div class="featured-3-grid">
        <?php foreach ($featuredJobs as $job): ?>
            <div class="job-card-modern">
                <div>
                    <div class="job-card-top-row">
                        <span class="job-logo-text" style="color:<?= htmlspecialchars($job['logo_color']) ?>;">
                            <?= htmlspecialchars($job['logo_text']) ?>
                        </span>
                        <span class="badge-top-hiring">★ Top tuyển dụng</span>
                    </div>

                    <div style="margin-top:12px;">
                        <div class="job-card-title"><?= htmlspecialchars($job['title']) ?></div>
                        <div class="job-card-company"><?= htmlspecialchars($job['company']) ?></div>
                        <div class="job-card-meta">
                            <span>💼 <?= htmlspecialchars($job['salary']) ?></span>
                            <span>📍 <?= htmlspecialchars($job['location']) ?></span>
                        </div>
                    </div>
                </div>

                <div class="job-card-bottom">
                    <a href="job_detail.php?id=<?= (int)$job['id'] ?>" class="btn-detail-pill">Xem chi tiết →</a>
                    <span class="job-decor-icon"><?= $job['decor'] ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="block-heading">
        <h2>Top công ty tuyển dụng</h2>
        <a href="jobs.php">Xem tất cả →</a>
    </div>

    <div class="top-companies-3-grid">
        <?php foreach ($topCompanies as $comp): ?>
            <a href="jobs.php?q=<?= urlencode($comp['query']) ?>" class="company-card-box">
                <div class="company-logo-big" style="color:<?= htmlspecialchars($comp['color']) ?>;">
                    <?= htmlspecialchars($comp['code']) ?>
                </div>
                <div>
                    <div class="company-card-name"><?= htmlspecialchars($comp['name']) ?></div>
                    <div class="company-card-link">Xem việc làm đang tuyển →</div>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <section class="cta-banner-strip">
        <div>
            <h3>Một nơi kết nối, nhiều cơ hội phát triển</h3>
            <p>Tìm việc phù hợp • Gọi hồ sơ trực tuyến • Theo dõi kết quả nhanh chóng</p>
        </div>
        <a href="jobs.php" class="btn-explore-white">Khám phá ngay →</a>
    </section>

    <div class="block-heading">
        <h2>Cẩm nang nghề nghiệp</h2>
    </div>

    <div class="handbook-3-row">
        <a href="jobs.php" class="handbook-item">
            <span class="handbook-icon">📄</span>
            <span>Chuẩn bị CV hiệu quả</span>
        </a>
        <a href="jobs.php" class="handbook-item">
            <span class="handbook-icon">👥</span>
            <span>Kinh nghiệm phỏng vấn</span>
        </a>
        <a href="jobs.php" class="handbook-item">
            <span class="handbook-icon">🧭</span>
            <span>Định hướng nghề nghiệp</span>
        </a>
    </div>
</main>

<footer class="jobconnect-footer">
    <div class="jobconnect-footer-inner">
        <div>
            <div style="display:flex;align-items:center;gap:10px;">
                <span class="brand-logo-box">💼</span>
                <div>
                    <div class="footer-brand-title">VIỆC ƠI</div>
                    <div class="footer-brand-sub">Kết nối cơ hội việc làm, kiến tạo tương lai</div>
                </div>
            </div>
        </div>

        <div class="footer-contact-col">
            <div>Liên hệ: <a href="mailto:hotro@viecoi.vn">hotro@viecoi.vn</a></div>
            <div><a href="jobs.php">Điều khoản sử dụng</a> &nbsp;|&nbsp; <a href="auth.php">Chính sách bảo mật</a></div>
        </div>

        <div class="footer-social-row">
            <a href="index.php" class="social-circle">f</a>
            <a href="index.php" class="social-circle">▶</a>
            <a href="index.php" class="social-circle">in</a>
            <a href="index.php" class="social-circle">Z</a>
        </div>
    </div>
</footer>
</body>
</html>