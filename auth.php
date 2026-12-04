<?php
$message = '';
$messageType = 'info';
$activeTab = 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($action === 'login') {
        $activeTab = 'login';
        if ($username === '' || $password === '') {
            $message = 'Please enter both username and password.';
            $messageType = 'danger';
        } else {
            // Replace with your database authentication & password_verify() logic
            $message = 'Login request received for <strong>' . htmlspecialchars($username, ENT_QUOTES, 'UTF-8') . '</strong>.';
            $messageType = 'success';
        }
    } elseif ($action === 'register') {
        $activeTab = 'signin';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($username === '' || $password === '' || $confirmPassword === '') {
            $message = 'Please complete all registration fields.';
            $messageType = 'danger';
        } elseif ($password !== $confirmPassword) {
            $message = 'Passwords do not match. Please try again.';
            $messageType = 'danger';
        } else {
            // Replace with your database insert & password_hash() logic
            $message = 'Account registration received for <strong>' . htmlspecialchars($username, ENT_QUOTES, 'UTF-8') . '</strong>.';
            $messageType = 'success';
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
          <li class="nav-item"><a class="nav-link" href="ranking.html">Ranking</a></li>
          <li class="nav-item"><a class="nav-link" href="schedule.html">Schedule</a></li>
          <li class="nav-item"><a class="nav-link" href="upcoming.html">Upcoming Match</a></li>
          <li class="nav-item"><a class="nav-link" href="participant.html">Participant</a></li>
        </ul>
        
      </div>
    </div>
  </nav>

  <!-- EXISTING AUTH CONTENT WRAPPED FOR CENTERING -->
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
          <p class="brand-subtitle">Access your account or register a new profile</p>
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
            Sign In / Register
          </button>
        </div>

        <!-- LOGIN FORM -->
        <form
          id="form-login"
          action=""
          method="POST"
          style="display: <?= $activeTab === 'login' ? 'block' : 'none' ?>;"
        >
          <input type="hidden" name="action" value="login">

          <div class="mb-3">
            <label for="login-username" class="form-label">Username</label>
            <div class="input-wrap">
              <i class="bi bi-person input-icon-left"></i>
              <input
                type="text"
                id="login-username"
                name="username"
                class="form-control purple-input no-toggle"
                placeholder="Enter your username"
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

          <div class="divider"><span>or</span></div>

          <a href="#" class="btn-google-outline">
            <i class="bi bi-google"></i>
            <span>Login with Google</span>
          </a>
        </form>

        <!-- SIGN IN / REGISTER FORM -->
        <form
          id="form-signin"
          action=""
          method="POST"
          style="display: <?= $activeTab === 'signin' ? 'block' : 'none' ?>;"
        >
          <input type="hidden" name="action" value="register">

          <div class="mb-3">
            <label for="reg-username" class="form-label">Username</label>
            <div class="input-wrap">
              <i class="bi bi-person input-icon-left"></i>
              <input
                type="text"
                id="reg-username"
                name="username"
                class="form-control purple-input no-toggle"
                placeholder="Choose a username"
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

          <button type="submit" class="btn btn-purple-primary">Register</button>

          <div class="divider"><span>or</span></div>

          <a href="#" class="btn-google-outline">
            <i class="bi bi-google"></i>
            <span>Sign in with Google</span>
          </a>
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