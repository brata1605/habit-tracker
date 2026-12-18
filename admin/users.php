<?php
require_once '../config.php';
require_admin();

// =====================================
// INFORMASI ADMIN YANG LOGIN
// =====================================

$user_id = (int) $_SESSION['user_id'];

$current_user = $db->get('users', [
    'id' => $user_id
]);

$user_name = $current_user['name'] ?? 'Admin';

// Ambil foto profil admin
$profile_photo = !empty($current_user['profile_photo'])
    ? '../uploads/profiles/' . rawurlencode(basename($current_user['profile_photo']))
    : '../assets/img/default-profile.png';


// =====================================
// AMBIL DATA SELURUH USER
// =====================================

$users = $db->getWhere('users', [
    'role' => 'user'
]);

?>


<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Users Management | Habit Tracker</title>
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
                        Halo, <?= e($user_name) ?>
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

                        <a href="index.php" class="nav-link">

                            <i class="nav-icon bi bi-speedometer2"></i>

                            <p>Dashboard</p>

                        </a>

                    </li>


                    <li class="nav-item">

                        <a href="users.php" class="nav-link active">

                            <i class="nav-icon bi bi-people"></i>

                            <p>Users Management</p>

                        </a>

                    </li>

                    <li class="nav-item">

                        <a href="profile_admin.php" class="nav-link active">

                            <i class="nav-icon bi bi-people"></i>

                            <p>Profil Admin</p>

                        </a>

                    </li>

                </ul>

            </nav>

        </div>

    </aside>


    <main class="app-main">

        <div class="app-content">

            <div class="container-fluid py-4">

                <div class="mb-4">

                    <h3 class="fw-bold">
                        Users Management
                    </h3>

                    <p class="text-secondary">
                        Daftar seluruh pengguna Habit Tracker.
                    </p>

                </div>


                <div class="card">

                    <div class="card-header">

                        <h5 class="card-title fw-bold">
                            Registered Users
                        </h5>

                    </div>


                    <div class="card-body table-responsive">

                        <?php if (empty($users)): ?>

                            <div class="text-center py-5">

                                <i class="bi bi-people fs-1 text-secondary"></i>

                                <h5 class="mt-3">
                                    Belum Ada Pengguna
                                </h5>

                            </div>

                        <?php else: ?>

                            <table class="table table-bordered table-hover align-middle">

                                <thead class="table-light">

                                    <tr>

                                        <th>No</th>

                                        <th>Nama</th>

                                        <th>Email</th>

                                        <th>Tanggal Bergabung</th>

                                        <th>Role</th>

                                    </tr>

                                </thead>


                                <tbody>

                                    <?php $no = 1; ?>

                                    <?php foreach ($users as $user): ?>

                                        <tr>

                                            <td>
                                                <?= $no++ ?>
                                            </td>

                                            <td>
                                                <?= e($user['name']) ?>
                                            </td>

                                            <td>
                                                <?= e($user['email']) ?>
                                            </td>

                                            <td>
                                                <?= e(date(
                                                    'd-m-Y',
                                                    strtotime($user['created_at'])
                                                )) ?>
                                            </td>

                                            <td>

                                                <span class="badge text-bg-primary">
                                                    <?= e($user['role']) ?>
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