<?php
require_once '../config.php';
require_login();

$user_id = $_SESSION['user_id'];

$error = '';
$success = '';

// Ambil data pengguna
$user = $db->get('users', [
    'id' => $user_id
]);

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// PROSES UPLOAD FOTO PROFIL
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'upload_photo'
) {

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        die('Permintaan tidak valid.');
    }

    if (
        !isset($_FILES['profile_photo']) ||
        $_FILES['profile_photo']['error'] !== UPLOAD_ERR_OK
    ) {
        $error = 'Silakan pilih foto terlebih dahulu.';
    } else {

        $file = $_FILES['profile_photo'];

        // Maksimal 2 MB
        if ($file['size'] > 2 * 1024 * 1024) {

            $error = 'Ukuran foto maksimal 2 MB.';

        } else {

            // Validasi MIME gambar
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            $allowed_types = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowed_types[$mime])) {

                $error = 'Format foto harus JPG, PNG, atau WEBP.';

            } else {

                $upload_dir = __DIR__ . '/../uploads/profiles/';

                if (!is_dir($upload_dir)) {
                    $error = 'Folder penyimpanan foto tidak ditemukan.';
                } else {

                    // Nama file unik
                    $extension = $allowed_types[$mime];
                    $filename = bin2hex(random_bytes(16)) . '.' . $extension;

                    $destination = $upload_dir . $filename;

                    if (move_uploaded_file(
                        $file['tmp_name'],
                        $destination
                    )) {

                        try {

                            $old_photo = $user['profile_photo'] ?? null;

                            $ok = $db->save(
                                'users',
                                ['profile_photo' => $filename],
                                ['id' => $user_id]
                            );

                            if ($ok !== false) {

                                // Hapus foto lama jika ada
                                if ($old_photo) {
                                    $old_path = $upload_dir . basename($old_photo);

                                    if (is_file($old_path)) {
                                        unlink($old_path);
                                    }
                                }

                                $user = $db->get('users', [
                                    'id' => $user_id
                                ]);

                                $success = 'Foto profil berhasil diperbarui!';

                            } else {

                                unlink($destination);

                                $error = 'Gagal menyimpan foto profil.';
                            }

                        } catch (Throwable $e) {

                            if (is_file($destination)) {
                                unlink($destination);
                            }

                            error_log($e->getMessage());

                            $error = 'Terjadi kesalahan saat menyimpan foto.';
                        }

                    } else {

                        $error = 'Gagal mengunggah foto.';
                    }
                }
            }
        }
    }
}

// PROSES UPDATE PROFILE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') !== 'upload_photo') {

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        die('Permintaan tidak valid.');
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');

    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validasi nama dan email
    if ($name === '' || $email === '') {

        $error = 'Nama dan email wajib diisi.';

    } elseif (mb_strlen($name) > 100) {

        $error = 'Nama maksimal 100 karakter.';

    } elseif (strlen($email) > 100) {

        $error = 'Email maksimal 100 karakter.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = 'Format email tidak valid.';

    } else {

        try {

            // Periksa email duplikat
            $existing_users = $db->getWhere('users', [
                'email' => $email
            ]);

            $email_used = false;

            foreach ($existing_users as $existing_user) {

                if ((int) $existing_user['id'] !== (int) $user_id) {
                    $email_used = true;
                    break;
                }
            }

            if ($email_used) {

                $error = 'Email sudah digunakan pengguna lain.';

            } else {

                $update_data = [
                    'name' => $name,
                    'email' => $email
                ];

                // Jika pengguna ingin mengganti password
                if (
                    $current_password !== '' ||
                    $new_password !== '' ||
                    $confirm_password !== ''
                ) {

                    if (
                        $current_password === '' ||
                        $new_password === '' ||
                        $confirm_password === ''
                    ) {

                        $error = 'Semua kolom password wajib diisi.';

                    } elseif (!password_verify(
                        $current_password,
                        $user['password']
                    )) {

                        $error = 'Password lama tidak sesuai.';

                    } elseif (strlen($new_password) < 8) {

                        $error = 'Password baru minimal 8 karakter.';

                    } elseif ($new_password !== $confirm_password) {

                        $error = 'Konfirmasi password tidak cocok.';

                    } else {

                        $update_data['password'] = password_hash(
                            $new_password,
                            PASSWORD_DEFAULT
                        );
                    }
                }

                // Simpan perubahan
                if ($error === '') {

                    $ok = $db->save(
                        'users',
                        $update_data,
                        ['id' => $user_id]
                    );

                    if ($ok) {

                        // Perbarui session
                        $_SESSION['user_name'] = $name;
                        $_SESSION['user_email'] = $email;

                        // Ambil data terbaru
                        $user = $db->get('users', [
                            'id' => $user_id
                        ]);

                        $success = 'Profile berhasil diperbarui!';

                    } else {

                        $error = 'Gagal memperbarui profile.';
                    }
                }
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $error = 'Terjadi kesalahan. Silakan coba lagi.';
        }
    }
}

$profile_photo = !empty($user['profile_photo'])
    ? '../uploads/profiles/' . rawurlencode(basename($user['profile_photo']))
    : '../assets/img/default-profile.png';

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title> Profile Settings | Habit Tracker</title>

    <link rel="stylesheet" href="../assets/css/adminlte.css">

    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

</head>

<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">

<div class="app-wrapper">

    <!-- Navbar -->
    <nav class="app-header navbar navbar-expand bg-body">

        <div class="container-fluid">

            <ul class="navbar-nav">
                <li class="nav-item">
                    <span class="nav-link fw-bold">
                        Habit Tracker
                    </span>
                </li>
            </ul>

            
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a href="../logout.php" class="nav-link text-danger">
                        <i class="bi bi-box-arrow-right"></i>
                        Logout
                    </a>
                </li>   
            </ul>

        </div>

    </nav>
    <!-- End Navbar -->

    <!-- SIDEBAR -->
    <aside class="app-sidebar bg-dark shadow">

        <div class="sidebar-brand">
            <a href="dashboard.php" class="brand-link text-decoration-none d-flex align-items-center">

                <img src="../assets/img/HabitsTraker (1).png"
                    alt="Habit Tracker Logo"
                    style="width: 150px; height: 150px; object-fit: contain; margin-right: 20px;">

            </a>
        </div>


        <div class="sidebar-wrapper">
            <nav class="mt-2">
                <ul class="nav sidebar-menu flex-column">
                    <li class="nav-item">
                        <a href="dashboard.php" class="nav-link">
                            <i class="nav-icon bi bi-speedometer2"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="projects.php" class="nav-link">
                            <i class="nav-icon bi bi-folder"></i>
                            <p>Projects</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="todos.php" class="nav-link">
                            <i class="nav-icon bi bi-check2-square"></i>
                            <p>Daily Todos</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="history.php" class="nav-link">
                            <i class="nav-icon bi bi-clock-history"></i>
                            <p>History</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="profile.php" class="nav-link active">
                            <i class="nav-icon bi bi-person-circle"></i>
                            <p>Profile Settings</p>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="app-main">
        <div class="app-content">
            <div class="container-fluid py-4">
                <div class="mb-4">
                    <h3 class="fw-bold">
                        Profile Settings
                    </h3>
                    <p class="text-secondary">
                        Kelola informasi dan keamanan akun kamu.
                    </p>
                </div>

                <!-- ALERT -->
                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger">
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($success !== ''): ?>
                    <div class="alert alert-success">
                        <?= e($success) ?>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <div class="row g-4 align-items-start">

                        <!-- INFORMASI AKUN -->
                        <div class="col-lg-8">

                            <div class="card">

                                <div class="card-header">
                                    <h5 class="card-title fw-bold">
                                        <i class="bi bi-person"></i>
                                        Informasi Akun
                                    </h5>
                                </div>

                                <form method="POST">

                                    <div class="card-body">

                                        <input type="hidden"
                                            name="csrf_token"
                                            value="<?= e($_SESSION['csrf_token']) ?>">

                                        <!-- NAMA -->
                                        <div class="mb-3">
                                            <label class="form-label">Nama Lengkap</label>

                                            <input type="text"
                                                name="name"
                                                class="form-control"
                                                maxlength="100"
                                                value="<?= e($user['name']) ?>"
                                                required>
                                        </div>

                                        <!-- EMAIL -->
                                        <div class="mb-3">
                                            <label class="form-label">Email</label>

                                            <input type="email"
                                                name="email"
                                                class="form-control"
                                                maxlength="100"
                                                value="<?= e($user['email']) ?>"
                                                required>
                                        </div>

                                        <hr>

                                        <!-- GANTI PASSWORD -->
                                        <h6 class="fw-bold mb-3">
                                            <i class="bi bi-shield-lock"></i>
                                            Ganti Password
                                        </h6>

                                        <p class="text-secondary small">
                                            Kosongkan semua kolom password jika tidak ingin menggantinya.
                                        </p>

                                        <div class="mb-3">
                                            <label class="form-label">Password Lama</label>

                                            <input type="password"
                                                name="current_password"
                                                class="form-control"
                                                autocomplete="current-password">
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Password Baru</label>

                                            <input type="password"
                                                name="new_password"
                                                class="form-control"
                                                minlength="8"
                                                autocomplete="new-password">
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">
                                                Konfirmasi Password Baru
                                            </label>

                                            <input type="password"
                                                name="confirm_password"
                                                class="form-control"
                                                minlength="8"
                                                autocomplete="new-password">
                                        </div>

                                    </div>

                                    <div class="card-footer">

                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-save"></i>
                                            Simpan Perubahan
                                        </button>

                                    </div>

                                </form>

                            </div>

                        </div>


                        <!-- FOTO PROFIL -->
                        <div class="col-lg-4">

                            <div class="card">

                                <div class="card-header">
                                    <h5 class="card-title fw-bold">
                                        <i class="bi bi-camera"></i>
                                        Foto Profil
                                    </h5>
                                </div>

                                <div class="card-body text-center">

                                    <?php
                                    $profile_photo = !empty($user['profile_photo'])
                                        ? '../uploads/profiles/' . rawurlencode($user['profile_photo'])
                                        : '../assets/img/default-profile.png';
                                    ?>

                                    <!-- FOTO -->
                                    <div class="mb-3">

                                        <img src="<?= e($profile_photo) ?>"
                                            alt="Foto Profil"
                                            class="rounded-circle shadow"
                                            style="
                                                width: 140px;
                                                height: 140px;
                                                object-fit: cover;
                                                border: 4px solid #dee2e6;
                                            ">

                                    </div>

                                    <h5 class="fw-bold mb-1">
                                        <?= e($user['name']) ?>
                                    </h5>

                                    <p class="text-secondary small">
                                        <?= e($user['email']) ?>
                                    </p>

                                    <!-- FORM UPLOAD FOTO -->
                                    <form method="POST"
                                        enctype="multipart/form-data">

                                        <input type="hidden"
                                            name="csrf_token"
                                            value="<?= e($_SESSION['csrf_token']) ?>">

                                        <input type="hidden"
                                            name="action"
                                            value="upload_photo">

                                        <div class="mb-3">

                                            <input type="file"
                                                name="profile_photo"
                                                class="form-control form-control-sm"
                                                accept=".jpg,.jpeg,.png,.webp"
                                                required>

                                            <small class="text-secondary">
                                                JPG, PNG, WEBP (Maksimal 2 MB)
                                            </small>

                                        </div>

                                        <button type="submit"
                                            class="btn btn-primary w-100">

                                            <i class="bi bi-camera"></i>
                                            Ganti Foto Profil

                                        </button>

                                    </form>

                                    <hr>

                                    <span class="badge text-bg-success mb-3">
                                        Active Account
                                    </span>

                                    <div class="text-start">

                                        <p class="mb-2">
                                            <strong>User ID:</strong>
                                            <?= (int) $user['id'] ?>
                                        </p>

                                        <p class="mb-0">
                                            <strong>Bergabung:</strong>

                                            <?= date(
                                                'd M Y',
                                                strtotime($user['created_at'])
                                            ) ?>

                                        </p>

                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- FOOTER -->
    <footer class="app-footer">
        <strong>Habit Tracker</strong>
        <span class="float-end">
            Stay Consistent, Build Better Habits.
        </span>
    </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/adminlte.js"></script>

</body>
</html>