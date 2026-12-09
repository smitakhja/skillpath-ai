<?php
/**
 * SkillPath AI — Student Profile Management
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user   = require_role('student');
$pdo    = get_pdo();
$userId = (int) $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $fullName       = trim((string) ($_POST['full_name'] ?? ''));
    $phone          = trim((string) ($_POST['phone'] ?? ''));
    $location       = trim((string) ($_POST['location'] ?? ''));
    $educationLevel = trim((string) ($_POST['education_level'] ?? ''));
    $institution    = trim((string) ($_POST['institution'] ?? ''));
    $fieldOfStudy   = trim((string) ($_POST['field_of_study'] ?? ''));
    $gradYear       = trim((string) ($_POST['graduation_year'] ?? ''));
    $interests      = trim((string) ($_POST['interests'] ?? ''));
    $learningGoals  = trim((string) ($_POST['learning_goals'] ?? ''));
    $bio            = trim((string) ($_POST['bio'] ?? ''));
    $weeklyHours    = max(1, min(60, (int) ($_POST['weekly_hours'] ?? 8)));

    if ($fullName === '' || mb_strlen($fullName) < 2) {
        set_flash('error', 'Full name must be at least 2 characters.');
        redirect_to('student/profile.php');
    }

    $pdo->beginTransaction();
    try {
        $uStmt = $pdo->prepare('UPDATE users SET full_name = ? WHERE id = ?');
        $uStmt->execute([$fullName, $userId]);

        $check = $pdo->prepare('SELECT id FROM student_profiles WHERE user_id = ? LIMIT 1');
        $check->execute([$userId]);
        if ($check->fetch()) {
            $pStmt = $pdo->prepare('
                UPDATE student_profiles
                SET phone = ?, location = ?, education_level = ?, institution = ?,
                    field_of_study = ?, graduation_year = ?, interests = ?,
                    learning_goals = ?, bio = ?, weekly_hours = ?
                WHERE user_id = ?
            ');
            $pStmt->execute([
                $phone, $location, $educationLevel, $institution,
                $fieldOfStudy, $gradYear, $interests,
                $learningGoals, $bio, $weeklyHours, $userId,
            ]);
        } else {
            $pStmt = $pdo->prepare('
                INSERT INTO student_profiles
                    (user_id, phone, location, education_level, institution, field_of_study,
                     graduation_year, interests, learning_goals, bio, weekly_hours)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $pStmt->execute([
                $userId, $phone, $location, $educationLevel, $institution,
                $fieldOfStudy, $gradYear, $interests, $learningGoals, $bio, $weeklyHours,
            ]);
        }
        $pdo->commit();
        set_flash('success', 'Your student profile has been saved.');
    } catch (Throwable $e) {
        $pdo->rollBack();
        set_flash('error', 'Could not update profile. Please check your entries.');
    }

    redirect_to('student/profile.php');
}

$stmt = $pdo->prepare('SELECT * FROM student_profiles WHERE user_id = ? LIMIT 1');
$stmt->execute([$userId]);
$profile = $stmt->fetch() ?: [];

render_portal_header('My Profile', 'profile', $user);
?>

<div class="page-header">
  <div>
    <h1>Student Profile Management</h1>
    <p class="text-muted">Keep your academic background, interests, and learning goals updated for better career matching.</p>
  </div>
  <a href="<?= e(app_url('student/skills.php')) ?>" class="btn btn-secondary btn-sm">Next: Manage Skills</a>
</div>

<section class="card">
  <form method="POST" action="<?= e(app_url('student/profile.php')) ?>" class="form-stack">
    <?= csrf_field() ?>

    <h2>Personal &amp; Academic Details</h2>
    <div class="form-grid-2">
      <div class="field">
        <label for="full_name">Full Name</label>
        <input type="text" id="full_name" name="full_name" value="<?= e($user['full_name']) ?>" required minlength="2" autocomplete="name">
      </div>
      <div class="field">
        <label for="email_display">Email Address (Read-only)</label>
        <input type="email" id="email_display" value="<?= e($user['email']) ?>" disabled>
      </div>
      <div class="field">
        <label for="phone">Phone Number</label>
        <input type="text" id="phone" name="phone" value="<?= e($profile['phone'] ?? '') ?>" autocomplete="tel" placeholder="+91 98765 43210">
      </div>
      <div class="field">
        <label for="location">City / Location</label>
        <input type="text" id="location" name="location" value="<?= e($profile['location'] ?? '') ?>" placeholder="Pune, India">
      </div>
      <div class="field">
        <label for="education_level">Current Program / Semester</label>
        <input type="text" id="education_level" name="education_level" value="<?= e($profile['education_level'] ?? '') ?>" placeholder="BCA (Semester 5)">
      </div>
      <div class="field">
        <label for="institution">College / University</label>
        <input type="text" id="institution" name="institution" value="<?= e($profile['institution'] ?? '') ?>" placeholder="Your College Name">
      </div>
      <div class="field">
        <label for="field_of_study">Field of Study</label>
        <input type="text" id="field_of_study" name="field_of_study" value="<?= e($profile['field_of_study'] ?? '') ?>" placeholder="Bachelor of Computer Applications">
      </div>
      <div class="field">
        <label for="graduation_year">Expected Graduation Year</label>
        <input type="text" id="graduation_year" name="graduation_year" value="<?= e($profile['graduation_year'] ?? '') ?>" placeholder="2027">
      </div>
    </div>

    <h2 class="mt-2">Skills, Interests &amp; Learning Goals</h2>
    <div class="form-grid-2">
      <div class="field">
        <label for="interests">Career &amp; Technology Interests</label>
        <span id="interests-hint" class="field-hint">Comma-separated keywords (e.g., Web Development, Core PHP, MySQL, Data Analytics).</span>
        <input type="text" id="interests" name="interests" value="<?= e($profile['interests'] ?? '') ?>" aria-describedby="interests-hint">
      </div>
      <div class="field">
        <label for="weekly_hours">Weekly Study Hours Available</label>
        <span id="hours-hint" class="field-hint">Used to pace your weekly learning roadmap (1–60 hours).</span>
        <input type="number" id="weekly_hours" name="weekly_hours" min="1" max="60" value="<?= (int) ($profile['weekly_hours'] ?? 8) ?>" required aria-describedby="hours-hint">
      </div>
    </div>

    <div class="field">
      <label for="learning_goals">Learning &amp; Career Goals</label>
      <textarea id="learning_goals" name="learning_goals" placeholder="Describe the role or skill mastery you are working toward..."><?= e($profile['learning_goals'] ?? '') ?></textarea>
    </div>

    <div class="field">
      <label for="bio">Short Academic Bio</label>
      <textarea id="bio" name="bio" placeholder="Share a brief summary of your projects or interests..."><?= e($profile['bio'] ?? '') ?></textarea>
    </div>

    <div class="btn-row">
      <button type="submit" class="btn btn-primary">Save Profile Changes</button>
    </div>
  </form>
</section>

<?php
render_portal_footer();
