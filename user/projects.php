<?php
require_once '../config.php';
require_login();


// Ambil ID pengguna dari session
$user_id = $_SESSION['user_id'];

$user_name = $_SESSION['user_name'] ?? 'Pengguna';

// Ambil data pengguna
$current_user = $db->get('users', [
    'id' => $user_id
]);

// Ambil foto profil
$profile_photo = !empty($current_user['profile_photo'])
    ? '../uploads/profiles/' . rawurlencode(basename($current_user['profile_photo']))
    : '../assets/img/default-profile.png';

$error = '';
$success = '';

// Membuat CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Proses form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validasi CSRF
    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        die('Permintaan tidak valid.');
    }

    $action = $_POST['action'] ?? '';

    // TAMBAH PROJECT
    if ($action === 'add') {

        $project_name = trim($_POST['project_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $target_tasks = (int) ($_POST['target_tasks'] ?? 1);

        if ($project_name === '') {
            $error = 'Nama project wajib diisi.';

        } elseif (strlen($project_name) > 150) {
            $error = 'Nama project maksimal 150 karakter.';

        } elseif ($target_tasks < 1) {
            $error = 'Target tugas minimal 1.';

        } else {

            try {
                $ok = $db->insert('projects', [
                    'user_id' => $user_id,
                    'project_name' => $project_name,
                    'description' => $description,
                    'target_tasks' => $target_tasks,
                    'completed_tasks' => 0,
                    'progress_percent' => 0,
                    'status' => 'active'
                ]);

                if ($ok) {
                    header('Location: projects.php?success=added');
                    exit;
                }

                $error = 'Project gagal ditambahkan.';

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = 'Terjadi kesalahan saat menyimpan project.';
            }
        }
    }

    // HAPUS PROJECT
    elseif ($action === 'delete') {

        $project_id = (int) ($_POST['project_id'] ?? 0);

        if ($project_id > 0) {
            try {
                $db->del('projects', [
                    'id' => $project_id,
                    'user_id' => $user_id
                ]);

                header('Location: projects.php?success=deleted');
                exit;

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = 'Project gagal dihapus.';
            }
        }
    }
}

// Pesan berhasil
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'added') {
        $success = 'Project berhasil ditambahkan!';
    } elseif ($_GET['success'] === 'deleted') {
        $success = 'Project berhasil dihapus!';
    }
}

// Ambil semua project milik pengguna
$projects = $db->getWhere('projects', [
    'user_id' => $user_id
]);

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Projects | Habit Tracker</title>

    <link rel="stylesheet" href="../assets/css/adminlte.css">

    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
</head>

<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">

<div class="app-wrapper">

    <!-- NAVBAR -->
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
                    <span class="nav-link">
                        Halo, <?= e($user_name) ?>
                    </span>
                </li>

            </ul>

            
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a href="profile.php"
                    class="nav-link d-flex align-items-center gap-2">

                        <img src="<?= e($profile_photo) ?>"
                            alt="Foto Profil"
                            class="rounded-circle"
                            style="
                                width: 32px;
                                height: 32px;
                                object-fit: cover;
                                border: 2px solid #6c757d;
                            ">

                        <span>Profile</span>

                    </a>
                </li>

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
                        <a href="projects.php" class="nav-link active">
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
                </ul>
            </nav>
        </div>
    </aside>


    <!-- MAIN CONTENT -->
    <main class="app-main">
        <div class="app-content">
            <div class="container-fluid py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h3 class="fw-bold">My Projects</h3>
                        <p class="text-secondary">
                            Kelola dan pantau perkembangan proyekmu.
                        </p>
                    </div>
                    <button class="btn btn-primary"
                        data-bs-toggle="modal"
                        data-bs-target="#addProjectModal">
                        <i class="bi bi-plus-lg"></i>
                        Tambah Project
                    </button>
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

                <!-- PROJECT LIST -->
                <div class="row">
                    <?php if (empty($projects)): ?>
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body text-center py-5">
                                    <i class="bi bi-folder2-open fs-1 text-secondary"></i>
                                    <h5 class="mt-3">
                                        Belum Ada Project
                                    </h5>
                                    <p class="text-secondary">
                                        Mulai buat project pertamamu sekarang.
                                    </p>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($projects as $project): ?>
                            <div class="col-lg-4 col-md-6 mb-3">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between">
                                            <h5 class="fw-bold">
                                                <?= e($project['project_name']) ?>
                                            </h5>
                                            <?php if ($project['status'] === 'completed'): ?>
                                                <span class="badge bg-success">
                                                    Completed
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-primary">
                                                    Active
                                                </span>
                                            <?php endif; ?>
                                        </div>

                                        <p class="text-secondary">
                                            <?= e($project['description'] ?? '') ?>
                                        </p>

                                        <div class="d-flex justify-content-between mb-2">
                                            <small>
                                                Progress
                                            </small>
                                            <small class="fw-bold">
                                                <?= e($project['progress_percent']) ?>%
                                            </small>

                                        </div>

                                        <div class="progress mb-3"
                                            style="height: 10px;">
                                            <div
                                                class="progress-bar bg-success"
                                                style="width: <?= (float) $project['progress_percent'] ?>%;">
                                            </div>

                                        </div>

                                        <div class="d-flex justify-content-between">
                                            <small class="text-secondary">
                                                <?= (int) $project['completed_tasks'] ?>
                                                / <?= (int) $project['target_tasks'] ?>
                                                Tasks
                                            </small>

                                            <form method="post"
                                                onsubmit="return confirm('Yakin ingin menghapus project ini?')">

                                                <input type="hidden"
                                                    name="csrf_token"
                                                    value="<?= e($_SESSION['csrf_token']) ?>">

                                                <input type="hidden"
                                                    name="action"
                                                    value="delete">

                                                <input type="hidden"
                                                    name="project_id"
                                                    value="<?= (int) $project['id'] ?>">

                                                <button type="submit"
                                                    class="btn btn-sm btn-outline-danger">

                                                    <i class="bi bi-trash"></i>
                                                    Hapus

                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>


    <!-- MODAL TAMBAH PROJECT -->
    <div class="modal fade" id="addProjectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            Tambah Project Baru
                        </h5>
                        <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal">
                        </button>
                    </div>


                    <div class="modal-body">

                        <input type="hidden"
                            name="csrf_token"
                            value="<?= e($_SESSION['csrf_token']) ?>">

                        <input type="hidden"
                            name="action"
                            value="add">


                        <div class="mb-3">

                            <label class="form-label">
                                Nama Project
                            </label>

                            <input type="text"
                                name="project_name"
                                class="form-control"
                                maxlength="150"
                                placeholder="Contoh: Belajar PHP"
                                required>

                        </div>


                        <div class="mb-3">

                            <label class="form-label">
                                Deskripsi
                            </label>

                            <textarea name="description"
                                class="form-control"
                                rows="3"
                                placeholder="Deskripsikan project kamu..."></textarea>

                        </div>


                        <div class="mb-3">

                            <label class="form-label">
                                Target Tasks
                            </label>

                            <input type="number"
                                name="target_tasks"
                                class="form-control"
                                min="1"
                                value="10"
                                required>

                        </div>

                    </div>


                    <div class="modal-footer">

                        <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">

                            Batal
                        </button>
                        <button type="submit"
                            class="btn btn-primary">
                            Simpan Project
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>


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