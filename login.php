<?php
/**
 * SkillPath AI — Unified Student & Admin Login
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$existingUser = current_user();
if ($existingUser) {
    redirect_to($existingUser['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php');
}

if (isset($_GET['logged_out']) && $_GET['logged_out'] === '1' && empty($_SESSION['flash'])) {
    set_flash('success', 'You have been securely logged out.');
}

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email    = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($password === '') {
        $errors[] = 'Please enter your password.';
    }

    if (empty($errors)) {
        $pdo  = get_pdo();
        $stmt = $pdo->prepare('SELECT id, full_name, email, password_hash, role, status FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errors[] = 'Invalid email or password. Please verify your credentials.';
        } elseif ($user['status'] !== 'active') {
            $errors[] = 'This account is currently inactive. Please contact the administrator.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['role']    = $user['role'];

            set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
            redirect_to($user['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php');
        }
    }
}

render_public_header('Login', 'login');
?>

<section class="auth-section">
  <div class="container auth-grid">
    <div class="auth-card">
      <h1>Sign In to SkillPath AI</h1>
      <p class="text-muted">Access your personalized dashboard, assessments, or admin workspace.</p>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error" role="alert">
          <span class="alert-icon" aria-hidden="true">✕</span>
          <div>
            <?php foreach ($errors as $err): ?>
              <div><?= e($err) ?></div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <form method="POST" action="<?= e(app_url('login.php')) ?>" class="form-stack">
        <?= csrf_field() ?>

        <div class="field">
          <label for="email">Email Address</label>
          <span id="login-email-hint" class="field-hint">Enter the email registered with your account.</span>
          <input
            type="email"
            id="email"
            name="email"
            value="<?= e($email) ?>"
            required
            autocomplete="username"
            spellcheck="false"
            aria-describedby="login-email-hint"
            placeholder="you@example.com">
        </div>

        <div class="field">
          <label for="password">Password</label>
          <span id="login-pass-hint" class="field-hint">Minimum 6 characters.</span>
          <input
            type="password"
            id="password"
            name="password"
            required
            autocomplete="current-password"
            aria-describedby="login-pass-hint">
        </div>

        <button type="submit" class="btn btn-primary">Sign In</button>
      </form>

      <p class="mt-2 text-muted">
        New student? <a href="<?= e(app_url('register.php')) ?>">Create a free account</a>
      </p>
    </div>

    <aside class="demo-box" aria-label="Demo test accounts">
      <h2>Demo Test Credentials</h2>
      <p class="text-muted">Use these seeded accounts after importing <code>database/skillpath_ai.sql</code>.</p>

      <div class="demo-item">
        <span class="badge badge-teal mb-1">Student (Populated Data)</span>
        <div><strong>Email:</strong> <code>aarav@student.edu</code></div>
        <div><strong>Password:</strong> <code>Student@123</code></div>
      </div>

      <div class="demo-item">
        <span class="badge badge-purple mb-1">Student (Starter Profile)</span>
        <div><strong>Email:</strong> <code>priya@student.edu</code></div>
        <div><strong>Password:</strong> <code>Student@123</code></div>
      </div>

      <div class="demo-item">
        <span class="badge badge-pink mb-1">Administrator</span>
        <div><strong>Email:</strong> <code>admin@skillpath.ai</code></div>
        <div><strong>Password:</strong> <code>Admin@123</code></div>
      </div>
    </aside>
  </div>
</section>

<?php
render_public_footer();
