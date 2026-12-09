<?php
/**
 * SkillPath AI — Admin Student Account Management
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user = require_role('admin');
$pdo  = get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action    = (string) ($_POST['action'] ?? '');
    $studentId = (int) ($_POST['student_id'] ?? 0);

    if ($action === 'toggle_status' && $studentId > 0) {
        $stmt = $pdo->prepare('SELECT status FROM users WHERE id = ? AND role = "student" LIMIT 1');
        $stmt->execute([$studentId]);
        $row = $stmt->fetch();
        if ($row) {
            $next = $row['status'] === 'active' ? 'inactive' : 'active';
            $upd  = $pdo->prepare('UPDATE users SET status = ? WHERE id = ?');
            $upd->execute([$next, $studentId]);
            set_flash('success', 'Student status updated to ' . $next . '.');
        }
        redirect_to('admin/students.php');
    }

    if ($action === 'update_student' && $studentId > 0) {
        $fullName  = trim((string) ($_POST['full_name'] ?? ''));
        $email     = trim((string) ($_POST['email'] ?? ''));
        $education = trim((string) ($_POST['education_level'] ?? ''));
        $status    = in_array($_POST['status'] ?? 'active', ['active', 'inactive'], true) ? $_POST['status'] : 'active';

        if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('error', 'Valid name and email are required.');
            redirect_to('admin/students.php?edit=' . $studentId);
        }

        $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
        $dup->execute([$email, $studentId]);
        if ($dup->fetch()) {
            set_flash('error', 'Another user already uses that email.');
            redirect_to('admin/students.php?edit=' . $studentId);
        }

        $upd = $pdo->prepare('UPDATE users SET full_name = ?, email = ?, status = ? WHERE id = ? AND role = "student"');
        $upd->execute([$fullName, $email, $status, $studentId]);

        $prof = $pdo->prepare('UPDATE student_profiles SET education_level = ? WHERE user_id = ?');
        $prof->execute([$education, $studentId]);

        set_flash('success', 'Student account updated.');
        redirect_to('admin/students.php');
    }

    if ($action === 'delete_student' && $studentId > 0) {
        $del = $pdo->prepare('DELETE FROM users WHERE id = ? AND role = "student"');
        $del->execute([$studentId]);
        set_flash('success', 'Student account and linked records deleted.');
        redirect_to('admin/students.php');
    }
}

$search = trim((string) ($_GET['q'] ?? ''));
$editId = (int) ($_GET['edit'] ?? 0);

$sql = '
    SELECT u.id, u.full_name, u.email, u.status, u.created_at,
           sp.education_level, sp.institution,
           COUNT(DISTINCT us.skill_id) AS skill_count,
           COUNT(DISTINCT at.id) AS attempt_count
    FROM users u
    LEFT JOIN student_profiles sp ON sp.user_id = u.id
    LEFT JOIN user_skills us ON us.user_id = u.id
    LEFT JOIN assessment_attempts at ON at.user_id = u.id
    WHERE u.role = "student"
';
$params = [];
if ($search !== '') {
    $sql .= ' AND (u.full_name LIKE ? OR u.email LIKE ? OR sp.institution LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$sql .= ' GROUP BY u.id ORDER BY u.created_at DESC, u.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

$editStudent = null;
if ($editId > 0) {
    $eStmt = $pdo->prepare('
        SELECT u.id, u.full_name, u.email, u.status, sp.education_level
        FROM users u
        LEFT JOIN student_profiles sp ON sp.user_id = u.id
        WHERE u.id = ? AND u.role = "student"
        LIMIT 1
    ');
    $eStmt->execute([$editId]);
    $editStudent = $eStmt->fetch() ?: null;
}

render_portal_header('Manage Students', 'students', $user);
?>

<div class="page-header">
  <div>
    <h1>Student Account Management</h1>
    <p class="text-muted">View total registered students (<?= count($students) ?> shown), edit account info, or activate/deactivate access.</p>
  </div>
</div>

<?php if ($editStudent): ?>
  <section class="card card-accent-teal mb-3">
    <div class="card-header">
      <h2>Edit Student: <?= e($editStudent['full_name']) ?></h2>
      <a href="<?= e(app_url('admin/students.php')) ?>" class="btn btn-ghost btn-sm">Cancel Edit</a>
    </div>
    <form method="POST" action="<?= e(app_url('admin/students.php')) ?>" class="form-stack">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_student">
      <input type="hidden" name="student_id" value="<?= (int) $editStudent['id'] ?>">

      <div class="form-grid-2">
        <div class="field">
          <label for="edit_name">Full Name</label>
          <input type="text" id="edit_name" name="full_name" value="<?= e($editStudent['full_name']) ?>" required>
        </div>
        <div class="field">
          <label for="edit_email">Email</label>
          <input type="email" id="edit_email" name="email" value="<?= e($editStudent['email']) ?>" required>
        </div>
        <div class="field">
          <label for="edit_edu">Education Level</label>
          <input type="text" id="edit_edu" name="education_level" value="<?= e($editStudent['education_level'] ?? '') ?>">
        </div>
        <div class="field">
          <label for="edit_status">Account Status</label>
          <select id="edit_status" name="status">
            <option value="active" <?= $editStudent['status'] === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= $editStudent['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
          </select>
        </div>
      </div>

      <div>
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </div>
    </form>
  </section>
<?php endif; ?>

<search>
  <form method="GET" action="<?= e(app_url('admin/students.php')) ?>" class="filter-bar">
    <div class="field">
      <label for="q">Search Students</label>
      <input type="search" id="q" name="q" value="<?= e($search) ?>" placeholder="Search by name, email, or college...">
    </div>
    <div class="btn-row">
      <button type="submit" class="btn btn-primary">Search</button>
      <a href="<?= e(app_url('admin/students.php')) ?>" class="btn btn-ghost">Reset</a>
    </div>
  </form>
</search>

<section class="card">
  <div tabindex="0" role="region" aria-labelledby="students-table-caption" class="table-wrapper">
    <table>
      <caption id="students-table-caption">Registered student accounts</caption>
      <thead>
        <tr>
          <th scope="col">Student</th>
          <th scope="col">Education</th>
          <th scope="col">Skills / Quizzes</th>
          <th scope="col">Status</th>
          <th scope="col">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($students as $st): ?>
          <tr>
            <th scope="row" data-label="Student">
              <strong><?= e($st['full_name']) ?></strong>
              <div class="text-muted"><?= e($st['email']) ?></div>
            </th>
            <td data-label="Education">
              <?= e($st['education_level'] ?: 'Not set') ?>
              <div class="text-muted"><?= e($st['institution'] ?: '') ?></div>
            </td>
            <td data-label="Activity">
              <?= (int) $st['skill_count'] ?> skills &bull; <?= (int) $st['attempt_count'] ?> quizzes
            </td>
            <td data-label="Status">
              <span class="badge <?= $st['status'] === 'active' ? 'badge-teal' : 'badge-pink' ?>">
                <?= $st['status'] === 'active' ? '✓ Active' : '✕ Inactive' ?>
              </span>
            </td>
            <td data-label="Actions">
              <div class="btn-row">
                <a href="<?= e(app_url('admin/students.php?edit=' . (int) $st['id'])) ?>" class="btn btn-ghost btn-sm">Edit</a>
                <form method="POST" action="<?= e(app_url('admin/students.php')) ?>" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle_status">
                  <input type="hidden" name="student_id" value="<?= (int) $st['id'] ?>">
                  <button type="submit" class="btn btn-secondary btn-sm">
                    <?= $st['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                  </button>
                </form>
                <form method="POST" action="<?= e(app_url('admin/students.php')) ?>" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_student">
                  <input type="hidden" name="student_id" value="<?= (int) $st['id'] ?>">
                  <button type="submit" class="btn btn-danger-outline btn-sm">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php
render_portal_footer();
