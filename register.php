<?php
require_once 'config.php';

// CSRF Protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!empty($_SESSION['user_id'])) {
  header('Location: user/dashboard.php');
  exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validasi CSRF
    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        die('Permintaan tidak valid. Silakan muat ulang halaman.');
    }

    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    // Validasi input
    if ($name === '' || $email === '' || $pass === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (strlen($name) > 100) {
        $error = 'Nama maksimal 100 karakter.';
    } elseif (strlen($email) > 100) {
        $error = 'Email maksimal 100 karakter.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($pass) < 8) {
        $error = 'Password minimal 8 karakter.';
    } elseif ($db->countWhere('users', ['email' => $email]) > 0) {
        $error = 'Email sudah terdaftar.';
    } else {

        try {

            $ok = $db->insert('users', [
                'name' => $name,
                'email' => $email,
                'password' => password_hash($pass, PASSWORD_DEFAULT)
            ]);

            if ($ok) {
                unset($_SESSION['csrf_token']);

                header('Location: index.php?registered=1');
                exit;
            }

        } catch (PDOException $e) {
            error_log($e->getMessage());
        }

        $error = 'Registrasi gagal, coba lagi.';
    }
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <title>Habits Tracker | Register</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.3.0/index.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/styles/overlayscrollbars.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" />
    <link rel="stylesheet" href="assets/css/adminlte.css" />
  </head>
  <body class="register-page bg-body-secondary">
    <main class="register-box">
      <h1 class="register-logo"><a href="index.php"><b>Habits</b> Tracker</a></h1>
      <div class="card">
        <div class="card-body register-card-body">
          <p class="register-box-msg">Daftar akun baru</p>

          <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
          <?php endif; ?>

          <form action="register.php" method="post">

           <input type="hidden"
                  name="csrf_token"
                  value="<?= e($_SESSION['csrf_token']) ?>">
            <div class="input-group mb-3">
              <input name="name" type="text" class="form-control" placeholder="Nama lengkap"
                     value="<?= e($_POST['name'] ?? '') ?>" required />
              <div class="input-group-text"><span class="bi bi-person"></span></div>
            </div>
            <div class="input-group mb-3">
              <input name="email" type="email" class="form-control" placeholder="Email"
                     value="<?= e($_POST['email'] ?? '') ?>" required />
              <div class="input-group-text"><span class="bi bi-envelope"></span></div>
            </div>
            <div class="input-group mb-3">
              <input name="password" type="password" class="form-control"
                     placeholder="Password (min. 8 karakter)" minlength="8" required />
              <div class="input-group-text"><span class="bi bi-lock-fill"></span></div>
            </div>
            <div class="d-grid gap-2">
              <button type="submit" class="btn btn-primary">Daftar</button>
            </div>
          </form>

          <p class="mb-0 mt-3">
            <a href="index.php" class="text-center">Saya sudah punya akun</a>
          </p>
        </div>
      </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js"></script>
    <script src="assets/js/adminlte.js"></script>
  </body>
</html>