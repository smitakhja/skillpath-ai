<?php
/**
 * SkillPath AI — Admin Step-by-Step Guidance Manager
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user = require_role('admin');
$pdo  = get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_step') {
        $stepId       = (int) ($_POST['step_id'] ?? 0);
        $skillId      = (int) ($_POST['skill_id'] ?? 0);
        $stepNumber   = max(1, (int) ($_POST['step_number'] ?? 1));
        $level        = in_array($_POST['level'] ?? 'Beginner', ['Beginner', 'Intermediate', 'Advanced'], true)
            ? $_POST['level'] : 'Beginner';
        $title        = trim((string) ($_POST['title'] ?? ''));
        $instructions = trim((string) ($_POST['instructions'] ?? ''));
        $exercise     = trim((string) ($_POST['practical_exercise'] ?? ''));
        $outcome      = trim((string) ($_POST['expected_outcome'] ?? ''));
        $lessonIdRaw  = (int) ($_POST['recommended_lesson_id'] ?? 0);
        $lessonId     = $lessonIdRaw > 0 ? $lessonIdRaw : null;

        if ($skillId <= 0 || $title === '' || $instructions === '' || $exercise === '' || $outcome === '') {
            set_flash('error', 'All step instructions, exercise, and outcome fields are required.');
            redirect_to('admin/guidance.php' . ($stepId > 0 ? '?edit=' . $stepId : ''));
        }

        if ($stepId > 0) {
            $upd = $pdo->prepare('
                UPDATE guidance_steps
                SET skill_id = ?, step_number = ?, level = ?, title = ?, instructions = ?,
                    practical_exercise = ?, expected_outcome = ?, recommended_lesson_id = ?
                WHERE id = ?
            ');
            $upd->execute([$skillId, $stepNumber, $level, $title, $instructions, $exercise, $outcome, $lessonId, $stepId]);
            set_flash('success', 'Guidance step updated.');
        } else {
            $ins = $pdo->prepare('
                INSERT INTO guidance_steps
                    (skill_id, step_number, level, title, instructions, practical_exercise, expected_outcome, recommended_lesson_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $ins->execute([$skillId, $stepNumber, $level, $title, $instructions, $exercise, $outcome, $lessonId]);
            set_flash('success', 'Added new step-by-step guidance item.');
        }
        redirect_to('admin/guidance.php');
    }

    if ($action === 'delete_step') {
        $stepId = (int) ($_POST['step_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM guidance_steps WHERE id = ?');
        $del->execute([$stepId]);
        set_flash('success', 'Guidance step deleted.');
        redirect_to('admin/guidance.php');
    }
}

$skills  = $pdo->query('SELECT id, name FROM skills ORDER BY name ASC')->fetchAll();
$lessons = $pdo->query('SELECT id, title, lesson_type FROM learning_lessons ORDER BY title ASC')->fetchAll();

$steps = $pdo->query('
    SELECT gs.*, s.name AS skill_name, l.title AS lesson_title
    FROM guidance_steps gs
    INNER JOIN skills s ON s.id = gs.skill_id
    LEFT JOIN learning_lessons l ON l.id = gs.recommended_lesson_id
    ORDER BY s.name ASC, FIELD(gs.level, "Beginner", "Intermediate", "Advanced"), gs.step_number ASC
')->fetchAll();

$editId   = (int) ($_GET['edit'] ?? 0);
$editStep = null;
if ($editId > 0) {
    $eStmt = $pdo->prepare('SELECT * FROM guidance_steps WHERE id = ? LIMIT 1');
    $eStmt->execute([$editId]);
    $editStep = $eStmt->fetch() ?: null;
}

render_portal_header('Guidance Steps', 'guidance', $user);
?>

<div class="page-header">
  <div>
    <h1>Step-by-Step Guidance Manager</h1>
    <p class="text-muted">Create Beginner to Advanced guided steps and hands-on exercises for every skill.</p>
  </div>
</div>

<div class="split-layout">
  <section class="card">
    <h2>Published Guidance Steps (<?= count($steps) ?>)</h2>
    <div tabindex="0" role="region" aria-labelledby="guidance-table-caption" class="table-wrapper">
      <table>
        <caption id="guidance-table-caption">Skill guidance steps</caption>
        <thead>
          <tr>
            <th scope="col">Skill &amp; Level</th>
            <th scope="col">Step Title</th>
            <th scope="col">Exercise</th>
            <th scope="col">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($steps as $st): ?>
            <tr>
              <th scope="row" data-label="Skill">
                <strong><?= e($st['skill_name']) ?></strong>
                <div><span class="badge badge-purple"><?= e($st['level']) ?> #<?= (int) $st['step_number'] ?></span></div>
              </th>
              <td data-label="Step">
                <strong><?= e($st['title']) ?></strong>
                <?php if (!empty($st['lesson_title'])): ?>
                  <div class="text-muted">Lesson: <?= e($st['lesson_title']) ?></div>
                <?php endif; ?>
              </td>
              <td data-label="Exercise"><?= e(mb_strimwidth((string) $st['practical_exercise'], 0, 90, '...')) ?></td>
              <td data-label="Actions">
                <div class="btn-row">
                  <a href="<?= e(app_url('admin/guidance.php?edit=' . (int) $st['id'])) ?>" class="btn btn-ghost btn-sm">Edit</a>
                  <form method="POST" action="<?= e(app_url('admin/guidance.php')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_step">
                    <input type="hidden" name="step_id" value="<?= (int) $st['id'] ?>">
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

  <section class="card card-accent-teal">
    <div class="card-header">
      <h2><?= $editStep ? 'Edit Guidance Step' : 'Add Guidance Step' ?></h2>
      <?php if ($editStep): ?>
        <a href="<?= e(app_url('admin/guidance.php')) ?>" class="btn btn-ghost btn-sm">New Step</a>
      <?php endif; ?>
    </div>

    <form method="POST" action="<?= e(app_url('admin/guidance.php')) ?>" class="form-stack">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_step">
      <input type="hidden" name="step_id" value="<?= (int) ($editStep['id'] ?? 0) ?>">

      <div class="field">
        <label for="g_skill">Skill</label>
        <select id="g_skill" name="skill_id" required>
          <?php foreach ($skills as $sk): ?>
            <option value="<?= (int) $sk['id'] ?>" <?= ($editStep && (int) $editStep['skill_id'] === (int) $sk['id']) ? 'selected' : '' ?>>
              <?= e($sk['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-grid-2">
        <div class="field">
          <label for="g_level">Stage Level</label>
          <select id="g_level" name="level">
            <?php foreach (['Beginner', 'Intermediate', 'Advanced'] as $lv): ?>
              <option value="<?= $lv ?>" <?= ($editStep && $editStep['level'] === $lv) ? 'selected' : '' ?>><?= $lv ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="g_num">Step Number</label>
          <input type="number" id="g_num" name="step_number" min="1" value="<?= (int) ($editStep['step_number'] ?? 1) ?>" required>
        </div>
      </div>

      <div class="field">
        <label for="g_title">Step Title</label>
        <input type="text" id="g_title" name="title" value="<?= e($editStep['title'] ?? '') ?>" required>
      </div>

      <div class="field">
        <label for="g_inst">Instructions</label>
        <textarea id="g_inst" name="instructions" required><?= e($editStep['instructions'] ?? '') ?></textarea>
      </div>

      <div class="field">
        <label for="g_ex">Practical Exercise / Task</label>
        <textarea id="g_ex" name="practical_exercise" required><?= e($editStep['practical_exercise'] ?? '') ?></textarea>
      </div>

      <div class="field">
        <label for="g_out">Expected Outcome</label>
        <input type="text" id="g_out" name="expected_outcome" value="<?= e($editStep['expected_outcome'] ?? '') ?>" required>
      </div>

      <div class="field">
        <label for="g_lesson">Recommended Learning Hub Lesson (Optional)</label>
        <select id="g_lesson" name="recommended_lesson_id">
          <option value="0">-- None --</option>
          <?php foreach ($lessons as $ls): ?>
            <option value="<?= (int) $ls['id'] ?>" <?= ($editStep && (int) $editStep['recommended_lesson_id'] === (int) $ls['id']) ? 'selected' : '' ?>>
              <?= e($ls['lesson_type']) ?>: <?= e($ls['title']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <button type="submit" class="btn btn-primary"><?= $editStep ? 'Update Step' : 'Add Guidance Step' ?></button>
    </form>
  </section>
</div>

<?php
render_portal_footer();
