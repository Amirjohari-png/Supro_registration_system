<?php
session_start();

$message = '';
$messageType = 'info';
$activeTab = 'login';
$selectedRole = $_POST['role'] ?? 'student';

// Connect to the 'supro' database
$conn = mysqli_connect('localhost', 'root', '', 'supro');
if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}
mysqli_set_charset($conn, 'utf8mb4');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';
    $name = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($action === 'login') {
        $activeTab = 'login';
        $role = ($_POST['role'] ?? 'student') === 'admin' ? 'admin' : 'student';
        $selectedRole = $role;

        if ($name === '' || $password === '') {
            $message = 'Please select a role and enter both name and password.';
            $messageType = 'danger';
        } else {
            // Verify against 'admins' for Admin, or 'users' for Student
            $table = ($role === 'admin') ? 'admins' : 'users';

            $stmt = mysqli_prepare($conn, "SELECT id, name, password FROM `$table` WHERE name = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, 's', $name);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $account = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if ($account && $password === $account['password']) {
                $_SESSION['user_id'] = $account['id'];
                $_SESSION['username'] = $account['name'];
                $_SESSION['role'] = $role;

                header('Location: ' . ($role === 'admin' ? 'admin.html' : 'profil.html'));
                exit;
            } else {
                $message = 'Invalid ' . htmlspecialchars($role, ENT_QUOTES, 'UTF-8') . ' name or password.';
                $messageType = 'danger';
            }
        }
    } elseif ($action === 'register') {
        $activeTab = 'signin';
        $noMatrik = trim($_POST['no_matrik'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($noMatrik === '' || $name === '' || $email === '' || $password === '' || $confirmPassword === '') {
            $message = 'Please complete all student registration fields.';
            $messageType = 'danger';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Please enter a valid email address.';
            $messageType = 'danger';
        } elseif ($password !== $confirmPassword) {
            $message = 'Passwords do not match. Please try again.';
            $messageType = 'danger';
        } else {
            // Check if name, email, or no_matrik already exists in 'users'
            $checkStmt = mysqli_prepare($conn, "SELECT id FROM users WHERE name = ? OR email = ? OR no_matrik = ? LIMIT 1");
            mysqli_stmt_bind_param($checkStmt, 'sss', $name, $email, $noMatrik);
            mysqli_stmt_execute($checkStmt);
            mysqli_stmt_store_result($checkStmt);
            $exists = mysqli_stmt_num_rows($checkStmt) > 0;
            mysqli_stmt_close($checkStmt);

            if ($exists) {
                $message = 'That student name, email, or matric number is already registered.';
                $messageType = 'warning';
            } else {
                // Insert student account into 'users' including 'email'
                $insertStmt = mysqli_prepare($conn, "INSERT INTO users (no_matrik, name, email, password) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($insertStmt, 'ssss', $noMatrik, $name, $email, $password);

                if (mysqli_stmt_execute($insertStmt)) {
                    $message = 'Student account registered for <strong>' .
                               htmlspecialchars($name, ENT_QUOTES, 'UTF-8') .
                               '</strong> (' . htmlspecialchars($noMatrik, ENT_QUOTES, 'UTF-8') .
                               ' — ' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') .
                               '). You can now log in as a Student.';
                    $messageType = 'success';
                    $selectedRole = 'student';
                    $activeTab = 'login';
                } else {
                    $message = 'Registration failed. Please try again.';
                    $messageType = 'danger';
                }
                mysqli_stmt_close($insertStmt);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SUPRO Portal — Sign In & Register</title>

  <!-- Bootstrap 5 CSS & Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">

  <nav class="navbar navbar-expand-lg navbar-dark w-100">
    <div class="container-fluid">
      <a class="navbar-brand" href="index.html">
        <img src="logo.png" alt="Home" width="80" height="80">
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarTogglerDemo01" aria-controls="navbarTogglerDemo01" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarTogglerDemo01">
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
          <li class="nav-item"><a class="nav-link" href="index.html">Home</a></li>
          <li class="nav-item"><a class="nav-link" href="ranking.php">Ranking</a></li>
          <li class="nav-item"><a class="nav-link" href="schedule.html">Schedule</a></li>
          <li class="nav-item"><a class="nav-link" href="upcoming.html">Upcoming Match</a></li>
          <li class="nav-item"><a class="nav-link" href="participant.html">Participant</a></li>
        </ul>
      </div>
    </div>
  </nav>

  <div class="auth-main">
    <div class="auth-wrapper">
      <div class="auth-card">

        <div class="brand-header">
          <img
            src="logo.jpg"
            alt="SUPRO Logo"
            class="brand-logo"
            onerror="this.src='logo.png'"
          >
          <h1 class="brand-title">SUPRO Championship</h1>
          <p class="brand-subtitle">Student registration &amp; role-based portal login</p>
        </div>

        <?php if ($message !== ''): ?>
          <div class="alert alert-<?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8') ?> py-2 px-3 mb-3" role="alert">
            <?= $message ?>
          </div>
        <?php endif; ?>

        <div class="auth-tabs" role="tablist">
          <button
            type="button"
            id="tab-login"
            class="auth-tab-btn <?= $activeTab === 'login' ? 'active' : '' ?>"
            onclick="switchAuthTab('login')"
          >
            Login
          </button>
          <button
            type="button"
            id="tab-signin"
            class="auth-tab-btn <?= $activeTab === 'signin' ? 'active' : '' ?>"
            onclick="switchAuthTab('signin')"
          >
            Student Sign In
          </button>
        </div>

        <!-- LOGIN FORM (Student or Admin) -->
        <form
          id="form-login"
          action=""
          method="POST"
          style="display: <?= $activeTab === 'login' ? 'block' : 'none' ?>;"
        >
          <input type="hidden" name="action" value="login">

          <div class="mb-3">
            <label for="login-role" class="form-label">Login As</label>
            <div class="input-wrap">
              <i class="bi bi-person-badge input-icon-left"></i>
              <select
                id="login-role"
                name="role"
                class="form-select purple-input"
                style="padding-left: 40px;"
                required
              >
                <option value="student" <?= $selectedRole === 'student' ? 'selected' : '' ?>>Student</option>
                <option value="admin" <?= $selectedRole === 'admin' ? 'selected' : '' ?>>Admin</option>
              </select>
            </div>
          </div>

          <div class="mb-3">
            <label for="login-username" class="form-label">Name</label>
            <div class="input-wrap">
              <i class="bi bi-person input-icon-left"></i>
              <input
                type="text"
                id="login-username"
                name="username"
                class="form-control purple-input no-toggle"
                placeholder="Enter your name"
                required
              >
            </div>
          </div>

          <div class="mb-4">
            <label for="login-password" class="form-label">Password</label>
            <div class="input-wrap">
              <i class="bi bi-lock input-icon-left"></i>
              <input
                type="password"
                id="login-password"
                name="password"
                class="form-control purple-input"
                placeholder="Enter your password"
                required
              >
              <button
                type="button"
                class="toggle-pass-btn"
                aria-label="Toggle password visibility"
                onclick="togglePass('login-password', 'login-eye')"
              >
                <i class="bi bi-eye" id="login-eye"></i>
              </button>
            </div>
          </div>

          <button type="submit" class="btn btn-purple-primary">Login</button>
        </form>

        <!-- STUDENT-ONLY SIGN IN / REGISTER FORM -->
        <form
          id="form-signin"
          action=""
          method="POST"
          style="display: <?= $activeTab === 'signin' ? 'block' : 'none' ?>;"
        >
          <input type="hidden" name="action" value="register">

          <div class="mb-3">
            <span class="badge rounded-pill text-bg-light border mb-2">Student Account Only</span>
            <label for="reg-no-matrik" class="form-label d-block">Matric No</label>
            <div class="input-wrap">
              <i class="bi bi-card-text input-icon-left"></i>
              <input
                type="text"
                id="reg-no-matrik"
                name="no_matrik"
                class="form-control purple-input no-toggle"
                placeholder="Enter student matric number"
                required
              >
            </div>
          </div>

          <div class="mb-3">
            <label for="reg-username" class="form-label">Student Name</label>
            <div class="input-wrap">
              <i class="bi bi-person input-icon-left"></i>
              <input
                type="text"
                id="reg-username"
                name="username"
                class="form-control purple-input no-toggle"
                placeholder="Enter student name"
                required
              >
            </div>
          </div>

          <div class="mb-3">
            <label for="reg-email" class="form-label">Student Email</label>
            <div class="input-wrap">
              <i class="bi bi-envelope input-icon-left"></i>
              <input
                type="email"
                id="reg-email"
                name="email"
                class="form-control purple-input no-toggle"
                placeholder="Enter student email"
                required
              >
            </div>
          </div>

          <div class="mb-3">
            <label for="reg-password" class="form-label">Password</label>
            <div class="input-wrap">
              <i class="bi bi-lock input-icon-left"></i>
              <input
                type="password"
                id="reg-password"
                name="password"
                class="form-control purple-input"
                placeholder="Create a password"
                required
              >
              <button
                type="button"
                class="toggle-pass-btn"
                aria-label="Toggle password visibility"
                onclick="togglePass('reg-password', 'reg-eye')"
              >
                <i class="bi bi-eye" id="reg-eye"></i>
              </button>
            </div>
          </div>

          <div class="mb-4">
            <label for="reg-confirm" class="form-label">Re-enter Password</label>
            <div class="input-wrap">
              <i class="bi bi-shield-lock input-icon-left"></i>
              <input
                type="password"
                id="reg-confirm"
                name="confirm_password"
                class="form-control purple-input"
                placeholder="Re-enter your password"
                required
              >
              <button
                type="button"
                class="toggle-pass-btn"
                aria-label="Toggle confirm password visibility"
                onclick="togglePass('reg-confirm', 'reg-confirm-eye')"
              >
                <i class="bi bi-eye" id="reg-confirm-eye"></i>
              </button>
            </div>
          </div>

          <button type="submit" class="btn btn-purple-primary">Register Student</button>
        </form>

      </div>
    </div>
  </div>

  <script>
    function switchAuthTab(tab) {
      const isLogin = tab === 'login';
      document.getElementById('form-login').style.display = isLogin ? 'block' : 'none';
      document.getElementById('form-signin').style.display = isLogin ? 'none' : 'block';
      document.getElementById('tab-login').classList.toggle('active', isLogin);
      document.getElementById('tab-signin').classList.toggle('active', !isLogin);
    }

    function togglePass(inputId, iconId) {
      const input = document.getElementById(inputId);
      const icon = document.getElementById(iconId);
      const isHidden = input.type === 'password';

      input.type = isHidden ? 'text' : 'password';
      icon.classList.toggle('bi-eye', !isHidden);
      icon.classList.toggle('bi-eye-slash', isHidden);
    }
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
