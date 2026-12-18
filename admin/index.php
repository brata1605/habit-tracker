<?php
require_once '../config.php';
require_admin();

// =====================================
// INFORMASI PROFIL ADMIN
// =====================================

$admin_id = (int) $_SESSION['user_id'];

$current_admin = $db->get('users', [
    'id' => $admin_id
]);

$admin_name = $current_admin['name'] ?? 'Administrator';

$profile_photo = !empty($current_admin['profile_photo'])
    ? '../uploads/profiles/' . rawurlencode(basename($current_admin['profile_photo']))
    : '../assets/img/default-profile.png';

// =====================================
// STATISTIK PENGGUNA
// =====================================

$users = $db->getWhere('users', [
    'role' => 'user'
]);

$total_users = count($users);


// =====================================
// STATISTIK ADMIN
// =====================================

$admins = $db->getWhere('users', [
    'role' => 'admin'
]);

$total_admins = count($admins);


// =====================================
// STATISTIK PROJECT
// =====================================

$projects = $db->show('projects');

$total_projects = count($projects);


// =====================================
// STATISTIK TODO
// =====================================

$todos = $db->show('daily_todos');

$total_todos = count($todos);

$completed_todos = 0;

foreach ($todos as $todo) {

    if ((int) $todo['is_completed'] === 1) {
        $completed_todos++;
    }
}

$pending_todos = $total_todos - $completed_todos;

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Admin Dashboard | Habit Tracker</title>

    <link rel="stylesheet" href="../assets/css/adminlte.css">

    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

</head>

<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">

<div class="app-wrapper">
    <nav class="app-header navbar navbar-expand bg-body">
        <div class="container-fluid">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <span class="nav-link fw-bold">
                        Habit Tracker Admin
                    </span>
                </li>
            </ul>

            <ul class="navbar-nav ms-auto">

                <li class="nav-item">
                    <span class="nav-link">
                        Halo, <?= e($admin_name) ?>
                    </span>
                </li>

            </ul>
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a href="profile_admin.php"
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

    <!-- SIDEBAR -->
    <aside class="app-sidebar bg-dark shadow">

        <!-- BRAND -->
        <div class="sidebar-brand">
            <a href="index.php"
                class="brand-link text-decoration-none d-flex align-items-center">

                <img src="../assets/img/HabitsTraker (1).png"
                    alt="Habit Tracker Logo"
                    style="width: 150px; height: 150px; object-fit: contain; margin-right: 20px;">

            </a>
        </div>

        <!-- MENU SIDEBAR -->
        <div class="sidebar-wrapper">

            <nav class="mt-2">

                <ul class="nav sidebar-menu flex-column">

                    <li class="nav-item">
                        <a href="index.php" class="nav-link active">
                            <i class="nav-icon bi bi-speedometer2"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="users.php" class="nav-link">
                            <i class="nav-icon bi bi-people"></i>
                            <p>Users Management</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="profile_admin.php" class="nav-link">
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
                        Admin Dashboard
                    </h3>

                    <p class="text-secondary">
                        Pantau aktivitas dan perkembangan aplikasi Habit Tracker.
                    </p>

                </div>


                <!-- STATISTIK -->
                <div class="row">

                    <div class="col-lg-3 col-6">

                        <div class="small-box text-bg-primary">

                            <div class="inner">

                                <h3><?= $total_users ?></h3>

                                <p>Total Users</p>

                            </div>

                            <i class="small-box-icon bi bi-people"></i>

                        </div>

                    </div>


                    <div class="col-lg-3 col-6">

                        <div class="small-box text-bg-success">

                            <div class="inner">

                                <h3><?= $total_projects ?></h3>

                                <p>Total Projects</p>

                            </div>

                            <i class="small-box-icon bi bi-folder"></i>

                        </div>

                    </div>


                    <div class="col-lg-3 col-6">

                        <div class="small-box text-bg-warning">

                            <div class="inner">

                                <h3><?= $total_todos ?></h3>

                                <p>Total Tasks</p>

                            </div>

                            <i class="small-box-icon bi bi-list-task"></i>

                        </div>

                    </div>


                    <div class="col-lg-3 col-6">

                        <div class="small-box text-bg-info">

                            <div class="inner">

                                <h3><?= $completed_todos ?></h3>

                                <p>Completed Tasks</p>

                            </div>

                            <i class="small-box-icon bi bi-check-circle"></i>

                        </div>

                    </div>

                </div>


                <!-- RINGKASAN -->
                <div class="row">

                    <div class="col-lg-6">

                        <div class="card">

                            <div class="card-header">

                                <h5 class="card-title fw-bold">
                                    User Statistics
                                </h5>

                            </div>

                            <div class="card-body">

                                <h2 class="fw-bold text-primary">
                                    <?= $total_users ?>
                                </h2>

                                <p class="text-secondary">
                                    Total pengguna terdaftar.
                                </p>

                                <h2 class="fw-bold text-success">
                                    <?= $total_admins ?>
                                </h2>

                                <p class="text-secondary mb-0">
                                    Total administrator.
                                </p>

                            </div>

                        </div>

                    </div>


                    <div class="col-lg-6">

                        <div class="card">

                            <div class="card-header">

                                <h5 class="card-title fw-bold">
                                    Task Statistics
                                </h5>

                            </div>

                            <div class="card-body">

                                <div class="d-flex justify-content-between mb-2">

                                    <span>Completed</span>

                                    <strong>
                                        <?= $completed_todos ?>
                                    </strong>

                                </div>

                                <div class="d-flex justify-content-between mb-2">

                                    <span>Pending</span>

                                    <strong>
                                        <?= $pending_todos ?>
                                    </strong>

                                </div>

                                <?php

                                $task_progress = $total_todos > 0
                                    ? round(($completed_todos / $total_todos) * 100)
                                    : 0;

                                ?>

                                <div class="progress" style="height: 15px;">

                                    <div class="progress-bar bg-success"
                                        style="width: <?= $task_progress ?>%;">

                                        <?= $task_progress ?>%

                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>


                <!-- QUICK ACCESS -->
                <div class="card">

                    <div class="card-header">

                        <h5 class="card-title fw-bold">
                            Quick Access
                        </h5>

                    </div>

                    <div class="card-body">

                        <a href="users.php" class="btn btn-primary">

                            <i class="bi bi-people"></i>

                            Manage Users

                        </a>

                        <a href="profile_admin.php" class="btn btn-outline-primary">

                            <i class="bi bi-person-circle"></i>

                            Profile Settings

                        </a>

                    </div>
                    

                </div>

            </div>

        </div>

    </main>


    <!-- FOOTER -->
    <footer class="app-footer">

        <strong>Habit Tracker Admin</strong>

        <span class="float-end">
            Administration Panel
        </span>

    </footer>

</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

<script src="../assets/js/adminlte.js"></script>

</body>

</html>