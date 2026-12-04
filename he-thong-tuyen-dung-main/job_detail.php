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

$id = max(1, (int)($_GET['id'] ?? 1));

$jobsCatalog = [
    1 => [
        'id' => 1,
        'title' => 'Lập trình viên Frontend',
        'company' => 'Công ty Công nghệ ABC',
        'location' => 'Hà Nội',
        'salary' => '15–25 triệu',
        'type' => 'Toàn thời gian',
        'deadline' => '31/12/2026',
        'scale' => '50–100 nhân sự',
        'field' => 'Công nghệ thông tin',
        'address' => 'Cầu Giấy, Hà Nội',
        'website' => 'abc-example.vn',
        'desc' => [
            'Phát triển giao diện website bằng React, HTML và CSS.',
            'Phối hợp với nhóm thiết kế để triển khai giao diện.',
            'Tối ưu tốc độ, khả năng truy cập và trải nghiệm người dùng.',
        ],
        'req' => [
            'Tốt nghiệp chuyên ngành Công nghệ thông tin hoặc liên quan.',
            'Có ít nhất 1 năm kinh nghiệm phát triển Frontend.',
            'Nắm vững JavaScript, React và quản lý phiên bản Git.',
            'Có khả năng làm việc nhóm và chủ động học hỏi.',
        ],
        'benefits' => [
            'Thu nhập 15–25 triệu/tháng theo năng lực.',
            'Tham gia bảo hiểm và nghỉ phép theo quy định.',
            'Được đào tạo chuyên môn và làm việc trong môi trường hỗ trợ.',
            'Cơ hội phát triển nghề nghiệp và đánh giá định kỳ.',
        ],
    ],
    2 => [
        'id' => 2,
        'title' => 'Nhân viên Marketing',
        'company' => 'Công ty Truyền thông Sao Việt',
        'location' => 'TP. Hồ Chí Minh',
        'salary' => '10–15 triệu',
        'type' => 'Toàn thời gian',
        'deadline' => '28/12/2026',
        'scale' => '100–250 nhân sự',
        'field' => 'Marketing & Truyền thông',
        'address' => 'Quận 1, TP. Hồ Chí Minh',
        'website' => 'saoviet-media.vn',
        'desc' => [
            'Lên kế hoạch và triển khai nội dung truyền thông đa kênh.',
            'Theo dõi hiệu quả chiến dịch và tối ưu chi phí quảng cáo.',
            'Phối hợp với đội ngũ thiết kế và kinh doanh ra mắt sản phẩm.',
        ],
        'req' => [
            'Tốt nghiệp chuyên ngành Marketing, Truyền thông hoặc liên quan.',
            'Có tư duy sáng tạo, viết nội dung tốt và nhạy bén xu hướng.',
            'Thành thạo các công cụ văn phòng và mạng xã hội phổ biến.',
        ],
        'benefits' => [
            'Thu nhập 10–15 triệu/tháng kèm thưởng hiệu quả chiến dịch.',
            'Đầy đủ chế độ bảo hiểm, nghỉ lễ tết và du lịch hàng năm.',
            'Môi trường làm việc trẻ trung, năng động.',
        ],
    ],
];

$job = $jobsCatalog[$id] ?? $jobsCatalog[1];

try {
    if (isset($pdo) && $pdo instanceof PDO) {
        $stmt = $pdo->prepare("SELECT * FROM jobs WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $job['title'] = (string)($row['title'] ?? $row['job_title'] ?? $job['title']);
            $job['company'] = (string)($row['company_name'] ?? $row['company'] ?? $job['company']);
            $job['location'] = (string)($row['location'] ?? $job['location']);
            $job['salary'] = (string)($row['salary'] ?? $job['salary']);
            $job['type'] = (string)($row['job_type'] ?? $job['type']);
            $job['deadline'] = (string)($row['deadline'] ?? $job['deadline']);
        }
    } elseif (isset($conn) && $conn instanceof mysqli) {
        $stmt = @$conn->prepare("SELECT * FROM jobs WHERE id = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res ? $res->fetch_assoc() : null;
            if ($row) {
                $job['title'] = (string)($row['title'] ?? $row['job_title'] ?? $job['title']);
                $job['company'] = (string)($row['company_name'] ?? $row['company'] ?? $job['company']);
                $job['location'] = (string)($row['location'] ?? $job['location']);
                $job['salary'] = (string)($row['salary'] ?? $job['salary']);
                $job['type'] = (string)($row['job_type'] ?? $row['type']);
                $job['deadline'] = (string)($row['deadline'] ?? $row['deadline']);
            }
        }
    }
} catch (Throwable $e) {
    // Giữ thông tin tin tuyển dụng mặc định khi chưa có bảng
}

if (!isset($_SESSION['saved_jobs']) || !is_array($_SESSION['saved_jobs'])) {
    $_SESSION['saved_jobs'] = [];
}
if (!isset($_SESSION['candidate_applications']) || !is_array($_SESSION['candidate_applications'])) {
    $_SESSION['candidate_applications'] = [];
}

$statusMsg = '';
$errorMsg = '';
$showApplyForm = isset($_GET['apply']) && $_GET['apply'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'save_job') {
        if (!in_array($job['id'], $_SESSION['saved_jobs'], true)) {
            $_SESSION['saved_jobs'][] = $job['id'];
        }
        $statusMsg = 'Đã lưu tin "' . $job['title'] . '" vào danh sách việc làm đã lưu.';
    } elseif ($act === 'submit_application') {
        $fullname = trim((string)($_POST['fullname'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $note = trim((string)($_POST['note'] ?? ''));
        if ($fullname === '' || $email === '') {
            $errorMsg = 'Vui lòng nhập đầy đủ Họ và tên và Email để ứng tuyển.';
            $showApplyForm = true;
        } else {
            $_SESSION['candidate_applications'][] = [
                'job_id' => $job['id'],
                'job_title' => $job['title'],
                'company' => $job['company'],
                'fullname' => $fullname,
                'email' => $email,
                'note' => $note,
                'date' => date('d/m/Y'),
                'status' => 'Đã nộp',
            ];
            $statusMsg = 'Ứng tuyển thành công vị trí "' . $job['title'] . '" tại ' . $job['company'] . '!';
        }
    }
}

$isSaved = in_array($job['id'], $_SESSION['saved_jobs'], true);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($job['title']) ?> — VIỆC ƠI</title>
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

<main class="detail-page-bg">
    <div class="detail-page-inner">
        <h1 class="detail-main-heading">Chi tiết tin tuyển dụng</h1>

        <a href="jobs.php" class="btn-back-results">← Quay lại kết quả</a>

        <?php if ($errorMsg !== ''): ?>
            <div class="msg-err"><?= htmlspecialchars($errorMsg) ?></div>
        <?php endif; ?>
        <?php if ($statusMsg !== ''): ?>
            <div class="msg-ok">
                <?= htmlspecialchars($statusMsg) ?>
                &nbsp;<a href="candidate.php" style="font-weight:700;text-decoration:underline;">Xem danh sách hồ sơ →</a>
            </div>
        <?php endif; ?>

        <div class="detail-grid-layout">
            <div>
                <section class="detail-panel-card">
                    <div class="detail-job-hero">
                        <div class="detail-building-box">🏢</div>
                        <div>
                            <h2 class="detail-job-title"><?= htmlspecialchars($job['title']) ?></h2>
                            <a href="jobs.php?q=<?= urlencode($job['company']) ?>" class="detail-company-link">
                                <span>🏢</span>
                                <span><?= htmlspecialchars($job['company']) ?></span>
                            </a>
                            <div class="detail-meta-row">
                                <span>📍 <?= htmlspecialchars($job['location']) ?></span>
                                <span>|</span>
                                <span>💼 <?= htmlspecialchars($job['salary']) ?></span>
                                <span>|</span>
                                <span>🕒 <?= htmlspecialchars($job['type']) ?></span>
                            </div>
                            <div class="detail-deadline-line">
                                <span>📅</span>
                                <span>Hạn nộp hồ sơ: <?= htmlspecialchars($job['deadline']) ?></span>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="detail-panel-card">
                    <div class="detail-section-block">
                        <div class="detail-section-title">
                            <span class="detail-section-icon">📄</span>
                            <span>Mô tả công việc</span>
                        </div>
                        <ul class="detail-bullet-list">
                            <?php foreach ($job['desc'] as $line): ?>
                                <li><?= htmlspecialchars($line) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <div class="detail-section-block">
                        <div class="detail-section-title">
                            <span class="detail-section-icon">👥</span>
                            <span>Yêu cầu ứng viên</span>
                        </div>
                        <ul class="detail-bullet-list">
                            <?php foreach ($job['req'] as $line): ?>
                                <li><?= htmlspecialchars($line) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <div class="detail-section-block">
                        <div class="detail-section-title">
                            <span class="detail-section-icon">🎁</span>
                            <span>Quyền lợi</span>
                        </div>
                        <ul class="detail-bullet-list">
                            <?php foreach ($job['benefits'] as $line): ?>
                                <li><?= htmlspecialchars($line) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </section>
            </div>

            <aside>
                <section class="company-info-card">
                    <div class="company-card-heading">
                        <span class="detail-section-icon">📄</span>
                        <span>Thông tin doanh nghiệp</span>
                    </div>

                    <div class="company-brand-header">
                        <div class="company-swirl-badge" style="color:#0284c7;">🌀</div>
                        <div style="font-size:16.5px;font-weight:800;color:var(--navy);line-height:1.25;">
                            <?= htmlspecialchars($job['company']) ?>
                        </div>
                    </div>

                    <div class="company-info-rows">
                        <div class="company-info-row">
                            <span>💼</span>
                            <span>Quy mô: <?= htmlspecialchars($job['scale']) ?></span>
                        </div>
                        <div class="company-info-row">
                            <span>⚙️</span>
                            <span>Lĩnh vực: <?= htmlspecialchars($job['field']) ?></span>
                        </div>
                        <div class="company-info-row">
                            <span>📍</span>
                            <span>Địa chỉ: <?= htmlspecialchars($job['address']) ?></span>
                        </div>
                        <div class="company-info-row">
                            <span>🌐</span>
                            <span>Website: <?= htmlspecialchars($job['website']) ?></span>
                        </div>
                    </div>
                </section>

                <section class="apply-action-card">
                    <div class="apply-card-title">
                        <span>⚡</span>
                        <span>Sẵn sàng ứng tuyển?</span>
                    </div>
                    <p class="apply-card-sub">Ứng tuyển ngay để gia nhập đội ngũ của chúng tôi!</p>

                    <button type="button" class="btn-apply-now-solid" onclick="toggleApplyForm()">
                        <span>✈️</span>
                        <span>Ứng tuyển ngay</span>
                    </button>

                    <div class="apply-or-divider">Hoặc</div>

                    <form method="POST" style="margin:0;">
                        <input type="hidden" name="action" value="save_job">
                        <button type="submit" class="btn-save-job-outline">
                            <span>🔖</span>
                            <span><?= $isSaved ? 'Đã lưu việc làm' : 'Lưu việc làm' ?></span>
                        </button>
                    </form>

                    <?php if ($isSaved): ?>
                        <div style="text-align:center;margin-top:8px;">
                            <a href="jobs.php" style="font-size:12.5px;font-weight:700;color:var(--primary);">Xem danh sách việc làm →</a>
                        </div>
                    <?php endif; ?>

                    <div id="applyFormBox" class="apply-modal-box" style="display:<?= $showApplyForm ? 'block' : 'none' ?>;">
                        <form method="POST">
                            <input type="hidden" name="action" value="submit_application">
                            <div class="auth-group">
                                <label class="auth-label" for="app_fullname">Họ và tên</label>
                                <div class="auth-input-wrap">
                                    <input id="app_fullname" type="text" name="fullname" value="<?= htmlspecialchars($userLabel) ?>" placeholder="Nhập họ và tên" required>
                                </div>
                            </div>
                            <div class="auth-group">
                                <label class="auth-label" for="app_email">Email liên hệ</label>
                                <div class="auth-input-wrap">
                                    <input id="app_email" type="email" name="email" placeholder="email@example.com" required>
                                </div>
                            </div>
                            <div class="auth-group">
                                <label class="auth-label" for="app_note">Ghi chú / Link CV</label>
                                <div class="auth-input-wrap">
                                    <input id="app_note" type="text" name="note" placeholder="VD: Link CV hoặc vị trí mong muốn">
                                </div>
                            </div>
                            <button type="submit" class="btn-apply-now-solid">Gửi hồ sơ ứng tuyển</button>
                        </form>
                    </div>
                </section>
            </aside>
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
function toggleApplyForm() {
    const box = document.getElementById('applyFormBox');
    if (!box) return;
    box.style.display = (box.style.display === 'none' || box.style.display === '') ? 'block' : 'none';
}
</script>
</body>
</html>