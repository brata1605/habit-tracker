<?php
require_once '../config.php';
require_login();

// Ambil ID pengguna dari session
$user_id = $_SESSION['user_id'];

// Ambil nama pengguna
$user_name = $_SESSION['user_name'] ?? 'Pengguna';

// Ambil data pengguna
$current_user = $db->get('users', [
    'id' => $user_id
]);

// Ambil foto profil
$profile_photo = !empty($current_user['profile_photo'])
    ? '../uploads/profiles/' . rawurlencode(basename($current_user['profile_photo']))
    : '../assets/img/default-profile.png';

$today = date('Y-m-d');

// =====================================
// STATISTIK PROJECT
// =====================================

$projects = $db->getWhere('projects', [
    'user_id' => $user_id
]);

$total_projects = count($projects);

$active_projects = 0;
$completed_projects = 0;

$top_project = null;

foreach ($projects as $project) {

    if ($project['status'] === 'active') {
        $active_projects++;
    }

    if ($project['status'] === 'completed') {
        $completed_projects++;
    }

    if (
        $top_project === null ||
        (float) $project['progress_percent'] >
        (float) $top_project['progress_percent']
    ) {
        $top_project = $project;
    }
}


// =====================================
// STATISTIK TODO HARI INI
// =====================================

$today_todos = $db->getWhere('daily_todos', [
    'user_id' => $user_id,
    'task_date' => $today
]);

$total_tasks = count($today_todos);

$completed_tasks = 0;

foreach ($today_todos as $todo) {
    if ((int) $todo['is_completed'] === 1) {
        $completed_tasks++;
    }
}

$pending_tasks = $total_tasks - $completed_tasks;

$daily_progress = $total_tasks > 0
    ? round(($completed_tasks / $total_tasks) * 100)
    : 0;


// =====================================
// SELURUH DATA TODO
// =====================================

$all_todos = $db->getWhere('daily_todos', [
    'user_id' => $user_id
]);


// =====================================
// GRAFIK PRODUKTIVITAS 7 HARI
// =====================================

$chart_labels = [];
$chart_data = [];

for ($i = 6; $i >= 0; $i--) {

    $date = date('Y-m-d', strtotime("-$i days"));

    $chart_labels[] = date('d M', strtotime($date));

    $completed_count = 0;

    foreach ($all_todos as $todo) {

        if (
            (int) $todo['is_completed'] === 1 &&
            !empty($todo['completed_at']) &&
            date('Y-m-d', strtotime($todo['completed_at'])) === $date
        ) {
            $completed_count++;
        }
    }

    $chart_data[] = $completed_count;
}


// =====================================
// TOTAL TUGAS SELESAI
// =====================================

$total_completed_all = 0;

foreach ($all_todos as $todo) {

    if ((int) $todo['is_completed'] === 1) {
        $total_completed_all++;
    }
}


// =====================================
// AKTIVITAS TERBARU
// =====================================

$recent_activities = [];

foreach ($all_todos as $todo) {

    if (
        (int) $todo['is_completed'] === 1 &&
        !empty($todo['completed_at'])
    ) {
        $recent_activities[] = $todo;
    }
}

usort($recent_activities, function ($a, $b) {

    return strtotime($b['completed_at'])
        <=> strtotime($a['completed_at']);

});

$recent_activities = array_slice($recent_activities, 0, 5);


// =====================================
// PERSENTASE PROJECT
// =====================================

$project_progress = [];

foreach ($projects as $project) {

    $project_progress[] = [
        'name' => $project['project_name'],
        'progress' => (float) $project['progress_percent']
    ];
}

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | Habit Tracker</title>
    <!-- AdminLTE CSS -->
    <link rel="stylesheet" href="../assets/css/adminlte.css">

    <!-- Bootstrap Icons -->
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


    <!-- Sidebar -->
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
                        <a href="dashboard.php" class="nav-link active">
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

                </ul>

            </nav>

        </div>

    </aside>
    <!-- End Sidebar -->


    <!-- Main Content -->
    <main class="app-main">

        <div class="app-content">

            <div class="container-fluid py-4">

                <!-- HEADER DASHBOARD -->
                <div class="d-flex justify-content-between align-items-center mb-4">

                    <div>
                        <h3>Dashboard</h3>
                        <p>Selamat datang di Habit Tracker</p>
                    </div>

                </div>

                <!-- KARTU STATISTIK -->
                     <div class="row">

                        <div class="col-lg-3 col-6">

                            <div class="small-box text-bg-primary">

                                <div class="inner">

                                    <h3><?= $total_projects ?></h3>

                                    <p>Total Projects</p>

                                </div>

                                <i class="small-box-icon bi bi-folder"></i>

                            </div>

                        </div>


                        <div class="col-lg-3 col-6">

                            <div class="small-box text-bg-success">

                                <div class="inner">

                                    <h3><?= $completed_projects ?></h3>

                                    <p>Completed Projects</p>

                                </div>

                                <i class="small-box-icon bi bi-check-circle"></i>

                            </div>

                        </div>


                        <div class="col-lg-3 col-6">

                            <div class="small-box text-bg-warning">

                                <div class="inner">

                                    <h3><?= $total_tasks ?></h3>

                                    <p>Today's Tasks</p>

                                </div>

                                <i class="small-box-icon bi bi-list-task"></i>

                            </div>

                        </div>


                        <div class="col-lg-3 col-6">

                            <div class="small-box text-bg-info">

                                <div class="inner">

                                    <h3><?= $total_completed_all ?></h3>

                                    <p>Total Completed Tasks</p>

                                </div>

                                <i class="small-box-icon bi bi-trophy"></i>

                            </div>

                        </div>

                    </div>

                </div>

                <!-- GRAFIK PRODUKTIVITAS DI BAWAHNYA -->
                <div class="row">


                    <div class="col-lg-8">

                        <div class="card">

                            <div class="card-header">

                                <h5 class="card-title fw-bold">
                                    Productivity Overview
                                </h5>

                            </div>

                            <div class="card-body">

                                <canvas id="productivityChart"
                                    style="min-height: 300px;">
                                </canvas>

                            </div>

                        </div>

                    </div>


                    <!-- DAILY PROGRESS -->
                    <div class="col-lg-4">

                        <div class="card">

                            <div class="card-header">

                                <h5 class="card-title fw-bold">
                                    Today's Progress
                                </h5>

                            </div>

                            <div class="card-body">

                                <h2 class="fw-bold text-success">
                                    <?= $daily_progress ?>%
                                </h2>

                                <p class="text-secondary">
                                    Penyelesaian tugas hari ini
                                </p>

                                <div class="progress mb-3"
                                    style="height: 12px;">

                                    <div class="progress-bar bg-success"
                                        style="width: <?= $daily_progress ?>%">
                                    </div>

                                </div>

                                <div class="d-flex justify-content-between">

                                    <span>Completed</span>

                                    <strong>
                                        <?= $completed_tasks ?>
                                    </strong>

                                </div>

                                <div class="d-flex justify-content-between">
                                    <span>Pending</span>
                                    <strong>
                                        <?= $pending_tasks ?>
                                    </strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Project dengan progress tertinggi  -->

                <div class="row">

                    <div class="col-lg-6">

                        <div class="card">

                            <div class="card-header">

                                <h5 class="card-title fw-bold">
                                    Best Performing Project
                                </h5>

                            </div>

                            <div class="card-body">

                                <?php if ($top_project): ?>

                                    <h5 class="fw-bold">

                                        <?= e($top_project['project_name']) ?>

                                    </h5>

                                    <h2 class="text-primary fw-bold">

                                        <?= number_format(
                                            (float) $top_project['progress_percent'],
                                            1
                                        ) ?>%

                                    </h2>

                                    <div class="progress mb-3"
                                        style="height: 12px;">

                                        <div class="progress-bar"
                                            style="width: <?= min(100, max(0, (float) $top_project['progress_percent'])) ?>%">
                                        </div>

                                    </div>

                                    <p class="text-secondary mb-0">

                                        <?= (int) $top_project['completed_tasks'] ?>
                                        dari
                                        <?= (int) $top_project['target_tasks'] ?>
                                        target tugas selesai.

                                    </p>

                                <?php else: ?>

                                    <p class="text-secondary mb-0">
                                        Belum ada project.
                                    </p>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>


                    <!-- PROJECT LIST -->
                    <div class="col-lg-6">

                        <div class="card">

                            <div class="card-header">

                                <h5 class="card-title fw-bold">
                                    Project Progress
                                </h5>

                            </div>

                            <div class="card-body">

                                <?php if (empty($project_progress)): ?>

                                    <p class="text-secondary">
                                        Belum ada project.
                                    </p>

                                <?php else: ?>

                                    <?php foreach ($project_progress as $project): ?>

                                        <div class="mb-3">

                                            <div class="d-flex justify-content-between mb-1">

                                                <span>
                                                    <?= e($project['name']) ?>
                                                </span>

                                                <strong>
                                                    <?= number_format($project['progress'], 1) ?>%
                                                </strong>

                                            </div>

                                            <div class="progress"
                                                style="height: 8px;">
                                                <div class="progress-bar bg-success"
                                                    style="width: <?= min(100, max(0, $project['progress'])) ?>%">
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title fw-bold">
                            Recent Activities
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_activities)): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-clock-history fs-1 text-secondary"></i>
                                <p class="text-secondary mt-2">
                                    Belum ada aktivitas penyelesaian tugas.
                                </p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recent_activities as $activity): ?>
                                <div class="d-flex align-items-center border-bottom py-3">
                                    <div class="me-3">
                                        <span class="badge text-bg-success p-2">
                                            <i class="bi bi-check-lg"></i>
                                        </span>
                                    </div>
                                    <div class="flex-grow-1">
                                        <strong>
                                            <?= e($activity['task_title']) ?>
                                        </strong>
                                        <div class="text-secondary small">
                                            Tugas berhasil diselesaikan.
                                        </div>
                                    </div>
                                    <div class="text-secondary small">
                                        <?= date(
                                            'd M Y H:i',
                                            strtotime($activity['completed_at'])
                                        ) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer">
                        <a href="history.php" class="btn btn-sm btn-outline-primary">
                            Lihat Semua History
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <!-- End Main Content -->
     
    <!-- Footer -->
    <footer class="app-footer">
        <strong>
            Habit Tracker
        </strong>
        <span class="float-end">
            Stay Consistent, Build Better Habits.
        </span>
    </footer>
</div>

<!-- AdminLTE JS -->
<script src="../assets/js/adminlte.js"></script>
</body>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const chartLabels = <?= json_encode($chart_labels) ?>;
const chartData = <?= json_encode($chart_data) ?>;
const chartCanvas = document.getElementById('productivityChart');
new Chart(chartCanvas, {

    type: 'line',
    data: {
        labels: chartLabels,
        datasets: [{
            label: 'Tugas Selesai',
            data: chartData,
            borderWidth: 3,
            tension: 0.4,
            fill: true,
            backgroundColor: 'rgba(13, 110, 253, 0.10)',
            borderColor: 'rgb(13, 110, 253)',
            pointRadius: 5
        }]

    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            }
        }
    }
});
</script>
</html>