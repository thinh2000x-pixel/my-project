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

$q = trim((string)($_GET['q'] ?? ''));
$category = trim((string)($_GET['category'] ?? $_GET['cat'] ?? ''));
$location = trim((string)($_GET['location'] ?? ''));
$salaryFilter = trim((string)($_GET['salary'] ?? ''));
$jobType = trim((string)($_GET['type'] ?? ''));
$experience = trim((string)($_GET['exp'] ?? ''));
$sort = trim((string)($_GET['sort'] ?? 'newest'));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 6;

$allJobs = [];
try {
    if (isset($pdo) && $pdo instanceof PDO) {
        $stmt = $pdo->query("SELECT * FROM jobs ORDER BY id DESC");
        $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        foreach ($rows as $r) {
            $allJobs[] = [
                'id' => (int)($r['id'] ?? 1),
                'title' => (string)($r['title'] ?? $r['job_title'] ?? 'Vị trí tuyển dụng'),
                'company' => (string)($r['company_name'] ?? $r['company'] ?? 'Doanh nghiệp tuyển dụng'),
                'category' => (string)($r['category'] ?? 'Công nghệ thông tin'),
                'location' => (string)($r['location'] ?? 'Hà Nội'),
                'salary' => (string)($r['salary'] ?? 'Thỏa thuận'),
                'salary_min' => (int)($r['salary_min'] ?? 12),
                'type' => (string)($r['job_type'] ?? 'Toàn thời gian'),
                'exp' => (string)($r['experience'] ?? 'Không yêu cầu'),
                'deadline_text' => (string)($r['deadline_text'] ?? 'Còn 20 ngày'),
                'icon' => '💼',
                'icon_color' => '#0b63d1',
            ];
        }
    } elseif (isset($conn) && $conn instanceof mysqli) {
        $res = @$conn->query("SELECT * FROM jobs ORDER BY id DESC");
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $allJobs[] = [
                    'id' => (int)($r['id'] ?? 1),
                    'title' => (string)($r['title'] ?? $r['job_title'] ?? 'Vị trí tuyển dụng'),
                    'company' => (string)($r['company_name'] ?? $r['company'] ?? 'Doanh nghiệp tuyển dụng'),
                    'category' => (string)($r['category'] ?? 'Công nghệ thông tin'),
                    'location' => (string)($r['location'] ?? 'Hà Nội'),
                    'salary' => (string)($r['salary'] ?? 'Thỏa thuận'),
                    'salary_min' => (int)($r['salary_min'] ?? 12),
                    'type' => (string)($r['job_type'] ?? 'Toàn thời gian'),
                    'exp' => (string)($r['experience'] ?? 'Không yêu cầu'),
                    'deadline_text' => (string)($r['deadline_text'] ?? 'Còn 20 ngày'),
                    'icon' => '💼',
                    'icon_color' => '#0b63d1',
                ];
            }
        }
    }
} catch (Throwable $e) {
    // Dùng dữ liệu mẫu khi chưa có bảng hoặc khác tên cột
}

if (empty($allJobs)) {
    $allJobs = [
        [
            'id' => 1,
            'title' => 'Lập trình viên Frontend',
            'company' => 'Công ty Công nghệ ABC',
            'category' => 'Công nghệ thông tin',
            'location' => 'Hà Nội',
            'salary' => '15–25 triệu',
            'salary_min' => 15,
            'type' => 'Toàn thời gian',
            'exp' => '1–2 năm',
            'deadline_text' => 'Còn 20 ngày',
            'icon' => '🌀',
            'icon_color' => '#0284c7',
        ],
        [
            'id' => 2,
            'title' => 'Nhân viên Marketing',
            'company' => 'Công ty Truyền thông Sao Việt',
            'category' => 'Marketing',
            'location' => 'TP. Hồ Chí Minh',
            'salary' => '10–15 triệu',
            'salary_min' => 10,
            'type' => 'Toàn thời gian',
            'exp' => 'Dưới 1 năm',
            'deadline_text' => 'Còn 20 ngày',
            'icon' => '💠',
            'icon_color' => '#7c3aed',
        ],
        [
            'id' => 3,
            'title' => 'Chuyên viên Kinh doanh',
            'company' => 'Công ty Thương mại Minh Long',
            'category' => 'Kinh doanh',
            'location' => 'Đà Nẵng',
            'salary' => '12–20 triệu',
            'salary_min' => 12,
            'type' => 'Toàn thời gian',
            'exp' => '1–2 năm',
            'deadline_text' => 'Còn 20 ngày',
            'icon' => '🍃',
            'icon_color' => '#16a34a',
        ],
        [
            'id' => 4,
            'title' => 'Nhân viên Kế toán',
            'company' => 'Công ty Dịch vụ An Phát',
            'category' => 'Tài chính – Kế toán',
            'location' => 'Hà Nội',
            'salary' => '10–14 triệu',
            'salary_min' => 10,
            'type' => 'Toàn thời gian',
            'exp' => '1–2 năm',
            'deadline_text' => 'Còn 20 ngày',
            'icon' => '📊',
            'icon_color' => '#ea580c',
        ],
        [
            'id' => 5,
            'title' => 'Thiết kế UI/UX',
            'company' => 'Công ty Sáng tạo Nova',
            'category' => 'Công nghệ thông tin',
            'location' => 'TP. Hồ Chí Minh',
            'salary' => '15–22 triệu',
            'salary_min' => 15,
            'type' => 'Toàn thời gian',
            'exp' => '1–2 năm',
            'deadline_text' => 'Còn 20 ngày',
            'icon' => '🖥️',
            'icon_color' => '#0f172a',
        ],
        [
            'id' => 6,
            'title' => 'Thực tập sinh Nhân sự',
            'company' => 'Công ty Giải pháp Việt',
            'category' => 'Nhân sự',
            'location' => 'Hà Nội',
            'salary' => 'Thỏa thuận',
            'salary_min' => 5,
            'type' => 'Thực tập',
            'exp' => 'Không yêu cầu',
            'deadline_text' => 'Còn 20 ngày',
            'icon' => '⚙️',
            'icon_color' => '#4f46e5',
        ],
    ];
}

$normCat = str_replace("\n", ' ', $category);

$filteredJobs = array_values(array_filter($allJobs, function ($job) use ($q, $normCat, $location, $salaryFilter, $jobType, $experience) {
    if ($q !== '') {
        $haystack = $job['title'] . ' ' . $job['company'] . ' ' . $job['category'] . ' ' . $job['location'];
        if (mb_stripos($haystack, $q, 0, 'UTF-8') === false) {
            return false;
        }
    }
    if ($normCat !== '' && mb_stripos($job['category'], $normCat, 0, 'UTF-8') === false) {
        return false;
    }
    if ($location !== '' && mb_stripos($job['location'], $location, 0, 'UTF-8') === false) {
        return false;
    }
    if ($salaryFilter === '10+' && (int)$job['salary_min'] < 10) {
        return false;
    }
    if ($salaryFilter === '15+' && (int)$job['salary_min'] < 15) {
        return false;
    }
    if ($jobType !== '' && mb_stripos($job['type'], $jobType, 0, 'UTF-8') === false) {
        return false;
    }
    if ($experience !== '' && mb_stripos($job['exp'], $experience, 0, 'UTF-8') === false) {
        return false;
    }
    return true;
}));

if ($sort === 'salary_desc') {
    usort($filteredJobs, fn($a, $b) => ((int)$b['salary_min']) <=> ((int)$a['salary_min']));
} elseif ($sort === 'title_asc') {
    usort($filteredJobs, fn($a, $b) => strcmp($a['title'], $b['title']));
} else {
    usort($filteredJobs, fn($a, $b) => ((int)$a['id']) <=> ((int)$b['id']));
}

$totalJobs = count($filteredJobs);
$totalPages = max(1, (int)ceil($totalJobs / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$pagedJobs = array_slice($filteredJobs, $offset, $perPage);

function build_jobs_url(array $override = []): string {
    $params = array_merge($_GET, $override);
    foreach ($params as $k => $v) {
        if ($v === '' || $v === null) {
            unset($params[$k]);
        }
    }
    $qs = http_build_query($params);
    return 'jobs.php' . ($qs !== '' ? '?' . $qs : '');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tất cả việc làm — VIỆC ƠI</title>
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
            <a href="jobs.php" class="active">Tìm việc</a>
            <a href="candidate.php">Giới thiệu</a>
        </nav>

        <div class="auth-actions">
            <?php if ($userLabel !== ''): ?>
                <a href="employer.php" class="user-pill"><?= htmlspecialchars($userLabel) ?></a>
                <a href="logout.php" class="btn-login-outline">Đăng xuất</a>
            <?php else: ?>
                <a href="auth.php?tab=login" style="color:var(--primary);font-weight:700;font-size:13.5px;">Đăng nhập</a>
                <span style="color:var(--muted);">/</span>
                <a href="auth.php?tab=register" style="color:var(--primary);font-weight:700;font-size:13.5px;">Đăng ký</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main class="jobs-page-bg">
    <div class="jobs-page-inner">
        <h1 class="jobs-top-title">Tất cả việc làm</h1>

        <form id="jobsMainForm" action="jobs.php" method="GET">
            <div class="jobs-search-bar">
                <div class="jobs-search-input-box">
                    <span>🔍</span>
                    <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Nhập tên công việc, vị trí hoặc kỹ năng">
                </div>
                <button type="submit" class="btn-jobs-search">Tìm kiếm</button>
            </div>

            <div class="jobs-layout-2col">
                <aside class="jobs-filter-box">
                    <div class="jobs-filter-heading">
                        <span>▼</span>
                        <span>Bộ lọc việc làm</span>
                    </div>

                    <div class="jobs-filter-group">
                        <label class="jobs-filter-label" for="f_category">Ngành nghề</label>
                        <select id="f_category" name="category" class="jobs-filter-select">
                            <option value="">Tất cả</option>
                            <?php foreach (['Công nghệ thông tin', 'Marketing', 'Kinh doanh', 'Tài chính – Kế toán', 'Nhân sự'] as $optCat): ?>
                                <option value="<?= htmlspecialchars($optCat) ?>" <?= mb_stripos($normCat, $optCat, 0, 'UTF-8') !== false ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($optCat) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="jobs-filter-group">
                        <label class="jobs-filter-label" for="f_location">Địa điểm</label>
                        <select id="f_location" name="location" class="jobs-filter-select">
                            <option value="">Tất cả</option>
                            <?php foreach (['Hà Nội', 'TP. Hồ Chí Minh', 'Đà Nẵng', 'Gia Lai', 'Bình Định'] as $optLoc): ?>
                                <option value="<?= htmlspecialchars($optLoc) ?>" <?= mb_stripos($location, $optLoc, 0, 'UTF-8') !== false ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($optLoc) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="jobs-filter-group">
                        <label class="jobs-filter-label" for="f_salary">Mức lương</label>
                        <select id="f_salary" name="salary" class="jobs-filter-select">
                            <option value="" <?= $salaryFilter === '' ? 'selected' : '' ?>>Tất cả</option>
                            <option value="10+" <?= $salaryFilter === '10+' ? 'selected' : '' ?>>Từ 10 triệu</option>
                            <option value="15+" <?= $salaryFilter === '15+' ? 'selected' : '' ?>>Từ 15 triệu</option>
                        </select>
                    </div>

                    <div class="jobs-filter-group">
                        <label class="jobs-filter-label" for="f_type">Hình thức làm việc</label>
                        <select id="f_type" name="type" class="jobs-filter-select">
                            <option value="" <?= $jobType === '' ? 'selected' : '' ?>>Tất cả</option>
                            <?php foreach (['Toàn thời gian', 'Bán thời gian', 'Thực tập'] as $optType): ?>
                                <option value="<?= htmlspecialchars($optType) ?>" <?= $jobType === $optType ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($optType) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="jobs-filter-group">
                        <label class="jobs-filter-label" for="f_exp">Kinh nghiệm</label>
                        <select id="f_exp" name="exp" class="jobs-filter-select">
                            <option value="" <?= $experience === '' ? 'selected' : '' ?>>Tất cả</option>
                            <?php foreach (['Không yêu cầu', 'Dưới 1 năm', '1–2 năm'] as $optExp): ?>
                                <option value="<?= htmlspecialchars($optExp) ?>" <?= $experience === $optExp ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($optExp) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn-apply-filter">☰ Áp dụng bộ lọc</button>
                </aside>

                <section>
                    <div class="jobs-results-bar">
                        <div class="jobs-count-text"><?= $totalJobs ?> việc làm phù hợp</div>
                        <select name="sort" class="jobs-sort-select" onchange="document.getElementById('jobsMainForm').submit()">
                            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>⇅ Mới nhất</option>
                            <option value="salary_desc" <?= $sort === 'salary_desc' ? 'selected' : '' ?>>Lương cao đến thấp</option>
                            <option value="title_asc" <?= $sort === 'title_asc' ? 'selected' : '' ?>>Tên A – Z</option>
                        </select>
                    </div>

                    <?php if (empty($pagedJobs)): ?>
                        <div class="card-box" style="text-align:center;">
                            Không có kết quả nào khớp với điều kiện tìm kiếm hiện tại.
                            <div style="margin-top:10px;"><a href="jobs.php">Xem tất cả việc làm</a></div>
                        </div>
                    <?php else: ?>
                        <div class="jobs-cards-2col">
                            <?php foreach ($pagedJobs as $job): ?>
                                <article class="job-result-card">
                                    <div class="job-result-logo" style="color:<?= htmlspecialchars($job['icon_color']) ?>;">
                                        <?= $job['icon'] ?>
                                    </div>
                                    <div class="job-result-body">
                                        <h2 class="job-result-title"><?= htmlspecialchars($job['title']) ?></h2>
                                        <div class="job-result-company">
                                            <span>🏢</span>
                                            <span><?= htmlspecialchars($job['company']) ?></span>
                                        </div>
                                        <div class="job-result-line">
                                            <span>💼 <?= htmlspecialchars($job['salary']) ?></span>
                                            <span>•</span>
                                            <span>📍 <?= htmlspecialchars($job['location']) ?></span>
                                        </div>
                                        <div class="job-result-bottom">
                                            <div class="job-result-submeta">
                                                <span>🕒 <?= htmlspecialchars($job['type']) ?></span>
                                                <span>•</span>
                                                <span><?= htmlspecialchars($job['deadline_text']) ?></span>
                                            </div>
                                            <a href="job_detail.php?id=<?= (int)$job['id'] ?>" class="btn-job-detail-sm">Xem chi tiết</a>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <nav class="jobs-pagination" aria-label="Phân trang">
                        <a href="<?= htmlspecialchars(build_jobs_url(['page' => max(1, $page - 1)])) ?>" class="page-num-btn">&lt;</a>
                        <?php for ($p = 1; $p <= max(3, $totalPages); $p++): ?>
                            <a href="<?= htmlspecialchars(build_jobs_url(['page' => $p])) ?>" class="page-num-btn <?= $p === $page ? 'active' : '' ?>">
                                <?= $p ?>
                            </a>
                        <?php endfor; ?>
                        <a href="<?= htmlspecialchars(build_jobs_url(['page' => min(max(3, $totalPages), $page + 1)])) ?>" class="page-num-btn">&gt;</a>
                    </nav>

                    <div class="jobs-empty-tip">
                        Không có kết quả? Hãy thử thay đổi từ khóa hoặc điều kiện lọc.
                    </div>
                </section>
            </div>
        </form>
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
</body>
</html>