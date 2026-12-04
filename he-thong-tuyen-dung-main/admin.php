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

function pf_table_exists($pdo, $conn, string $table): bool {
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

function pf_columns($pdo, $conn, string $table): array {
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

function pf_pick_col(array $cols, array $candidates): ?string {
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

$targetTable = null;
foreach (['profiles', 'candidate_profiles', 'candidates', 'users', 'nguoi_tim_viec'] as $t) {
    if (pf_table_exists($pdoObj, $connObj, $t)) {
        $targetTable = $t;
        break;
    }
}
$cols = $targetTable ? pf_columns($pdoObj, $connObj, $targetTable) : [];

$colId = pf_pick_col($cols, ['id', 'user_id', 'candidate_id']);
$colName = pf_pick_col($cols, ['full_name', 'name', 'ho_ten', 'username']);
$colEmail = pf_pick_col($cols, ['email']);
$colPhone = pf_pick_col($cols, ['phone', 'sdt', 'phone_number']);
$colDob = pf_pick_col($cols, ['dob', 'birthday', 'ngay_sinh']);
$colAddress = pf_pick_col($cols, ['address', 'dia_chi']);
$colEdu = pf_pick_col($cols, ['education', 'hoc_van']);
$colExp = pf_pick_col($cols, ['experience', 'kinh_nghiem']);
$colSkills = pf_pick_col($cols, ['skills', 'ky_nang']);
$colCv = pf_pick_col($cols, ['cv_file', 'cv']);
$colAvatar = pf_pick_col($cols, ['avatar', 'avatar_url']);

$profile = [
    'id' => 0,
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

$rowFound = null;
if ($targetTable !== null) {
    try {
        if ($sessionUserId > 0 && $colId) {
            if ($pdoObj) {
                $stmt = $pdoObj->prepare("SELECT * FROM `{$targetTable}` WHERE `{$colId}` = ? LIMIT 1");
                $stmt->execute([$sessionUserId]);
                $rowFound = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            } elseif ($connObj) {
                $stmt = @$connObj->prepare("SELECT * FROM `{$targetTable}` WHERE `{$colId}` = ? LIMIT 1");
                if ($stmt) {
                    $stmt->bind_param('i', $sessionUserId);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    $rowFound = $res ? ($res->fetch_assoc() ?: null) : null;
                }
            }
        } elseif ($sessionUsername !== '' && ($colEmail || in_array('username', $cols, true))) {
            $lookupCol = in_array('username', $cols, true) ? 'username' : $colEmail;
            if ($pdoObj) {
                $stmt = $pdoObj->prepare("SELECT * FROM `{$targetTable}` WHERE `{$lookupCol}` = ? LIMIT 1");
                $stmt->execute([$sessionUsername]);
                $rowFound = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            } elseif ($connObj) {
                $stmt = @$connObj->prepare("SELECT * FROM `{$targetTable}` WHERE `{$lookupCol}` = ? LIMIT 1");
                if ($stmt) {
                    $stmt->bind_param('s', $sessionUsername);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    $rowFound = $res ? ($res->fetch_assoc() ?: null) : null;
                }
            }
        }
    } catch (Throwable $e) {
        $rowFound = null;
    }
}

if (is_array($rowFound)) {
    $profile['id'] = (int)($rowFound['id'] ?? 0);
    $profile['full_name'] = $colName ? (string)($rowFound[$colName] ?? '') : '';
    $profile['email'] = $colEmail ? (string)($rowFound[$colEmail] ?? '') : '';
    $profile['phone'] = $colPhone ? (string)($rowFound[$colPhone] ?? '') : '';
    $profile['dob'] = $colDob ? (string)($rowFound[$colDob] ?? '') : '';
    $profile['address'] = $colAddress ? (string)($rowFound[$colAddress] ?? '') : '';
    $profile['education'] = $colEdu ? (string)($rowFound[$colEdu] ?? '') : '';
    $profile['experience'] = $colExp ? (string)($rowFound[$colExp] ?? '') : '';
    $profile['skills'] = $colSkills ? (string)($rowFound[$colSkills] ?? '') : '';
    $profile['cv_file'] = $colCv ? (string)($rowFound[$colCv] ?? '') : '';
    $profile['avatar_url'] = $colAvatar ? (string)($rowFound[$colAvatar] ?? '') : '';
}

$statusMsg = '';
$errorMsg = '';
$showPreview = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? 'save_profile';

    $profile['full_name'] = trim((string)($_POST['full_name'] ?? ''));
    $profile['email'] = trim((string)($_POST['email'] ?? ''));
    $profile['phone'] = trim((string)($_POST['phone'] ?? ''));
    $profile['dob'] = trim((string)($_POST['dob'] ?? ''));
    $profile['address'] = trim((string)($_POST['address'] ?? ''));
    $profile['education'] = trim((string)($_POST['education'] ?? ''));
    $profile['experience'] = trim((string)($_POST['experience'] ?? ''));
    $profile['skills'] = trim((string)($_POST['skills'] ?? ''));

    if (!empty($_FILES['avatar_file']['name']) && (int)($_FILES['avatar_file']['error'] ?? 4) === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo((string)$_FILES['avatar_file']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
            $uploadDir = __DIR__ . '/uploads';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0777, true);
            }
            $savedName = 'avatar_' . time() . '.' . $ext;
            if (@move_uploaded_file((string)$_FILES['avatar_file']['tmp_name'], $uploadDir . '/' . $savedName)) {
                $profile['avatar_url'] = 'uploads/' . $savedName;
            }
        } else {
            $errorMsg = 'Ảnh đại diện chỉ hỗ trợ định dạng JPG hoặc PNG.';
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
            $savedCv = 'cv_' . time() . '_' . $safeCv;
            if (@move_uploaded_file((string)$_FILES['cv_upload']['tmp_name'], $cvDir . '/' . $savedCv)) {
                $profile['cv_file'] = 'uploads/cv/' . $savedCv;
            }
        } else {
            $errorMsg = 'Tệp CV chỉ hỗ trợ định dạng PDF hoặc Word (.doc, .docx).';
        }
    }

    if ($act === 'preview_profile') {
        $showPreview = true;
    } elseif ($errorMsg === '' && $targetTable !== null) {
        $setPairs = [];
        $params = [];

        if ($colName) { $setPairs[] = "`{$colName}` = ?"; $params[] = $profile['full_name']; }
        if ($colEmail) { $setPairs[] = "`{$colEmail}` = ?"; $params[] = $profile['email']; }
        if ($colPhone) { $setPairs[] = "`{$colPhone}` = ?"; $params[] = $profile['phone']; }
        if ($colDob) { $setPairs[] = "`{$colDob}` = ?"; $params[] = $profile['dob']; }
        if ($colAddress) { $setPairs[] = "`{$colAddress}` = ?"; $params[] = $profile['address']; }
        if ($colEdu) { $setPairs[] = "`{$colEdu}` = ?"; $params[] = $profile['education']; }
        if ($colExp) { $setPairs[] = "`{$colExp}` = ?"; $params[] = $profile['experience']; }
        if ($colSkills) { $setPairs[] = "`{$colSkills}` = ?"; $params[] = $profile['skills']; }
        if ($colCv && $profile['cv_file'] !== '') { $setPairs[] = "`{$colCv}` = ?"; $params[] = $profile['cv_file']; }
        if ($colAvatar && $profile['avatar_url'] !== '') { $setPairs[] = "`{$colAvatar}` = ?"; $params[] = $profile['avatar_url']; }

        if (!empty($setPairs) && is_array($rowFound) && in_array('id', $cols, true) && !empty($rowFound['id'])) {
            try {
                $recId = (int)$rowFound['id'];
                if ($pdoObj) {
                    $params[] = $recId;
                    $stmt = $pdoObj->prepare("UPDATE `{$targetTable}` SET " . implode(', ', $setPairs) . " WHERE `id` = ?");
                    $stmt->execute($params);
                    $statusMsg = 'Đã lưu thông tin vào cơ sở dữ liệu.';
                } elseif ($connObj) {
                    $types = str_repeat('s', count($params)) . 'i';
                    $params[] = $recId;
                    $stmt = @$connObj->prepare("UPDATE `{$targetTable}` SET " . implode(', ', $setPairs) . " WHERE `id` = ?");
                    if ($stmt) {
                        $stmt->bind_param($types, ...$params);
                        $stmt->execute();
                        $statusMsg = 'Đã lưu thông tin vào cơ sở dữ liệu.';
                    }
                }
            } catch (Throwable $e) {
                $errorMsg = 'Lỗi cập nhật CSDL: ' . $e->getMessage();
            }
        } else {
            $statusMsg = 'Đã cập nhật trên biểu mẫu (chưa có bản ghi tương ứng trong CSDL để ghi trực tiếp).';
        }
    }
}

$headerUserText = $profile['full_name'] !== '' ? $profile['full_name'] : $sessionUsername;
$displayCvLabel = $profile['cv_file'] !== '' ? basename((string)$profile['cv_file']) : '';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý hồ sơ cá nhân — VIỆC ƠI</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a href="index.php" class="brand">
            <span class="brand-logo-box">💼</span>
            <div>
                <div class="brand-title">VIỆC ƠI</div>
                <div class="brand-slogan">Hệ thống việc làm &amp; tuyển dụng</div>
            </div>
        </a>

        <nav class="nav-links">
            <a href="index.php">Trang chủ</a>
            <a href="jobs.php">Tìm việc</a>
            <a href="candidate.php">Giới thiệu</a>
        </nav>

        <div class="auth-actions">
            <?php if ($headerUserText !== ''): ?>
                <span class="user-pill"><?= htmlspecialchars($headerUserText) ?></span>
                <a href="logout.php" class="btn-login-outline">Đăng xuất</a>
            <?php else: ?>
                <a href="auth.php?tab=login" style="color:var(--primary);font-weight:700;font-size:13.5px;">Đăng nhập</a>
                <span style="color:var(--muted);">/</span>
                <a href="auth.php?tab=register" style="color:var(--primary);font-weight:700;font-size:13.5px;">Đăng ký</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main class="seeker-page-bg">
    <div class="seeker-page-inner">
        <aside class="seeker-sidebar">
            <div>
                <div class="seeker-sidebar-heading">NGƯỜI TÌM VIỆC</div>
                <?php if ($headerUserText !== ''): ?>
                    <div class="seeker-user-sub"><?= htmlspecialchars($headerUserText) ?></div>
                <?php endif; ?>

                <nav class="seeker-nav-list">
                    <a href="admin.php" class="seeker-nav-link active">Hồ sơ cá nhân</a>
                    <a href="job_detail.php" class="seeker-nav-link">Đơn ứng tuyển</a>
                    <a href="jobs.php" class="seeker-nav-link">Việc làm đã lưu</a>
                    <a href="employer.php" class="seeker-nav-link">Thông báo</a>
                    <a href="auth.php" class="seeker-nav-link">Cài đặt tài khoản</a>
                </nav>
            </div>

            <div style="padding-top:24px;">
                <a href="logout.php" class="seeker-nav-link">Đăng xuất</a>
            </div>
        </aside>

        <section class="seeker-main-col">
            <h1 class="seeker-page-title">Quản lý hồ sơ cá nhân</h1>
            <p class="seeker-page-sub">Cập nhật thông tin để sẵn sàng cho cơ hội tiếp theo.</p>

            <?php if ($errorMsg !== ''): ?>
                <div class="msg-err"><?= htmlspecialchars($errorMsg) ?></div>
            <?php endif; ?>
            <?php if ($statusMsg !== ''): ?>
                <div class="msg-ok"><?= htmlspecialchars($statusMsg) ?></div>
            <?php endif; ?>

            <?php if ($showPreview): ?>
                <div class="seeker-box" style="background:#f8fbff;border-color:#93c5fd;">
                    <div class="seeker-section-heading">Xem nhanh hồ sơ cá nhân</div>
                    <div style="font-size:13.5px;line-height:1.7;color:var(--text);">
                        <div><strong>Họ và tên:</strong> <?= htmlspecialchars($profile['full_name']) ?></div>
                        <div><strong>Email:</strong> <?= htmlspecialchars($profile['email']) ?> • <strong>SĐT:</strong> <?= htmlspecialchars($profile['phone']) ?></div>
                        <div><strong>Ngày sinh:</strong> <?= htmlspecialchars($profile['dob']) ?> • <strong>Địa chỉ:</strong> <?= htmlspecialchars($profile['address']) ?></div>
                        <div><strong>Học vấn:</strong> <?= nl2br(htmlspecialchars($profile['education'])) ?></div>
                        <div><strong>Kinh nghiệm làm việc:</strong> <?= nl2br(htmlspecialchars($profile['experience'])) ?></div>
                        <div><strong>Kỹ năng chuyên môn:</strong> <?= htmlspecialchars($profile['skills']) ?></div>
                        <div><strong>Tệp CV:</strong> <?= htmlspecialchars($displayCvLabel) ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="seeker-box">
                    <div class="seeker-avatar-row">
                        <div class="seeker-avatar-wireframe">
                            <?php if ($profile['avatar_url'] !== ''): ?>
                                <img src="<?= htmlspecialchars($profile['avatar_url']) ?>" alt="Ảnh đại diện">
                            <?php endif; ?>
                        </div>

                        <div>
                            <div class="seeker-name-display"><?= htmlspecialchars($profile['full_name']) ?></div>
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
                            <label class="seeker-label" for="sp_fullname">Họ và tên</label>
                            <input id="sp_fullname" type="text" name="full_name" class="seeker-input" value="<?= htmlspecialchars($profile['full_name']) ?>">
                        </div>
                        <div>
                            <label class="seeker-label" for="sp_email">Email</label>
                            <input id="sp_email" type="email" name="email" class="seeker-input" value="<?= htmlspecialchars($profile['email']) ?>">
                        </div>
                    </div>

                    <div class="seeker-grid-2">
                        <div>
                            <label class="seeker-label" for="sp_phone">Số điện thoại</label>
                            <input id="sp_phone" type="text" name="phone" class="seeker-input" value="<?= htmlspecialchars($profile['phone']) ?>">
                        </div>
                        <div>
                            <label class="seeker-label" for="sp_dob">Ngày sinh</label>
                            <input id="sp_dob" type="text" name="dob" class="seeker-input" value="<?= htmlspecialchars($profile['dob']) ?>">
                        </div>
                    </div>

                    <div class="seeker-field">
                        <label class="seeker-label" for="sp_address">Địa chỉ</label>
                        <input id="sp_address" type="text" name="address" class="seeker-input" value="<?= htmlspecialchars($profile['address']) ?>">
                    </div>

                    <div class="seeker-field">
                        <label class="seeker-label" for="sp_edu">Học vấn</label>
                        <textarea id="sp_edu" name="education" class="seeker-textarea"><?= htmlspecialchars($profile['education']) ?></textarea>
                    </div>

                    <div class="seeker-field">
                        <label class="seeker-label" for="sp_exp">Kinh nghiệm làm việc</label>
                        <textarea id="sp_exp" name="experience" class="seeker-textarea"><?= htmlspecialchars($profile['experience']) ?></textarea>
                    </div>

                    <div class="seeker-field">
                        <label class="seeker-label" for="sp_skills">Kỹ năng chuyên môn</label>
                        <textarea id="sp_skills" name="skills" class="seeker-textarea" style="min-height:62px;"><?= htmlspecialchars($profile['skills']) ?></textarea>
                    </div>
                </div>

                <div class="seeker-cv-bar">
                    <div class="seeker-cv-box">
                        <div class="seeker-cv-name"><?= htmlspecialchars($displayCvLabel) ?></div>
                        <div class="seeker-cv-sub">Định dạng PDF / Word</div>
                    </div>

                    <label class="btn-wire-outline" style="height:36px;padding:0 22px;">
                        <span>Tải lên CV</span>
                        <input type="file" name="cv_upload" accept=".pdf,.doc,.docx" style="display:none;" onchange="this.form.submit()">
                    </label>
                </div>

                <div class="seeker-bottom-actions">
                    <button type="submit" name="action" value="preview_profile" class="btn-wire-preview">Xem hồ sơ</button>
                    <button type="submit" name="action" value="save_profile" class="btn-wire-save">Lưu thông tin</button>
                </div>
            </form>
        </section>
    </div>
</main>

<footer class="jobconnect-footer">
    <div class="jobconnect-footer-inner">
        <div>
            <div class="footer-brand-title">VIỆC ƠI</div>
            <div class="footer-brand-sub">Kết nối cơ hội việc làm và tuyển dụng</div>
        </div>

        <div class="footer-contact-col">
            <div>Liên hệ: <a href="mailto:hotro@viecoi.vn">hotro@viecoi.vn</a></div>
            <div><a href="jobs.php">Điều khoản sử dụng</a> &nbsp;•&nbsp; <a href="auth.php">Chính sách bảo mật</a></div>
        </div>
    </div>
</footer>
</body>
</html>