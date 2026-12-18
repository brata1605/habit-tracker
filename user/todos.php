<?php
require_once '../config.php';
require_login();

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'Pengguna';

$error = '';

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Tanggal yang dipilih
$selected_date = $_GET['date'] ?? date('Y-m-d');

$date_object = DateTime::createFromFormat('Y-m-d', $selected_date);

if (!$date_object || $date_object->format('Y-m-d') !== $selected_date) {
    $selected_date = date('Y-m-d');
}

// Fungsi memperbarui progress project
function updateProjectProgress($db, $project_id, $user_id)
{
    if (!$project_id) {
        return;
    }

    $project = $db->get('projects', [
        'id' => $project_id,
        'user_id' => $user_id
    ]);

    if (!$project) {
        return;
    }

    // Hitung jumlah tugas project
    $tasks = $db->getWhere('daily_todos', [
        'user_id' => $user_id,
        'project_id' => $project_id
    ]);

    $total_completed = 0;

    foreach ($tasks as $task) {
        if ((int) $task['is_completed'] === 1) {
            $total_completed++;
        }
    }

    $target = max(1, (int) $project['target_tasks']);

    $progress = min(
        100,
        round(($total_completed / $target) * 100, 2)
    );

    $status = $progress >= 100 ? 'completed' : 'active';

    // Simpan progress project
    $db->save(
        'projects',
        [
            'completed_tasks' => $total_completed,
            'progress_percent' => $progress,
            'status' => $status
        ],
        [
            'id' => $project_id,
            'user_id' => $user_id
        ]
    );
}


// PROSES POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        die('Permintaan tidak valid.');
    }

    $action = $_POST['action'] ?? '';

    // TAMBAH TODO
    if ($action === 'add') {

        $task_title = trim($_POST['task_title'] ?? '');
        $task_date = $_POST['task_date'] ?? '';
        $project_id = (int) ($_POST['project_id'] ?? 0);

        $date_check = DateTime::createFromFormat('Y-m-d', $task_date);

        if ($task_title === '') {
            $error = 'Nama tugas wajib diisi.';

        } elseif (mb_strlen($task_title) > 200) {
            $error = 'Nama tugas maksimal 200 karakter.';

        } elseif (!$date_check || $date_check->format('Y-m-d') !== $task_date) {
            $error = 'Tanggal tugas tidak valid.';

        } else {

            try {

                // Jika project dipilih, pastikan milik pengguna
                if ($project_id > 0) {

                    $project = $db->get('projects', [
                        'id' => $project_id,
                        'user_id' => $user_id
                    ]);

                    if (!$project) {
                        $error = 'Project tidak ditemukan.';
                    }
                }

                if ($error === '') {

                    $ok = $db->insert('daily_todos', [
                        'user_id' => $user_id,
                        'project_id' => $project_id > 0 ? $project_id : null,
                        'task_title' => $task_title,
                        'task_date' => $task_date,
                        'is_completed' => 0,
                        'completed_at' => null
                    ]);

                    if ($ok && $project_id > 0) {
                        updateProjectProgress($db, $project_id, $user_id);
                    }

                    if ($ok) {
                        header('Location: todos.php?date=' . urlencode($task_date) . '&success=added');
                        exit;
                    }

                    $error = 'Tugas gagal ditambahkan.';
                }

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = 'Terjadi kesalahan saat menyimpan tugas.';
            }
        }
    }


    // UBAH STATUS TODO
    elseif ($action === 'toggle') {

        $todo_id = (int) ($_POST['todo_id'] ?? 0);

        try {

            $todo = $db->get('daily_todos', [
                'id' => $todo_id,
                'user_id' => $user_id
            ]);

            if ($todo) {

                $new_status = (int) $todo['is_completed'] === 1 ? 0 : 1;

                $completed_at = $new_status === 1
                    ? date('Y-m-d H:i:s')
                    : null;

                $db->save(
                    'daily_todos',
                    [
                        'is_completed' => $new_status,
                        'completed_at' => $completed_at
                    ],
                    [
                        'id' => $todo_id,
                        'user_id' => $user_id
                    ]
                );

                if (!empty($todo['project_id'])) {
                    updateProjectProgress(
                        $db,
                        $todo['project_id'],
                        $user_id
                    );
                }

                header('Location: todos.php?date=' . urlencode($selected_date) . '&success=updated');
                exit;
            }

            $error = 'Tugas tidak ditemukan.';

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'Gagal memperbarui status tugas.';
        }
    }


    // HAPUS TODO
    elseif ($action === 'delete') {

        $todo_id = (int) ($_POST['todo_id'] ?? 0);

        try {

            $todo = $db->get('daily_todos', [
                'id' => $todo_id,
                'user_id' => $user_id
            ]);

            if ($todo) {

                $db->del('daily_todos', [
                    'id' => $todo_id,
                    'user_id' => $user_id
                ]);

                if (!empty($todo['project_id'])) {
                    updateProjectProgress(
                        $db,
                        $todo['project_id'],
                        $user_id
                    );
                }

                header('Location: todos.php?date=' . urlencode($selected_date) . '&success=deleted');
                exit;
            }

            $error = 'Tugas tidak ditemukan.';

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'Gagal menghapus tugas.';
        }
    }
}


// AMBIL PROJECT MILIK USER
$projects = $db->getWhere('projects', [
    'user_id' => $user_id
]);


// AMBIL TODO BERDASARKAN TANGGAL
$todos = $db->getWhere('daily_todos', [
    'user_id' => $user_id,
    'task_date' => $selected_date
]);


// HITUNG STATISTIK
$total_tasks = count($todos);
$completed_tasks = 0;

foreach ($todos as $todo) {
    if ((int) $todo['is_completed'] === 1) {
        $completed_tasks++;
    }
}

$pending_tasks = $total_tasks - $completed_tasks;

$progress = $total_tasks > 0
    ? round(($completed_tasks / $total_tasks) * 100)
    : 0;


// PESAN
$success = '';

if (isset($_GET['success'])) {
    if ($_GET['success'] === 'added') {
        $success = 'Tugas berhasil ditambahkan!';
    } elseif ($_GET['success'] === 'updated') {
        $success = 'Status tugas berhasil diperbarui!';
    } elseif ($_GET['success'] === 'deleted') {
        $success = 'Tugas berhasil dihapus!';
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Daily Todos | Habit Tracker</title>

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

                        <i class="bi bi-person-circle"></i>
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
                        <a href="projects.php" class="nav-link">
                            <i class="nav-icon bi bi-folder"></i>
                            <p>Projects</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="todos.php" class="nav-link active">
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

                <!-- HEADER -->
                <div class="d-flex justify-content-between align-items-center mb-4">

                    <div>
                        <h3 class="fw-bold">Daily Todos</h3>

                        <p class="text-secondary">
                            Atur tugas dan selesaikan target harianmu.
                        </p>
                    </div>

                    <button class="btn btn-primary"
                        data-bs-toggle="modal"
                        data-bs-target="#addTodoModal">

                        <i class="bi bi-plus-lg"></i>
                        Tambah Tugas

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


                <!-- DATE FILTER -->
                <div class="card mb-4">

                    <div class="card-body">

                        <form method="get" class="row align-items-end">

                            <div class="col-md-4">

                                <label class="form-label">
                                    Pilih Tanggal
                                </label>

                                <input type="date"
                                    name="date"
                                    class="form-control"
                                    value="<?= e($selected_date) ?>">

                            </div>

                            <div class="col-md-2">

                                <button type="submit" class="btn btn-primary">
                                    Tampilkan
                                </button>

                            </div>

                            <div class="col-md-3">

                                <a href="todos.php" class="btn btn-outline-secondary">
                                    Hari Ini
                                </a>

                            </div>

                        </form>

                    </div>

                </div>


                <!-- STATISTICS -->
                <div class="row">

                    <div class="col-md-4 mb-3">

                        <div class="card text-bg-primary">
                            <div class="card-body">

                                <h6>Total Tugas</h6>

                                <h2 class="fw-bold">
                                    <?= $total_tasks ?>
                                </h2>

                            </div>
                        </div>

                    </div>


                    <div class="col-md-4 mb-3">

                        <div class="card text-bg-success">
                            <div class="card-body">

                                <h6>Selesai</h6>

                                <h2 class="fw-bold">
                                    <?= $completed_tasks ?>
                                </h2>

                            </div>
                        </div>

                    </div>


                    <div class="col-md-4 mb-3">

                        <div class="card text-bg-warning">
                            <div class="card-body">

                                <h6>Belum Selesai</h6>

                                <h2 class="fw-bold">
                                    <?= $pending_tasks ?>
                                </h2>

                            </div>
                        </div>

                    </div>

                </div>


                <!-- DAILY PROGRESS -->
                <div class="card mb-4">

                    <div class="card-body">

                        <div class="d-flex justify-content-between mb-2">

                            <h6 class="fw-bold">
                                Progress Harian
                            </h6>

                            <span class="fw-bold">
                                <?= $progress ?>%
                            </span>

                        </div>

                        <div class="progress" style="height: 15px;">

                            <div class="progress-bar bg-success"
                                style="width: <?= $progress ?>%;">

                                <?= $progress ?>%

                            </div>

                        </div>

                    </div>

                </div>


                <!-- TODO LIST -->
                <div class="card">

                    <div class="card-header">

                        <h5 class="card-title fw-bold">
                            Daftar Tugas
                        </h5>

                    </div>

                    <div class="card-body">

                        <?php if (empty($todos)): ?>

                            <div class="text-center py-5">

                                <i class="bi bi-clipboard-check fs-1 text-secondary"></i>

                                <h5 class="mt-3">
                                    Tidak Ada Tugas
                                </h5>

                                <p class="text-secondary">
                                    Belum ada tugas untuk tanggal ini.
                                </p>

                            </div>

                        <?php else: ?>

                            <?php foreach ($todos as $todo): ?>

                                <div class="d-flex justify-content-between align-items-center border-bottom py-3">

                                    <div class="d-flex align-items-center gap-3">

                                        <form method="post">

                                            <input type="hidden"
                                                name="csrf_token"
                                                value="<?= e($_SESSION['csrf_token']) ?>">

                                            <input type="hidden"
                                                name="action"
                                                value="toggle">

                                            <input type="hidden"
                                                name="todo_id"
                                                value="<?= (int) $todo['id'] ?>">

                                            <button type="submit"
                                                class="btn btn-sm <?= $todo['is_completed'] ? 'btn-success' : 'btn-outline-secondary' ?>">

                                                <i class="bi <?= $todo['is_completed'] ? 'bi-check-lg' : 'bi-circle' ?>"></i>

                                            </button>

                                        </form>


                                        <div>

                                            <h6 class="mb-1 <?= $todo['is_completed'] ? 'text-decoration-line-through text-secondary' : '' ?>">

                                                <?= e($todo['task_title']) ?>

                                            </h6>

                                            <small class="text-secondary">

                                                <?= e($todo['task_date']) ?>

                                            </small>

                                        </div>

                                    </div>


                                    <form method="post"
                                        onsubmit="return confirm('Yakin ingin menghapus tugas ini?')">

                                        <input type="hidden"
                                            name="csrf_token"
                                            value="<?= e($_SESSION['csrf_token']) ?>">

                                        <input type="hidden"
                                            name="action"
                                            value="delete">

                                        <input type="hidden"
                                            name="todo_id"
                                            value="<?= (int) $todo['id'] ?>">

                                        <button type="submit"
                                            class="btn btn-sm btn-outline-danger">

                                            <i class="bi bi-trash"></i>

                                        </button>

                                    </form>

                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        </div>

    </main>


    <!-- MODAL TAMBAH TODO -->
    <div class="modal fade" id="addTodoModal" tabindex="-1">

        <div class="modal-dialog">

            <div class="modal-content">

                <form method="post">

                    <div class="modal-header">

                        <h5 class="modal-title">
                            Tambah Tugas Baru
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
                                Nama Tugas
                            </label>

                            <input type="text"
                                name="task_title"
                                class="form-control"
                                maxlength="200"
                                placeholder="Contoh: Belajar PHP 1 jam"
                                required>

                        </div>


                        <div class="mb-3">

                            <label class="form-label">
                                Project
                            </label>

                            <select name="project_id" class="form-select">

                                <option value="0">
                                    Tanpa Project
                                </option>

                                <?php foreach ($projects as $project): ?>

                                    <option value="<?= (int) $project['id'] ?>">

                                        <?= e($project['project_name']) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="mb-3">

                            <label class="form-label">
                                Tanggal Tugas
                            </label>

                            <input type="date"
                                name="task_date"
                                class="form-control"
                                value="<?= e($selected_date) ?>"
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

                            Simpan Tugas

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