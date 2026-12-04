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

$pdoObj = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;
$connObj = (isset($conn) && $conn instanceof mysqli) ? $conn : null;

function cand_table_exists($pdo, $conn, string $table): bool {
    try {
        if ($pdo instanceof PDO) {
            $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
            $stmt->execute([$table]);
            return (bool)$stmt->fetchColumn();
        }
        if ($conn instanceof mysqli) {
            $safe = $conn->real_escape_string($table);
            $res = @$conn->query("SHOW TABLES LIKE '{$safe}'");
            return (bool)($res && $res->num_rows > 0);
        }
    } catch (Throwable $e) {
        return false;
    }
    return false;
}

function cand_columns($pdo, $conn, string $table): array {
    $cols = [];
    try {
        if ($pdo instanceof PDO) {
            $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}`");
            if ($stmt) {
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    if (!empty($row['Field'])) {
                        $cols[] = (string)$row['Field'];
                    }
                }
            }
        } elseif ($conn instanceof mysqli) {
            $res = @$conn->query("SHOW COLUMNS FROM `{$table}`");
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    if (!empty($row['Field'])) {
                        $cols[] = (string)$row['Field'];
                    }
                }
            }
        }
    } catch (Throwable $e) {
        return [];
    }
    return $cols;
}

function cand_pick_col(array $cols, array $candidates): ?string {
    foreach ($candidates as $c) {
        if (in_array($c, $cols, true)) {
            return $c;
        }
    }
    return null;
}

$u = $_SESSION['user'] ?? $_SESSION['username'] ?? null;
$sessionUserId = is_array($u) ? (int)($u['id'] ?? $_SESSION['user_id'] ?? 0) : (int)($_SESSION['user_id'] ?? 0);
$sessionUsername = is_array($u)
    ? (string)($u['username'] ?? $u['email'] ?? '')
    : (is_string($u) ? $u : '');

$viewParam = (string)($_GET['view'] ?? 'applicants');
if (!in_array($viewParam, ['my_profile', 'applicants', 'my_applications'], true)) {
    $viewParam = 'applicants';
}
$viewMode = $viewParam;

$statusMsg = '';
$errorMsg = '';
$showProfilePreview = false;

/* --- 1. Hồ sơ cá nhân (đọc từ CSDL, để trống khi chưa có dữ liệu) --- */
$profileTable = null;
foreach (['profiles', 'candidate_profiles', 'candidates', 'users', 'nguoi_tim_viec'] as $t) {
    if (cand_table_exists($pdoObj, $connObj, $t)) {
        $profileTable = $t;
        break;
    }
}
$profileCols = $profileTable ? cand_columns($pdoObj, $connObj, $profileTable) : [];

$pColName = cand_pick_col($profileCols, ['full_name', 'name', 'ho_ten', 'username']);
$pColEmail = cand_pick_col($profileCols, ['email']);
$pColPhone = cand_pick_col($profileCols, ['phone', 'sdt', 'phone_number']);
$pColDob = cand_pick_col($profileCols, ['dob', 'birthday', 'ngay_sinh']);
$pColAddress = cand_pick_col($profileCols, ['address', 'dia_chi']);
$pColEdu = cand_pick_col($profileCols, ['education', 'hoc_van']);
$pColExp = cand_pick_col($profileCols, ['experience', 'kinh_nghiem']);
$pColSkills = cand_pick_col($profileCols, ['skills', 'ky_nang']);
$pColCv = cand_pick_col($profileCols, ['cv_file', 'cv']);
$pColAvatar = cand_pick_col($profileCols, ['avatar', 'avatar_url']);

$myProfile = [
    'full_name' => '',
    'email' => '',
    'phone' => '',
    'dob' => '',
    'address' => '',
    'education' => '',
    'experience' => '',
    'skills' => '',
    'cv_file' => '',
    'avatar_url' => '',
];

$profileRow = null;
if ($profileTable !== null) {
    try {
        if ($sessionUserId > 0 && in_array('id', $profileCols, true)) {
            if ($pdoObj) {
                $stmt = $pdoObj->prepare("SELECT * FROM `{$profileTable}` WHERE `id` = ? LIMIT 1");
                $stmt->execute([$sessionUserId]);
                $profileRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            } elseif ($connObj) {
                $stmt = @$connObj->prepare("SELECT * FROM `{$profileTable}` WHERE `id` = ? LIMIT 1");
                if ($stmt) {
                    $stmt->bind_param('i', $sessionUserId);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    $profileRow = $res ? ($res->fetch_assoc() ?: null) : null;
                }
            }
        } elseif ($sessionUsername !== '' && ($pColEmail || in_array('username', $profileCols, true))) {
            $lookupCol = in_array('username', $profileCols, true) ? 'username' : $pColEmail;
            if ($pdoObj) {
                $stmt = $pdoObj->prepare("SELECT * FROM `{$profileTable}` WHERE `{$lookupCol}` = ? LIMIT 1");
                $stmt->execute([$sessionUsername]);
                $profileRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            } elseif ($connObj) {
                $stmt = @$connObj->prepare("SELECT * FROM `{$profileTable}` WHERE `{$lookupCol}` = ? LIMIT 1");
                if ($stmt) {
                    $stmt->bind_param('s', $sessionUsername);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    $profileRow = $res ? ($res->fetch_assoc() ?: null) : null;
                }
            }
        }
    } catch (Throwable $e) {
        $profileRow = null;
    }
}

if (is_array($profileRow)) {
    $myProfile['full_name'] = $pColName ? (string)($profileRow[$pColName] ?? '') : '';
    $myProfile['email'] = $pColEmail ? (string)($profileRow[$pColEmail] ?? '') : '';
    $myProfile['phone'] = $pColPhone ? (string)($profileRow[$pColPhone] ?? '') : '';
    $myProfile['dob'] = $pColDob ? (string)($profileRow[$pColDob] ?? '') : '';
    $myProfile['address'] = $pColAddress ? (string)($profileRow[$pColAddress] ?? '') : '';
    $myProfile['education'] = $pColEdu ? (string)($profileRow[$pColEdu] ?? '') : '';
    $myProfile['experience'] = $pColExp ? (string)($profileRow[$pColExp] ?? '') : '';
    $myProfile['skills'] = $pColSkills ? (string)($profileRow[$pColSkills] ?? '') : '';
    $myProfile['cv_file'] = $pColCv ? (string)($profileRow[$pColCv] ?? '') : '';
    $myProfile['avatar_url'] = $pColAvatar ? (string)($profileRow[$pColAvatar] ?? '') : '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = (string)($_POST['action'] ?? '');

    if ($act === 'save_my_profile' || $act === 'preview_my_profile') {
        $viewMode = 'my_profile';
        $myProfile['full_name'] = trim((string)($_POST['full_name'] ?? ''));
        $myProfile['email'] = trim((string)($_POST['email'] ?? ''));
        $myProfile['phone'] = trim((string)($_POST['phone'] ?? ''));
        $myProfile['dob'] = trim((string)($_POST['dob'] ?? ''));
        $myProfile['address'] = trim((string)($_POST['address'] ?? ''));
        $myProfile['education'] = trim((string)($_POST['education'] ?? ''));
        $myProfile['experience'] = trim((string)($_POST['experience'] ?? ''));
        $myProfile['skills'] = trim((string)($_POST['skills'] ?? ''));

        if (!empty($_FILES['avatar_file']['name']) && (int)($_FILES['avatar_file']['error'] ?? 4) === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo((string)$_FILES['avatar_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
                $upDir = __DIR__ . '/uploads';
                if (!is_dir($upDir)) {
                    @mkdir($upDir, 0777, true);
                }
                $saveImg = 'avatar_' . time() . '.' . $ext;
                if (@move_uploaded_file((string)$_FILES['avatar_file']['tmp_name'], $upDir . '/' . $saveImg)) {
                    $myProfile['avatar_url'] = 'uploads/' . $saveImg;
                }
            } else {
                $errorMsg = 'Ảnh đại diện chỉ hỗ trợ JPG hoặc PNG.';
            }
        }

        if (!empty($_FILES['cv_upload']['name']) && (int)($_FILES['cv_upload']['error'] ?? 4) === UPLOAD_ERR_OK) {
            $cvExt = strtolower(pathinfo((string)$_FILES['cv_upload']['name'], PATHINFO_EXTENSION));
            if (in_array($cvExt, ['pdf', 'doc', 'docx'], true)) {
                $cvDir = __DIR__ . '/uploads/cv';
                if (!is_dir($cvDir)) {
                    @mkdir($cvDir, 0777, true);
                }
                $safeCv = preg_replace('/[^A-Za-z0-9._-]/', '_', basename((string)$_FILES['cv_upload']['name']));
                $saveCv = 'cv_' . time() . '_' . $safeCv;
                if (@move_uploaded_file((string)$_FILES['cv_upload']['tmp_name'], $cvDir . '/' . $saveCv)) {
                    $myProfile['cv_file'] = 'uploads/cv/' . $saveCv;
                }
            } else {
                $errorMsg = 'Tệp CV chỉ hỗ trợ định dạng PDF hoặc Word (.doc, .docx).';
            }
        }

        if ($act === 'preview_my_profile') {
            $showProfilePreview = true;
        } elseif ($errorMsg === '' && $profileTable !== null && is_array($profileRow) && in_array('id', $profileCols, true) && !empty($profileRow['id'])) {
            $setPairs = [];
            $params = [];
            if ($pColName) { $setPairs[] = "`{$pColName}` = ?"; $params[] = $myProfile['full_name']; }
            if ($pColEmail) { $setPairs[] = "`{$pColEmail}` = ?"; $params[] = $myProfile['email']; }
            if ($pColPhone) { $setPairs[] = "`{$pColPhone}` = ?"; $params[] = $myProfile['phone']; }
            if ($pColDob) { $setPairs[] = "`{$pColDob}` = ?"; $params[] = $myProfile['dob']; }
            if ($pColAddress) { $setPairs[] = "`{$pColAddress}` = ?"; $params[] = $myProfile['address']; }
            if ($pColEdu) { $setPairs[] = "`{$pColEdu}` = ?"; $params[] = $myProfile['education']; }
            if ($pColExp) { $setPairs[] = "`{$pColExp}` = ?"; $params[] = $myProfile['experience']; }
            if ($pColSkills) { $setPairs[] = "`{$pColSkills}` = ?"; $params[] = $myProfile['skills']; }
            if ($pColCv && $myProfile['cv_file'] !== '') { $setPairs[] = "`{$pColCv}` = ?"; $params[] = $myProfile['cv_file']; }
            if ($pColAvatar && $myProfile['avatar_url'] !== '') { $setPairs[] = "`{$pColAvatar}` = ?"; $params[] = $myProfile['avatar_url']; }

            if (!empty($setPairs)) {
                try {
                    $recId = (int)$profileRow['id'];
                    if ($pdoObj) {
                        $params[] = $recId;
                        $stmt = $pdoObj->prepare("UPDATE `{$profileTable}` SET " . implode(', ', $setPairs) . " WHERE `id` = ?");
                        $stmt->execute($params);
                        $statusMsg = 'Đã lưu hồ sơ cá nhân vào cơ sở dữ liệu.';
                    } elseif ($connObj) {
                        $types = str_repeat('s', count($params)) . 'i';
                        $params[] = $recId;
                        $stmt = @$connObj->prepare("UPDATE `{$profileTable}` SET " . implode(', ', $setPairs) . " WHERE `id` = ?");
                        if ($stmt) {
                            $stmt->bind_param($types, ...$params);
                            $stmt->execute();
                            $statusMsg = 'Đã lưu hồ sơ cá nhân vào cơ sở dữ liệu.';
                        }
                    }
                } catch (Throwable $e) {
                    $errorMsg = 'Lỗi lưu hồ sơ cá nhân vào CSDL: ' . $e->getMessage();
                }
            }
        } elseif ($errorMsg === '') {
            $statusMsg = 'Đã cập nhật thông tin hồ sơ cá nhân trên biểu mẫu.';
        }
    }
}

/* --- 2. Dữ liệu đơn ứng tuyển / hồ sơ ứng viên từ CSDL --- */
$appTable = null;
foreach (['applications', 'job_applications', 'ung_tuyen', 'ho_so_ung_tuyen'] as $t) {
    if (cand_table_exists($pdoObj, $connObj, $t)) {
        $appTable = $t;
        break;
    }
}
$appCols = $appTable ? cand_columns($pdoObj, $connObj, $appTable) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_candidate_status') {
    $viewMode = 'applicants';
    $targetId = (int)($_POST['candidate_id'] ?? 0);
    $newStatus = trim((string)($_POST['status'] ?? ''));
    if ($targetId > 0 && $newStatus !== '' && $appTable !== null) {
        $statusCol = cand_pick_col($appCols, ['status', 'trang_thai', 'state']);
        $idCol = in_array('id', $appCols, true) ? 'id' : ($appCols[0] ?? null);
        if ($statusCol && $idCol) {
            try {
                if ($pdoObj) {
                    $stmt = $pdoObj->prepare("UPDATE `{$appTable}` SET `{$statusCol}` = ? WHERE `{$idCol}` = ?");
                    $stmt->execute([$newStatus, $targetId]);
                    $statusMsg = 'Đã cập nhật trạng thái hồ sơ ứng viên.';
                } elseif ($connObj) {
                    $stmt = @$connObj->prepare("UPDATE `{$appTable}` SET `{$statusCol}` = ? WHERE `{$idCol}` = ?");
                    if ($stmt) {
                        $stmt->bind_param('si', $newStatus, $targetId);
                        $stmt->execute();
                        $statusMsg = 'Đã cập nhật trạng thái hồ sơ ứng viên.';
                    }
                }
            } catch (Throwable $e) {
                $errorMsg = 'Lỗi cập nhật trạng thái: ' . $e->getMessage();
            }
        }
    }
}

$jobOptions = [];
$records = [];
if ($appTable !== null) {
    try {
        $rows = [];
        if ($pdoObj) {
            $orderBy = in_array('id', $appCols, true) ? ' ORDER BY `id` DESC' : '';
            $stmt = $pdoObj->query("SELECT * FROM `{$appTable}`{$orderBy}");
            $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } elseif ($connObj) {
            $orderBy = in_array('id', $appCols, true) ? ' ORDER BY `id` DESC' : '';
            $res = @$connObj->query("SELECT * FROM `{$appTable}`{$orderBy}");
            if ($res) {
                while ($r = $res->fetch_assoc()) {
                    $rows[] = $r;
                }
            }
        }

        foreach ($rows as $idx => $r) {
            $name = (string)($r['full_name'] ?? $r['candidate_name'] ?? $r['name'] ?? $r['ho_ten'] ?? $r['username'] ?? '');
            $jobTitle = (string)($r['job_title'] ?? $r['position'] ?? $r['vi_tri'] ?? '');
            $companyName = (string)($r['company_name'] ?? $r['company'] ?? $r['cong_ty'] ?? '');
            $records[] = [
                'id' => (int)($r['id'] ?? ($idx + 1)),
                'job_id' => (int)($r['job_id'] ?? 1),
                'name' => $name !== '' ? $name : ('Ứng viên #' . ($idx + 1)),
                'job_filter' => $jobTitle,
                'applied_role' => $jobTitle,
                'company' => $companyName,
                'email' => (string)($r['email'] ?? ''),
                'phone' => (string)($r['phone'] ?? $r['sdt'] ?? ''),
                'applied_date' => (string)($r['applied_date'] ?? $r['created_at'] ?? ''),
                'submitted_at' => (string)($r['created_at'] ?? $r['applied_date'] ?? ''),
                'status' => (string)($r['status'] ?? $r['trang_thai'] ?? ''),
            ];
            if ($jobTitle !== '' && !in_array($jobTitle, $jobOptions, true)) {
                $jobOptions[] = $jobTitle;
            }
        }
    } catch (Throwable $e) {
        $errorMsg = 'Lỗi đọc dữ liệu từ CSDL: ' . $e->getMessage();
    }
}

$selectedJob = trim((string)($_GET['job'] ?? ''));
$selectedStatus = trim((string)($_GET['status'] ?? ''));
$selectedCandId = (int)($_GET['cand_id'] ?? 0);

$filteredCandidates = array_values(array_filter($records, function ($c) use ($selectedJob, $selectedStatus) {
    if ($selectedJob !== '' && ($c['job_filter'] ?? '') !== $selectedJob) {
        return false;
    }
    if ($selectedStatus !== '' && ($c['status'] ?? '') !== $selectedStatus) {
        return false;
    }
    return true;
}));

$activeCandidate = null;
if (!empty($filteredCandidates)) {
    $activeCandidate = $filteredCandidates[0];
    foreach ($filteredCandidates as $c) {
        if ((int)$c['id'] === $selectedCandId) {
            $activeCandidate = $c;
            break;
        }
    }
}

/* Đơn ứng tuyển của người tìm việc (lấy từ CSDL hoặc đơn vừa nộp trong session) */
$myApplications = [];
if (!empty($_SESSION['candidate_applications']) && is_array($_SESSION['candidate_applications'])) {
    foreach ($_SESSION['candidate_applications'] as $idx => $sa) {
        $myApplications[] = [
            'id' => 9000 + $idx,
            'job_id' => (int)($sa['job_id'] ?? 1),
            'title' => (string)($sa['job_title'] ?? ''),
            'company' => (string)($sa['company'] ?? ''),
            'date' => (string)($sa['date'] ?? ''),
            'status' => (string)($sa['status'] ?? ''),
        ];
    }
}
foreach ($records as $rec) {
    $matchesUser = false;
    if ($myProfile['email'] !== '' && strcasecmp($rec['email'], $myProfile['email']) === 0) {
        $matchesUser = true;
    } elseif ($sessionUsername !== '' && strcasecmp($rec['email'], $sessionUsername) === 0) {
        $matchesUser = true;
    } elseif ($myProfile['full_name'] !== '' && mb_strtolower($rec['name'], 'UTF-8') === mb_strtolower($myProfile['full_name'], 'UTF-8')) {
        $matchesUser = true;
    }
    if ($matchesUser) {
        $myApplications[] = [
            'id' => $rec['id'],
            'job_id' => $rec['job_id'],
            'title' => $rec['applied_role'],
            'company' => $rec['company'],
            'date' => $rec['applied_date'],
            'status' => $rec['status'],
        ];
    }
}

$appStatusFilter = trim((string)($_GET['app_status'] ?? ''));
$filteredMyApps = array_values(array_filter($myApplications, function ($item) use ($appStatusFilter) {
    if ($appStatusFilter !== '' && ($item['status'] ?? '') !== $appStatusFilter) {
        return false;
    }
    return true;
}));

$headerLabel = $myProfile['full_name'] !== '' ? $myProfile['full_name'] : $sessionUsername;
$displayCvFile = $myProfile['cv_file'] !== '' ? basename((string)$myProfile['cv_file']) : '';

function cand_badge_class(string $st): string {
    return match ($st) {
        'Đã nhận' => 'cand-badge-accepted',
        'Mời phỏng vấn' => 'cand-badge-interview',
        default => 'cand-badge-review',
    };
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?= $viewMode === 'my_profile'
            ? 'Hồ sơ cá nhân'
            : ($viewMode === 'my_applications' ? 'Quản lý đơn ứng tuyển' : 'Hồ sơ ứng viên') ?> — VIỆC ƠI
    </title>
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
            <a href="candidate.php" class="active">Giới thiệu</a>
        </nav>

        <div class="auth-actions">
            <?php if ($headerLabel !== ''): ?>
                <a href="candidate.php?view=my_profile" class="user-pill"><?= htmlspecialchars($headerLabel) ?></a>
                <a href="logout.php" class="btn-login-outline">Đăng xuất</a>
            <?php else: ?>
                <a href="auth.php?tab=login" style="color:var(--primary);font-weight:700;font-size:13.5px;">Đăng nhập</a>
                <span style="color:var(--muted);">/</span>
                <a href="auth.php?tab=register" style="color:var(--primary);font-weight:700;font-size:13.5px;">Đăng ký</a>
            <?php endif; ?>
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
                <span class="emp-avatar-circle" style="border-radius:9px;">🏢</span>
                <span>Kênh tuyển dụng</span>
            </div>

            <nav class="emp-nav-list">
                <a href="employer.php" class="emp-nav-link">
                    <span>🏠</span>
                    <span>Tổng quan</span>
                </a>
                <a href="employer.php?tab=all" class="emp-nav-link">
                    <span>💼</span>
                    <span>Tin tuyển dụng</span>
                </a>
                <a href="candidate.php?view=my_profile" class="emp-nav-link <?= $viewMode === 'my_profile' ? 'active' : '' ?>">
                    <span>📄</span>
                    <span>Hồ sơ cá nhân</span>
                </a>
                <a href="candidate.php?view=my_applications" class="emp-nav-link <?= $viewMode === 'my_applications' ? 'active' : '' ?>">
                    <span>📋</span>
                    <span>Đơn ứng tuyển</span>
                </a>
                <a href="candidate.php?view=applicants" class="emp-nav-link <?= $viewMode === 'applicants' ? 'active' : '' ?>">
                    <span>👥</span>
                    <span>Hồ sơ ứng viên</span>
                </a>
                <a href="jobs.php" class="emp-nav-link">
                    <span>ℹ️</span>
                    <span>Thông tin công ty</span>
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
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                <div class="emp-heading-row">
                    <span class="emp-heading-icon">
                        <?= $viewMode === 'my_profile' ? '📄' : ($viewMode === 'my_applications' ? '📋' : '👥') ?>
                    </span>
                    <h1 class="emp-main-title">
                        <?= $viewMode === 'my_profile'
                            ? 'Hồ sơ cá nhân'
                            : ($viewMode === 'my_applications' ? 'Quản lý đơn ứng tuyển' : 'Hồ sơ ứng viên') ?>
                    </h1>
                </div>

                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <a href="candidate.php?view=my_profile" class="<?= $viewMode === 'my_profile' ? 'btn-primary-ui' : 'btn-outline-ui' ?>">Hồ sơ cá nhân</a>
                    <a href="candidate.php?view=my_applications" class="<?= $viewMode === 'my_applications' ? 'btn-primary-ui' : 'btn-outline-ui' ?>">Đơn ứng tuyển</a>
                    <a href="candidate.php?view=applicants" class="<?= $viewMode === 'applicants' ? 'btn-primary-ui' : 'btn-outline-ui' ?>">Hồ sơ ứng viên</a>
                </div>
            </div>

            <?php if ($errorMsg !== ''): ?>
                <div class="msg-err" style="margin-top:12px;"><?= htmlspecialchars($errorMsg) ?></div>
            <?php endif; ?>
            <?php if ($statusMsg !== ''): ?>
                <div class="msg-ok" style="margin-top:12px;"><?= htmlspecialchars($statusMsg) ?></div>
            <?php endif; ?>

            <?php if ($viewMode === 'my_profile'): ?>
                <?php if ($showProfilePreview): ?>
                    <div class="seeker-box" style="margin-top:14px;background:#f8fbff;border-color:#93c5fd;">
                        <div class="seeker-section-heading">Xem nhanh hồ sơ cá nhân</div>
                        <div style="font-size:13.5px;line-height:1.7;color:var(--text);">
                            <div><strong>Họ và tên:</strong> <?= htmlspecialchars($myProfile['full_name']) ?></div>
                            <div><strong>Email:</strong> <?= htmlspecialchars($myProfile['email']) ?> • <strong>SĐT:</strong> <?= htmlspecialchars($myProfile['phone']) ?></div>
                            <div><strong>Ngày sinh:</strong> <?= htmlspecialchars($myProfile['dob']) ?> • <strong>Địa chỉ:</strong> <?= htmlspecialchars($myProfile['address']) ?></div>
                            <div><strong>Học vấn:</strong> <?= nl2br(htmlspecialchars($myProfile['education'])) ?></div>
                            <div><strong>Kinh nghiệm làm việc:</strong> <?= nl2br(htmlspecialchars($myProfile['experience'])) ?></div>
                            <div><strong>Kỹ năng chuyên môn:</strong> <?= htmlspecialchars($myProfile['skills']) ?></div>
                            <div><strong>Tệp CV:</strong> <?= htmlspecialchars($displayCvFile) ?></div>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" style="margin-top:14px;">
                    <div class="seeker-box">
                        <div class="seeker-avatar-row">
                            <div class="seeker-avatar-wireframe">
                                <?php if ($myProfile['avatar_url'] !== ''): ?>
                                    <img src="<?= htmlspecialchars($myProfile['avatar_url']) ?>" alt="Ảnh đại diện">
                                <?php endif; ?>
                            </div>
                            <div>
                                <div class="seeker-name-display"><?= htmlspecialchars($myProfile['full_name']) ?></div>
                                <div class="seeker-avatar-actions">
                                    <label class="btn-wire-outline">
                                        <span>Thay ảnh đại diện</span>
                                        <input type="file" name="avatar_file" accept=".jpg,.jpeg,.png" style="display:none;" onchange="this.form.submit()">
                                    </label>
                                    <span style="font-size:12px;color:var(--text-sub);">JPG, PNG</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="seeker-box">
                        <h2 class="seeker-section-heading">Thông tin cá nhân</h2>
                        <div class="seeker-grid-2">
                            <div>
                                <label class="seeker-label" for="cp_name">Họ và tên</label>
                                <input id="cp_name" type="text" name="full_name" class="seeker-input" value="<?= htmlspecialchars($myProfile['full_name']) ?>">
                            </div>
                            <div>
                                <label class="seeker-label" for="cp_email">Email</label>
                                <input id="cp_email" type="email" name="email" class="seeker-input" value="<?= htmlspecialchars($myProfile['email']) ?>">
                            </div>
                        </div>
                        <div class="seeker-grid-2">
                            <div>
                                <label class="seeker-label" for="cp_phone">Số điện thoại</label>
                                <input id="cp_phone" type="text" name="phone" class="seeker-input" value="<?= htmlspecialchars($myProfile['phone']) ?>">
                            </div>
                            <div>
                                <label class="seeker-label" for="cp_dob">Ngày sinh</label>
                                <input id="cp_dob" type="text" name="dob" class="seeker-input" value="<?= htmlspecialchars($myProfile['dob']) ?>">
                            </div>
                        </div>
                        <div class="seeker-field">
                            <label class="seeker-label" for="cp_address">Địa chỉ</label>
                            <input id="cp_address" type="text" name="address" class="seeker-input" value="<?= htmlspecialchars($myProfile['address']) ?>">
                        </div>
                        <div class="seeker-field">
                            <label class="seeker-label" for="cp_edu">Học vấn</label>
                            <textarea id="cp_edu" name="education" class="seeker-textarea"><?= htmlspecialchars($myProfile['education']) ?></textarea>
                        </div>
                        <div class="seeker-field">
                            <label class="seeker-label" for="cp_exp">Kinh nghiệm làm việc</label>
                            <textarea id="cp_exp" name="experience" class="seeker-textarea"><?= htmlspecialchars($myProfile['experience']) ?></textarea>
                        </div>
                        <div class="seeker-field">
                            <label class="seeker-label" for="cp_skills">Kỹ năng chuyên môn</label>
                            <textarea id="cp_skills" name="skills" class="seeker-textarea" style="min-height:62px;"><?= htmlspecialchars($myProfile['skills']) ?></textarea>
                        </div>
                    </div>

                    <div class="seeker-cv-bar">
                        <div class="seeker-cv-box">
                            <div class="seeker-cv-name"><?= htmlspecialchars($displayCvFile) ?></div>
                            <div class="seeker-cv-sub">Định dạng PDF / Word</div>
                        </div>
                        <label class="btn-wire-outline" style="height:36px;padding:0 22px;">
                            <span>Tải lên CV</span>
                            <input type="file" name="cv_upload" accept=".pdf,.doc,.docx" style="display:none;" onchange="this.form.submit()">
                        </label>
                    </div>

                    <div class="seeker-bottom-actions">
                        <button type="submit" name="action" value="preview_my_profile" class="btn-wire-preview">Xem hồ sơ</button>
                        <button type="submit" name="action" value="save_my_profile" class="btn-wire-save">Lưu thông tin</button>
                    </div>
                </form>

            <?php elseif ($viewMode === 'my_applications'): ?>
                <form action="candidate.php" method="GET" class="app-filter-bar" style="margin-top:14px;">
                    <input type="hidden" name="view" value="my_applications">
                    <select name="app_status" class="cand-filter-select" onchange="this.form.submit()">
                        <option value="" <?= $appStatusFilter === '' ? 'selected' : '' ?>>Tất cả trạng thái</option>
                        <option value="Đang xem xét" <?= $appStatusFilter === 'Đang xem xét' ? 'selected' : '' ?>>Đang xem xét</option>
                        <option value="Mời phỏng vấn" <?= $appStatusFilter === 'Mời phỏng vấn' ? 'selected' : '' ?>>Mời phỏng vấn</option>
                        <option value="Đã nhận" <?= $appStatusFilter === 'Đã nhận' ? 'selected' : '' ?>>Đã nhận</option>
                    </select>
                    <div class="app-count-box"><?= count($filteredMyApps) ?> đơn ứng tuyển</div>
                </form>

                <?php if (empty($filteredMyApps)): ?>
                    <div class="cand-detail-panel" style="text-align:center;color:var(--muted);">
                        Chưa có đơn ứng tuyển nào trong dữ liệu.
                        <div style="margin-top:10px;"><a href="jobs.php">Tìm việc làm ngay →</a></div>
                    </div>
                <?php else: ?>
                    <div class="app-card-list">
                        <?php foreach ($filteredMyApps as $idx => $app): ?>
                            <article class="app-item-card">
                                <div class="app-item-head">
                                    <div class="app-item-left">
                                        <span class="app-num-circle"><?= $idx + 1 ?></span>
                                        <div>
                                            <?php if ($app['title'] !== ''): ?>
                                                <a href="job_detail.php?id=<?= (int)$app['job_id'] ?>" class="app-job-link">
                                                    <?= htmlspecialchars((string)$app['title']) ?>
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($app['company'] !== ''): ?>
                                                <div class="app-company-sub"><?= htmlspecialchars((string)$app['company']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="app-item-right">
                                        <?php if ($app['date'] !== ''): ?>
                                            <span class="app-date-text">📅 <?= htmlspecialchars((string)$app['date']) ?></span>
                                        <?php endif; ?>
                                        <?php if ($app['status'] !== ''): ?>
                                            <span class="app-pill-review"><?= htmlspecialchars((string)$app['status']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <form action="candidate.php" method="GET" class="cand-filter-bar" style="margin-top:14px;">
                    <input type="hidden" name="view" value="applicants">
                    <?php if ($activeCandidate): ?>
                        <input type="hidden" name="cand_id" value="<?= (int)$activeCandidate['id'] ?>">
                    <?php endif; ?>
                    <select name="job" class="cand-filter-select" onchange="this.form.submit()">
                        <option value="">Tất cả vị trí</option>
                        <?php foreach ($jobOptions as $optJob): ?>
                            <option value="<?= htmlspecialchars($optJob) ?>" <?= $selectedJob === $optJob ? 'selected' : '' ?>>
                                <?= htmlspecialchars($optJob) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="status" class="cand-filter-select" onchange="this.form.submit()">
                        <option value="" <?= $selectedStatus === '' ? 'selected' : '' ?>>Tất cả trạng thái</option>
                        <option value="Đang xem xét" <?= $selectedStatus === 'Đang xem xét' ? 'selected' : '' ?>>Đang xem xét</option>
                        <option value="Đã nhận" <?= $selectedStatus === 'Đã nhận' ? 'selected' : '' ?>>Đã nhận</option>
                        <option value="Mời phỏng vấn" <?= $selectedStatus === 'Mời phỏng vấn' ? 'selected' : '' ?>>Mời phỏng vấn</option>
                    </select>
                </form>

                <?php if (empty($filteredCandidates) || !$activeCandidate): ?>
                    <div class="cand-detail-panel" style="text-align:center;color:var(--muted);">
                        <?= $appTable === null
                            ? 'Chưa tìm thấy bảng hồ sơ ứng tuyển trong cơ sở dữ liệu hiện tại.'
                            : 'Chưa có hồ sơ ứng tuyển nào phù hợp trong cơ sở dữ liệu.' ?>
                    </div>
                <?php else: ?>
                    <div class="cand-split-grid">
                        <div class="cand-list-col">
                            <?php foreach ($filteredCandidates as $c): ?>
                                <?php
                                $isSel = ((int)$c['id'] === (int)$activeCandidate['id']);
                                $st = (string)$c['status'];
                                $detailUrl = 'candidate.php?view=applicants&job=' . urlencode($selectedJob) . '&status=' . urlencode($selectedStatus) . '&cand_id=' . (int)$c['id'];
                                ?>
                                <a href="<?= htmlspecialchars($detailUrl) ?>" class="cand-mini-card <?= $isSel ? 'is-selected' : '' ?>">
                                    <div class="cand-mini-top">
                                        <span class="cand-avatar-sm">👤</span>
                                        <div>
                                            <div class="cand-mini-name"><?= htmlspecialchars((string)$c['name']) ?></div>
                                            <?php if ($st !== ''): ?>
                                                <span class="<?= cand_badge_class($st) ?>">● <?= htmlspecialchars($st) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="cand-mini-meta">
                                        <?php if ($c['applied_date'] !== ''): ?>
                                            <div>Ứng tuyển: <?= htmlspecialchars((string)$c['applied_date']) ?></div>
                                        <?php endif; ?>
                                        <span class="cand-mini-link">Xem chi tiết →</span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>

                        <div class="cand-detail-panel">
                            <div class="cand-detail-header">
                                <span class="cand-avatar-lg">👤</span>
                                <div>
                                    <h2 class="cand-detail-name"><?= htmlspecialchars((string)$activeCandidate['name']) ?></h2>
                                    <div class="cand-contact-line">
                                        <?php if ($activeCandidate['email'] !== ''): ?>
                                            <span>✉️ <?= htmlspecialchars((string)$activeCandidate['email']) ?></span>
                                        <?php endif; ?>
                                        <?php if ($activeCandidate['phone'] !== ''): ?>
                                            <span>📞 <?= htmlspecialchars((string)$activeCandidate['phone']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="cand-apply-info">
                                        <?php if ($activeCandidate['applied_role'] !== ''): ?>
                                            <div>Ứng tuyển vào: <?= htmlspecialchars((string)$activeCandidate['applied_role']) ?></div>
                                        <?php endif; ?>
                                        <?php if ($activeCandidate['submitted_at'] !== ''): ?>
                                            <div>Thời gian nộp hồ sơ: <?= htmlspecialchars((string)$activeCandidate['submitted_at']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <form method="POST" class="cand-process-footer">
                                <input type="hidden" name="action" value="update_candidate_status">
                                <input type="hidden" name="candidate_id" value="<?= (int)$activeCandidate['id'] ?>">
                                <div>
                                    <label class="emp-filter-label" for="cand_status_select">Trạng thái xử lý</label>
                                    <select id="cand_status_select" name="status" class="cand-status-select-box">
                                        <option value="Đang xem xét" <?= $activeCandidate['status'] === 'Đang xem xét' ? 'selected' : '' ?>>🕒 Đang xem xét</option>
                                        <option value="Mời phỏng vấn" <?= $activeCandidate['status'] === 'Mời phỏng vấn' ? 'selected' : '' ?>>📅 Mời phỏng vấn</option>
                                        <option value="Đã nhận" <?= $activeCandidate['status'] === 'Đã nhận' ? 'selected' : '' ?>>✅ Đã nhận</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn-cand-update">↻ Cập nhật kết quả</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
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
</body>
</html>