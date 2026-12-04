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
    ? (string)($u['name'] ?? $u['full_name'] ?? $u['username'] ?? $u['email'] ?? 'Quản trị viên')
    : (is_string($u) && $u !== '' ? $u : 'Quản trị viên');

if (!isset($_SESSION['employer_jobs']) || !is_array($_SESSION['employer_jobs'])) {
    $_SESSION['employer_jobs'] = [
        [
            'id' => 1,
            'title' => 'Lập trình viên Frontend',
            'status' => 'open',
            'applicants' => 3,
            'deadline' => '31/12/2026',
        ],
        [
            'id' => 2,
            'title' => 'Nhân viên Marketing',
            'status' => 'pending',
            'applicants' => 0,
            'deadline' => '31/12/2026',
        ],
        [
            'id' => 3,
            'title' => 'Chuyên viên Kinh doanh',
            'status' => 'closed',
            'applicants' => 8,
            'deadline' => '30/11/2026',
        ],
        [
            'id' => 4,
            'title' => 'Nhân viên Kế toán',
            'status' => 'expired',
            'applicants' => 5,
            'deadline' => '25/11/2026',
        ],
    ];
}

$statusMsg = '';
$errorMsg = '';
$openAddBox = isset($_GET['add']) && $_GET['add'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    $jobId = (int)($_POST['job_id'] ?? 0);

    if ($act === 'add_job') {
        $title = trim((string)($_POST['title'] ?? ''));
        $deadline = trim((string)($_POST['deadline'] ?? '31/12/2026'));
        $status = (string)($_POST['status'] ?? 'open');
        if (!in_array($status, ['open', 'pending', 'closed', 'expired'], true)) {
            $status = 'open';
        }
        if ($title === '') {
            $errorMsg = 'Vui lòng nhập tên vị trí tuyển dụng.';
            $openAddBox = true;
        } else {
            $nextId = 1;
            foreach ($_SESSION['employer_jobs'] as $item) {
                $nextId = max($nextId, (int)($item['id'] ?? 0) + 1);
            }
            array_unshift($_SESSION['employer_jobs'], [
                'id' => $nextId,
                'title' => $title,
                'status' => $status,
                'applicants' => 0,
                'deadline' => $deadline !== '' ? $deadline : '31/12/2026',
            ]);
            $statusMsg = 'Đã thêm tin tuyển dụng "' . $title . '".';
        }
    } elseif ($act === 'change_status') {
        $newStatus = (string)($_POST['status'] ?? 'open');
        if (in_array($newStatus, ['open', 'pending', 'closed', 'expired'], true)) {
            foreach ($_SESSION['employer_jobs'] as &$item) {
                if ((int)$item['id'] === $jobId) {
                    $item['status'] = $newStatus;
                    $statusMsg = 'Đã cập nhật trạng thái cho tin "' . $item['title'] . '".';
                    break;
                }
            }
            unset($item);
        }
    } elseif ($act === 'close_job') {
        foreach ($_SESSION['employer_jobs'] as &$item) {
            if ((int)$item['id'] === $jobId) {
                $item['status'] = 'closed';
                $statusMsg = 'Đã đóng tin tuyển dụng "' . $item['title'] . '".';
                break;
            }
        }
        unset($item);
    } elseif ($act === 'delete_job') {
        $_SESSION['employer_jobs'] = array_values(array_filter(
            $_SESSION['employer_jobs'],
            fn($item) => (int)$item['id'] !== $jobId
        ));
        $statusMsg = 'Đã xóa tin tuyển dụng khỏi danh sách.';
    }
}

$allEmpJobs = $_SESSION['employer_jobs'];
$search = trim((string)($_GET['q'] ?? ''));
$tab = (string)($_GET['tab'] ?? 'all');
$statusDropdown = (string)($_GET['status'] ?? '');

$activeFilterStatus = $statusDropdown !== '' ? $statusDropdown : ($tab !== 'all' ? $tab : '');

$counts = [
    'all' => count($allEmpJobs),
    'open' => 0,
    'pending' => 0,
    'closed' => 0,
    'expired' => 0,
];
foreach ($allEmpJobs as $item) {
    $st = $item['status'] ?? 'open';
    if (isset($counts[$st])) {
        $counts[$st]++;
    }
}

$filtered = array_values(array_filter($allEmpJobs, function ($item) use ($search, $activeFilterStatus) {
    if ($activeFilterStatus !== '' && ($item['status'] ?? '') !== $activeFilterStatus) {
        return false;
    }
    if ($search !== '' && mb_stripos((string)($item['title'] ?? ''), $search, 0, 'UTF-8') === false) {
        return false;
    }
    return true;
}));

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 6;
$totalFiltered = count($filtered);
$totalPages = max(1, (int)ceil($totalFiltered / $perPage));
$page = min($page, $totalPages);
$pagedJobs = array_slice($filtered, ($page - 1) * $perPage, $perPage);

function emp_status_class(string $st): string {
    return match ($st) {
        'open' => 'st-open',
        'pending' => 'st-pending',
        'closed' => 'st-closed',
        'expired' => 'st-expired',
        default => 'st-open',
    };
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý tin tuyển dụng — VIỆC ƠI</title>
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
            <a href="employer.php" class="emp-profile-pill">
                <span class="emp-avatar-circle">👤</span>
                <span><?= htmlspecialchars($userLabel) ?> ▾</span>
            </a>
            <a href="logout.php" class="btn-login-outline">Đăng xuất</a>
        </div>
    </div>
</header>

<main class="emp-page-bg">
    <div class="emp-page-inner">
        <aside class="emp-sidebar-card">
            <div class="emp-sidebar-top">
                <span>🎛️</span>
                <span>NHÀ TUYỂN DỤNG</span>
            </div>

            <div class="emp-company-mini">
                <span>🏢</span>
                <span>Công ty Công nghệ ABC</span>
            </div>

            <nav class="emp-nav-list">
                <a href="employer.php" class="emp-nav-link">
                    <span>🏠</span>
                    <span>Tổng quan</span>
                </a>
                <a href="employer.php?tab=all" class="emp-nav-link active">
                    <span>💼</span>
                    <span>Tin tuyển dụng</span>
                </a>
                <a href="candidate.php" class="emp-nav-link">
                    <span>👥</span>
                    <span>Hồ sơ ứng viên</span>
                </a>
                <a href="jobs.php" class="emp-nav-link">
                    <span>ℹ️</span>
                    <span>Thông tin công ty</span>
                </a>
                <a href="auth.php?tab=login" class="emp-nav-link">
                    <span>⚙️</span>
                    <span>Cài đặt tài khoản</span>
                </a>
            </nav>

            <div class="emp-logout-row">
                <a href="logout.php" class="emp-nav-link">
                    <span>↪</span>
                    <span>Đăng xuất</span>
                </a>
            </div>
        </aside>

        <section class="emp-main-card">
            <div class="emp-heading-row">
                <span class="emp-heading-icon">💼</span>
                <h1 class="emp-main-title">Quản lý tin tuyển dụng</h1>
            </div>
            <p class="emp-main-sub">Theo dõi và quản lý các tin tuyển dụng của doanh nghiệp.</p>

            <?php if ($errorMsg !== ''): ?>
                <div class="msg-err"><?= htmlspecialchars($errorMsg) ?></div>
            <?php endif; ?>
            <?php if ($statusMsg !== ''): ?>
                <div class="msg-ok"><?= htmlspecialchars($statusMsg) ?></div>
            <?php endif; ?>

            <form action="employer.php" method="GET" class="emp-toolbar-row">
                <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
                <div class="emp-search-box">
                    <span>🔍</span>
                    <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Tìm kiếm tên công việc...">
                </div>

                <select name="status" class="emp-status-filter" onchange="this.form.submit()">
                    <option value="" <?= $statusDropdown === '' ? 'selected' : '' ?>>Tất cả trạng thái</option>
                    <option value="open" <?= $statusDropdown === 'open' ? 'selected' : '' ?>>Đang mở</option>
                    <option value="pending" <?= $statusDropdown === 'pending' ? 'selected' : '' ?>>Chờ duyệt</option>
                    <option value="closed" <?= $statusDropdown === 'closed' ? 'selected' : '' ?>>Đã đóng</option>
                    <option value="expired" <?= $statusDropdown === 'expired' ? 'selected' : '' ?>>Hết hạn</option>
                </select>

                <button type="button" class="btn-emp-add" onclick="toggleAddJobBox()">
                    <span>+</span>
                    <span>Thêm tin tuyển dụng</span>
                </button>
            </form>

            <div id="addJobBox" class="emp-add-drawer" style="display:<?= $openAddBox ? 'block' : 'none' ?>;">
                <form method="POST">
                    <input type="hidden" name="action" value="add_job">
                    <div class="auth-row-2" style="margin-bottom:12px;">
                        <div>
                            <label class="emp-filter-label" for="new_title">Vị trí tuyển dụng</label>
                            <input id="new_title" type="text" name="title" class="input-ui" placeholder="VD: Lập trình viên Backend PHP" required>
                        </div>
                        <div>
                            <label class="emp-filter-label" for="new_deadline">Hạn nộp</label>
                            <input id="new_deadline" type="text" name="deadline" class="input-ui" value="31/12/2026" placeholder="dd/mm/yyyy">
                        </div>
                    </div>
                    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                        <select name="status" class="emp-status-filter" style="height:38px;">
                            <option value="open">Đang mở</option>
                            <option value="pending">Chờ duyệt</option>
                            <option value="closed">Đã đóng</option>
                        </select>
                        <button type="submit" class="btn-emp-add" style="height:38px;">Lưu tin mới</button>
                    </div>
                </form>
            </div>

            <div class="emp-tabs-bar">
                <a href="employer.php?tab=all&amp;q=<?= urlencode($search) ?>" class="emp-tab-item <?= ($tab === 'all' && $statusDropdown === '') ? 'active' : '' ?>">
                    Tất cả (<?= $counts['all'] ?>)
                </a>
                <a href="employer.php?tab=open&amp;q=<?= urlencode($search) ?>" class="emp-tab-item <?= $activeFilterStatus === 'open' ? 'active' : '' ?>">
                    Đang mở (<?= $counts['open'] ?>)
                </a>
                <a href="employer.php?tab=pending&amp;q=<?= urlencode($search) ?>" class="emp-tab-item <?= $activeFilterStatus === 'pending' ? 'active' : '' ?>">
                    Chờ duyệt (<?= $counts['pending'] ?>)
                </a>
                <a href="employer.php?tab=closed&amp;q=<?= urlencode($search) ?>" class="emp-tab-item <?= $activeFilterStatus === 'closed' ? 'active' : '' ?>">
                    Đã đóng (<?= $counts['closed'] ?>)
                </a>
                <a href="employer.php?tab=expired&amp;q=<?= urlencode($search) ?>" class="emp-tab-item <?= $activeFilterStatus === 'expired' ? 'active' : '' ?>">
                    Hết hạn (<?= $counts['expired'] ?>)
                </a>
            </div>

            <div class="emp-table-wrap">
                <table class="emp-jobs-table">
                    <thead>
                        <tr>
                            <th>Vị trí tuyển dụng</th>
                            <th>Trạng thái</th>
                            <th>Ứng viên</th>
                            <th>Hạn nộp</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pagedJobs)): ?>
                            <tr>
                                <td colspan="4" style="text-align:center;padding:24px;color:var(--muted);">
                                    Không có tin tuyển dụng nào phù hợp với bộ lọc hiện tại.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($pagedJobs as $job): ?>
                                <?php $st = (string)($job['status'] ?? 'open'); ?>
                                <tr>
                                    <td>
                                        <div class="emp-job-name"><?= htmlspecialchars((string)$job['title']) ?></div>
                                        <div class="emp-row-actions">
                                            <a href="job_detail.php?id=<?= (int)$job['id'] ?>">Sửa</a>
                                            <?php if ($st !== 'closed'): ?>
                                                <span>|</span>
                                                <form method="POST" style="display:inline;margin:0;">
                                                    <input type="hidden" name="action" value="close_job">
                                                    <input type="hidden" name="job_id" value="<?= (int)$job['id'] ?>">
                                                    <button type="submit" onclick="return confirm('Xác nhận đóng tin tuyển dụng này?')">Đóng tin</button>
                                                </form>
                                            <?php endif; ?>
                                            <span>|</span>
                                            <form method="POST" style="display:inline;margin:0;">
                                                <input type="hidden" name="action" value="delete_job">
                                                <input type="hidden" name="job_id" value="<?= (int)$job['id'] ?>">
                                                <button type="submit" onclick="return confirm('Xác nhận xóa tin tuyển dụng này?')">Xóa</button>
                                            </form>
                                        </div>
                                    </td>
                                    <td>
                                        <form method="POST" style="margin:0;">
                                            <input type="hidden" name="action" value="change_status">
                                            <input type="hidden" name="job_id" value="<?= (int)$job['id'] ?>">
                                            <select name="status" class="emp-status-select <?= emp_status_class($st) ?>" onchange="this.form.submit()">
                                                <option value="open" <?= $st === 'open' ? 'selected' : '' ?>>● Đang mở</option>
                                                <option value="pending" <?= $st === 'pending' ? 'selected' : '' ?>>● Chờ duyệt</option>
                                                <option value="closed" <?= $st === 'closed' ? 'selected' : '' ?>>● Đã đóng</option>
                                                <option value="expired" <?= $st === 'expired' ? 'selected' : '' ?>>● Hết hạn</option>
                                            </select>
                                        </form>
                                    </td>
                                    <td>
                                        <a href="candidate.php" class="emp-applicants-link">
                                            <?= (int)($job['applicants'] ?? 0) ?> ứng viên
                                        </a>
                                    </td>
                                    <td style="font-weight:600;color:var(--text);">
                                        <?= htmlspecialchars((string)($job['deadline'] ?? '31/12/2026')) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="emp-footer-meta">
                <div style="font-size:13.5px;font-weight:600;color:var(--text);">
                    Hiển thị <?= count($pagedJobs) ?> trên <?= $totalFiltered ?> tin tuyển dụng
                </div>

                <div style="display:flex;gap:6px;align-items:center;">
                    <a href="employer.php?tab=<?= urlencode($tab) ?>&amp;q=<?= urlencode($search) ?>&amp;page=<?= max(1, $page - 1) ?>" class="page-num-btn">&lt;</a>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <a href="employer.php?tab=<?= urlencode($tab) ?>&amp;q=<?= urlencode($search) ?>&amp;page=<?= $p ?>" class="page-num-btn <?= $p === $page ? 'active' : '' ?>">
                            <?= $p ?>
                        </a>
                    <?php endfor; ?>
                    <a href="employer.php?tab=<?= urlencode($tab) ?>&amp;q=<?= urlencode($search) ?>&amp;page=<?= min($totalPages, $page + 1) ?>" class="page-num-btn">&gt;</a>
                </div>
            </div>

            <div class="emp-notice-banner">
                <span style="color:var(--primary);font-size:16px;">ⓘ</span>
                <span>Đóng hoặc xóa tin cần được xác nhận trước khi thực hiện.</span>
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
function toggleAddJobBox() {
    const box = document.getElementById('addJobBox');
    if (!box) return;
    box.style.display = (box.style.display === 'none' || box.style.display === '') ? 'block' : 'none';
}
</script>
</body>
</html>