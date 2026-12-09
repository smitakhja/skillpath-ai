<?php
/**
 * SkillPath AI — Student Registration
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$existingUser = current_user();
if ($existingUser) {
    redirect_to($existingUser['role'] === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php');
}

$errors   = [];
$fullName = '';
$email    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email    = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($fullName === '' || mb_strlen($fullName) < 2) {
        $errors[] = 'Please enter your full name (at least 2 characters).';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }

    if (empty($errors)) {
        $pdo   = get_pdo();
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);

        if ($check->fetch()) {
            $errors[] = 'An account with this email already exists. Try signing in instead.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $pdo->beginTransaction();
            try {
                $insUser = $pdo->prepare('
                    INSERT INTO users (full_name, email, password_hash, role, status)
                    VALUES (?, ?, ?, "student", "active")
                ');
                $insUser->execute([$fullName, $email, $hash]);
                $newUserId = (int) $pdo->lastInsertId();

                $insProfile = $pdo->prepare('
                    INSERT INTO student_profiles (user_id, education_level, weekly_hours)
                    VALUES (?, "BCA Student", 8)
                ');
                $insProfile->execute([$newUserId]);

                $pdo->commit();

                session_regenerate_id(true);
                $_SESSION['user_id'] = $newUserId;
                $_SESSION['role']    = 'student';

                set_flash('success', 'Welcome to SkillPath AI! Complete your profile to get personalized career insights.');
                redirect_to('student/profile.php');
            } catch (Throwable $e) {
                $pdo->rollBack();
                $errors[] = 'Unable to create your account right now. Please try again.';
            }
        }
    }
}

render_public_header('Student Registration', 'register');
?>

<section class="auth-section">
  <div class="container auth-grid">
    <div class="auth-card">
      <h1>Create Your Student Account</h1>
      <p class="text-muted">Start your guided skill discovery, MCQ assessments, and learning roadmap.</p>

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

      <form method="POST" action="<?= e(app_url('register.php')) ?>" class="form-stack">
        <?= csrf_field() ?>

        <div class="field">
          <label for="full_name">Full Name</label>
          <span id="reg-name-hint" class="field-hint">Enter your full name as shown on academic records.</span>
          <input
            type="text"
            id="full_name"
            name="full_name"
            value="<?= e($fullName) ?>"
            required
            minlength="2"
            autocomplete="name"
            aria-describedby="reg-name-hint"
            placeholder="e.g. Riya Verma">
        </div>

        <div class="field">
          <label for="email">Email Address</label>
          <span id="reg-email-hint" class="field-hint">Format: you@example.com</span>
          <input
            type="email"
            id="email"
            name="email"
            value="<?= e($email) ?>"
            required
            autocomplete="username"
            spellcheck="false"
            aria-describedby="reg-email-hint"
            placeholder="you@student.edu">
        </div>

        <div class="field">
          <label for="password">Password</label>
          <span id="reg-pass-hint" class="field-hint">Use at least 6 characters (mix letters and numbers for safety).</span>
          <input
            type="password"
            id="password"
            name="password"
            required
            minlength="6"
            autocomplete="new-password"
            aria-describedby="reg-pass-hint">
        </div>

        <button type="submit" class="btn btn-primary">Create Student Account</button>
      </form>

      <p class="mt-2 text-muted">
        Already registered? <a href="<?= e(app_url('login.php')) ?>">Sign in here</a>
      </p>
    </div>

    <aside class="demo-box" aria-label="What you unlock after registering">
      <h2>What You Unlock</h2>
      <ul class="mt-1">
        <li>Personal Education &amp; Goal Profile</li>
        <li>Beginner / Intermediate / Advanced Skill Tracker</li>
        <li>Instant Auto-Graded MCQ Assessments</li>
        <li>Rule-Based Skill Gap &amp; Career Matcher</li>
        <li>Video Lessons, Study Notes &amp; Practical Code Examples</li>
        <li>Weekly Personalized Learning Roadmap</li>
      </ul>
    </aside>
  </div>
</section>

<?php
render_public_footer();
