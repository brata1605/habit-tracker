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

$profile_photo = !empty($current_user['profile_photo'])
    ? '../uploads/profiles/' . rawurlencode(basename($current_user['profile_photo']))
    : '../assets/img/default-profile.png';
    
$user_name = $_SESSION['user_name'] ?? 'Pengguna';

// Filter bulan
$selected_month = $_GET['month'] ?? date('Y-m');

if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $selected_month)) {
    $selected_month = date('Y-m');
}

// Ambil seluruh tugas yang sudah selesai
$history = $db->getWhere('daily_todos', [
    'user_id' => $user_id,
    'is_completed' => 1
]);

// Urutkan berdasarkan waktu penyelesaian terbaru
usort($history, function ($a, $b) {
    return strcmp(
        $b['completed_at'] ?? '',
        $a['completed_at'] ?? ''
    );
});

// Statistik
$total_completed = count($history);

$completed_this_month = 0;

foreach ($history as $item) {
    if (
        !empty($item['completed_at']) &&
        date('Y-m', strtotime($item['completed_at'])) === date('Y-m')
    ) {
        $completed_this_month++;
    }
}

// Filter riwayat berdasarkan bulan
$filtered_history = [];

foreach ($history as $item) {

    if (empty($item['completed_at'])) {
        continue;
    }

    $completion_month = date(
        'Y-m',
        strtotime($item['completed_at'])
    );

    if ($completion_month === $selected_month) {
        $filtered_history[] = $item;
    }
}

// Format nama bulan
$month_label = date(
    'F Y',
    strtotime($selected_month . '-01')
);

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>History | Habit Tracker</title>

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

                        <a href="history.php" class="nav-link active">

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
                <div class="mb-4">

                    <h3 class="fw-bold">
                        Activity History
                    </h3>

                    <p class="text-secondary">
                        Lihat perjalanan dan pencapaian tugas yang sudah kamu selesaikan.
                    </p>

                </div>


                <!-- STATISTICS -->
                <div class="row">

                    <div class="col-md-6 mb-3">

                        <div class="card text-bg-primary">

                            <div class="card-body">

                                <div class="d-flex justify-content-between">

                                    <div>

                                        <h6>Total Tugas Selesai</h6>

                                        <h2 class="fw-bold">
                                            <?= $total_completed ?>
                                        </h2>

                                    </div>

                                    <i class="bi bi-check-circle fs-1"></i>

                                </div>

                            </div>

                        </div>

                    </div>


                    <div class="col-md-6 mb-3">

                        <div class="card text-bg-success">

                            <div class="card-body">

                                <div class="d-flex justify-content-between">

                                    <div>

                                        <h6>Selesai Bulan Ini</h6>

                                        <h2 class="fw-bold">
                                            <?= $completed_this_month ?>
                                        </h2>

                                    </div>

                                    <i class="bi bi-calendar-check fs-1"></i>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>


                <!-- FILTER -->
                <div class="card mb-4">

                    <div class="card-body">

                        <form method="get" class="row align-items-end">

                            <div class="col-md-4">

                                <label class="form-label">
                                    Filter Bulan
                                </label>

                                <input type="month"
                                    name="month"
                                    class="form-control"
                                    value="<?= e($selected_month) ?>">

                            </div>


                            <div class="col-md-2">

                                <button type="submit" class="btn btn-primary">

                                    <i class="bi bi-search"></i>

                                    Filter

                                </button>

                            </div>


                            <div class="col-md-3">

                                <a href="history.php" class="btn btn-outline-secondary">

                                    Reset Filter

                                </a>

                            </div>

                        </form>

                    </div>

                </div>


                <!-- HISTORY TABLE -->
                <div class="card">

                    <div class="card-header">

                        <h5 class="card-title fw-bold">

                            Riwayat Penyelesaian

                        </h5>

                        <span class="text-secondary">

                            Periode: <?= e($month_label) ?>

                        </span>

                    </div>


                    <div class="card-body table-responsive">

                        <?php if (empty($filtered_history)): ?>

                            <div class="text-center py-5">

                                <i class="bi bi-clock-history fs-1 text-secondary"></i>

                                <h5 class="mt-3">
                                    Belum Ada Riwayat
                                </h5>

                                <p class="text-secondary">
                                    Tidak ada tugas yang diselesaikan pada periode ini.
                                </p>

                                <a href="todos.php" class="btn btn-primary">

                                    Lihat Daily Todos

                                </a>

                            </div>

                        <?php else: ?>

                            <table class="table table-bordered table-hover align-middle">

                                <thead class="table-light">

                                    <tr>

                                        <th width="5%">No</th>

                                        <th>Nama Tugas</th>

                                        <th>Project</th>

                                        <th>Tanggal Tugas</th>

                                        <th>Diselesaikan Pada</th>

                                        <th>Status</th>

                                    </tr>

                                </thead>


                                <tbody>

                                    <?php
                                    $no = 1;

                                    foreach ($filtered_history as $item):

                                        $project_name = '-';

                                        if (!empty($item['project_id'])) {

                                            $project = $db->get('projects', [
                                                'id' => $item['project_id'],
                                                'user_id' => $user_id
                                            ]);

                                            if ($project) {
                                                $project_name = $project['project_name'];
                                            }
                                        }
                                    ?>

                                        <tr>

                                            <td>
                                                <?= $no++ ?>
                                            </td>


                                            <td class="fw-semibold">

                                                <?= e($item['task_title']) ?>

                                            </td>


                                            <td>

                                                <?= e($project_name) ?>

                                            </td>


                                            <td>

                                                <?= e(date(
                                                    'd-m-Y',
                                                    strtotime($item['task_date'])
                                                )) ?>

                                            </td>


                                            <td>

                                                <?= e(date(
                                                    'd-m-Y H:i',
                                                    strtotime($item['completed_at'])
                                                )) ?>

                                            </td>


                                            <td>

                                                <span class="badge text-bg-success">

                                                    <i class="bi bi-check-circle"></i>

                                                    Completed

                                                </span>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        <?php endif; ?>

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