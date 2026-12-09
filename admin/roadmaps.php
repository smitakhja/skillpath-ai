<?php
/**
 * SkillPath AI — Admin Roadmap & Weekly Tasks Manager
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user = require_role('admin');
$pdo  = get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create_roadmap') {
        $studentId = (int) ($_POST['user_id'] ?? 0);
        $careerId  = (int) ($_POST['career_id'] ?? 0);
        $title     = trim((string) ($_POST['title'] ?? ''));
        $summary   = trim((string) ($_POST['summary'] ?? ''));

        if ($studentId <= 0 || $title === '') {
            set_flash('error', 'Student and roadmap title are required.');
            redirect_to('admin/roadmaps.php');
        }

        $ins = $pdo->prepare('INSERT INTO roadmaps (user_id, career_id, title, summary) VALUES (?, ?, ?, ?)');
        $ins->execute([$studentId, $careerId > 0 ? $careerId : null, $title, $summary]);
        $newId = (int) $pdo->lastInsertId();
        set_flash('success', 'Created student roadmap "' . $title . '".');
        redirect_to('admin/roadmaps.php?roadmap_id=' . $newId);
    }

    if ($action === 'save_task') {
        $taskId        = (int) ($_POST['task_id'] ?? 0);
        $roadmapId     = (int) ($_POST['roadmap_id'] ?? 0);
        $skillId       = (int) ($_POST['skill_id'] ?? 0);
        $lessonId      = (int) ($_POST['lesson_id'] ?? 0);
        $weekNumber    = max(1, min(16, (int) ($_POST['week_number'] ?? 1)));
        $title         = trim((string) ($_POST['title'] ?? ''));
        $description   = trim((string) ($_POST['description'] ?? ''));
        $resourceLabel = trim((string) ($_POST['resource_label'] ?? ''));

        if ($roadmapId <= 0 || $title === '' || $description === '') {
            set_flash('error', 'Roadmap, task title, and description are required.');
            redirect_to('admin/roadmaps.php?roadmap_id=' . $roadmapId);
        }

        if ($taskId > 0) {
            $upd = $pdo->prepare('
                UPDATE roadmap_tasks
                SET skill_id = ?, lesson_id = ?, week_number = ?, title = ?, description = ?, resource_label = ?
                WHERE id = ? AND roadmap_id = ?
            ');
            $upd->execute([
                $skillId > 0 ? $skillId : null,
                $lessonId > 0 ? $lessonId : null,
                $weekNumber,
                $title,
                $description,
                $resourceLabel !== '' ? $resourceLabel : null,
                $taskId,
                $roadmapId,
            ]);
            set_flash('success', 'Roadmap task updated.');
        } else {
            $ins = $pdo->prepare('
                INSERT INTO roadmap_tasks (roadmap_id, skill_id, lesson_id, week_number, title, description, resource_label, is_completed)
                VALUES (?, ?, ?, ?, ?, ?, ?, 0)
            ');
            $ins->execute([
                $roadmapId,
                $skillId > 0 ? $skillId : null,
                $lessonId > 0 ? $lessonId : null,
                $weekNumber,
                $title,
                $description,
                $resourceLabel !== '' ? $resourceLabel : null,
            ]);
            set_flash('success', 'Added new task to Week ' . $weekNumber . '.');
        }
        redirect_to('admin/roadmaps.php?roadmap_id=' . $roadmapId);
    }

    if ($action === 'delete_task') {
        $taskId    = (int) ($_POST['task_id'] ?? 0);
        $roadmapId = (int) ($_POST['roadmap_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM roadmap_tasks WHERE id = ? AND roadmap_id = ?');
        $del->execute([$taskId, $roadmapId]);
        set_flash('success', 'Roadmap task removed.');
        redirect_to('admin/roadmaps.php?roadmap_id=' . $roadmapId);
    }
}

$students = $pdo->query('SELECT id, full_name, email FROM users WHERE role = "student" ORDER BY full_name ASC')->fetchAll();
$careers  = $pdo->query('SELECT id, title FROM careers ORDER BY title ASC')->fetchAll();
$skills   = $pdo->query('SELECT id, name FROM skills ORDER BY name ASC')->fetchAll();
$lessons  = $pdo->query('SELECT id, title, lesson_type FROM learning_lessons ORDER BY title ASC')->fetchAll();

$roadmaps = $pdo->query('
    SELECT r.*, u.full_name, u.email, c.title AS career_title,
           COUNT(rt.id) AS total_tasks,
           SUM(CASE WHEN rt.is_completed = 1 THEN 1 ELSE 0 END) AS done_tasks
    FROM roadmaps r
    INNER JOIN users u ON u.id = r.user_id
    LEFT JOIN careers c ON c.id = r.career_id
    LEFT JOIN roadmap_tasks rt ON rt.roadmap_id = r.id
    GROUP BY r.id
    ORDER BY r.updated_at DESC, r.id DESC
')->fetchAll();

$selectedRoadmapId = (int) ($_GET['roadmap_id'] ?? ($roadmaps[0]['id'] ?? 0));
$selectedRoadmap   = null;
foreach ($roadmaps as $rm) {
    if ((int) $rm['id'] === $selectedRoadmapId) {
        $selectedRoadmap = $rm;
        break;
    }
}

$tasks = [];
$editTask = null;
$editTaskId = (int) ($_GET['edit_task'] ?? 0);

if ($selectedRoadmap) {
    $tStmt = $pdo->prepare('
        SELECT rt.*, s.name AS skill_name
        FROM roadmap_tasks rt
        LEFT JOIN skills s ON s.id = rt.skill_id
        WHERE rt.roadmap_id = ?
        ORDER BY rt.week_number ASC, rt.id ASC
    ');
    $tStmt->execute([(int) $selectedRoadmap['id']]);
    $tasks = $tStmt->fetchAll();

    if ($editTaskId > 0) {
        foreach ($tasks as $t) {
            if ((int) $t['id'] === $editTaskId) {
                $editTask = $t;
                break;
            }
        }
    }
}

render_portal_header('Roadmap Tasks', 'roadmaps', $user);
?>

<div class="page-header">
  <div>
    <h1>Roadmap &amp; Weekly Tasks Manager</h1>
    <p class="text-muted">Create student learning roadmaps and assign or update weekly tasks and recommended lessons.</p>
  </div>
</div>

<div class="split-layout mb-3">
  <section class="card">
    <h2>Student Roadmaps (<?= count($roadmaps) ?>)</h2>
    <?php if (empty($roadmaps)): ?>
      <p class="text-muted">No student roadmaps exist yet. Create one using the form on the right.</p>
    <?php else: ?>
      <div tabindex="0" role="region" aria-labelledby="admin-roadmaps-caption" class="table-wrapper">
        <table>
          <caption id="admin-roadmaps-caption">Active student learning roadmaps</caption>
          <thead>
            <tr>
              <th scope="col">Student</th>
              <th scope="col">Roadmap</th>
              <th scope="col">Progress</th>
              <th scope="col">Manage</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($roadmaps as $rm): ?>
              <?php
              $tot = (int) $rm['total_tasks'];
              $dn  = (int) $rm['done_tasks'];
              $pct = $tot > 0 ? (int) round(($dn / $tot) * 100) : 0;
              ?>
              <tr>
                <th scope="row" data-label="Student">
                  <strong><?= e($rm['full_name']) ?></strong>
                  <div class="text-muted"><?= e($rm['email']) ?></div>
                </th>
                <td data-label="Roadmap">
                  <strong><?= e($rm['title']) ?></strong>
                  <div class="text-muted"><?= e($rm['career_title'] ?: 'General Plan') ?></div>
                </td>
                <td data-label="Progress"><?= $dn ?>/<?= $tot ?> (<?= $pct ?>%)</td>
                <td data-label="Manage">
                  <a href="<?= e(app_url('admin/roadmaps.php?roadmap_id=' . (int) $rm['id'])) ?>" class="btn btn-primary btn-sm">Tasks</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="card card-accent-purple">
    <h2>Create New Student Roadmap</h2>
    <form method="POST" action="<?= e(app_url('admin/roadmaps.php')) ?>" class="form-stack">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_roadmap">

      <div class="field">
        <label for="rm_student">Student</label>
        <select id="rm_student" name="user_id" required>
          <?php foreach ($students as $st): ?>
            <option value="<?= (int) $st['id'] ?>"><?= e($st['full_name']) ?> (<?= e($st['email']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="rm_career">Target Career (Optional)</label>
        <select id="rm_career" name="career_id">
          <option value="0">-- Custom Plan --</option>
          <?php foreach ($careers as $c): ?>
            <option value="<?= (int) $c['id'] ?>"><?= e($c['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="rm_title">Roadmap Title</label>
        <input type="text" id="rm_title" name="title" required placeholder="e.g. BCA Internship Prep 4-Week Plan">
      </div>

      <div class="field">
        <label for="rm_sum">Summary</label>
        <textarea id="rm_sum" name="summary" placeholder="Focus areas and weekly expectations..."></textarea>
      </div>

      <button type="submit" class="btn btn-secondary">Create Roadmap</button>
    </form>
  </section>
</div>

<?php if ($selectedRoadmap): ?>
  <section class="card card-accent-teal">
    <div class="card-header">
      <div>
        <span class="badge badge-teal">Selected Student: <?= e($selectedRoadmap['full_name']) ?></span>
        <h2>Tasks for: <?= e($selectedRoadmap['title']) ?></h2>
      </div>
    </div>

    <div class="split-layout">
      <div>
        <?php if (empty($tasks)): ?>
          <p class="text-muted">No tasks assigned to this roadmap yet. Add Week 1 tasks on the right.</p>
        <?php else: ?>
          <?php foreach ($tasks as $t): ?>
            <article class="task-row <?= (int) $t['is_completed'] === 1 ? 'is-done' : '' ?>">
              <div>
                <div class="chip-list mb-1">
                  <span class="badge badge-purple">Week <?= (int) $t['week_number'] ?></span>
                  <span class="badge <?= (int) $t['is_completed'] === 1 ? 'badge-teal' : 'badge-amber' ?>">
                    <?= (int) $t['is_completed'] === 1 ? '✓ Completed' : '● Pending' ?>
                  </span>
                  <?php if (!empty($t['skill_name'])): ?>
                    <span class="badge badge-muted"><?= e($t['skill_name']) ?></span>
                  <?php endif; ?>
                </div>
                <h3><?= e($t['title']) ?></h3>
                <p class="text-muted mb-1"><?= e($t['description']) ?></p>
              </div>
              <div class="btn-row">
                <a href="<?= e(app_url('admin/roadmaps.php?roadmap_id=' . (int) $selectedRoadmap['id'] . '&edit_task=' . (int) $t['id'])) ?>" class="btn btn-ghost btn-sm">Edit</a>
                <form method="POST" action="<?= e(app_url('admin/roadmaps.php')) ?>" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_task">
                  <input type="hidden" name="roadmap_id" value="<?= (int) $selectedRoadmap['id'] ?>">
                  <input type="hidden" name="task_id" value="<?= (int) $t['id'] ?>">
                  <button type="submit" class="btn btn-danger-outline btn-sm">Delete</button>
                </form>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="card">
        <h3><?= $editTask ? 'Edit Roadmap Task' : 'Add Roadmap Task' ?></h3>
        <form method="POST" action="<?= e(app_url('admin/roadmaps.php')) ?>" class="form-stack">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save_task">
          <input type="hidden" name="roadmap_id" value="<?= (int) $selectedRoadmap['id'] ?>">
          <input type="hidden" name="task_id" value="<?= (int) ($editTask['id'] ?? 0) ?>">

          <div class="form-grid-2">
            <div class="field">
              <label for="t_week">Week Number</label>
              <input type="number" id="t_week" name="week_number" min="1" max="16" value="<?= (int) ($editTask['week_number'] ?? 1) ?>" required>
            </div>
            <div class="field">
              <label for="t_skill">Related Skill</label>
              <select id="t_skill" name="skill_id">
                <option value="0">-- General --</option>
                <?php foreach ($skills as $sk): ?>
                  <option value="<?= (int) $sk['id'] ?>" <?= ($editTask && (int) $editTask['skill_id'] === (int) $sk['id']) ? 'selected' : '' ?>><?= e($sk['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="field">
            <label for="t_title">Task Title</label>
            <input type="text" id="t_title" name="title" value="<?= e($editTask['title'] ?? '') ?>" required>
          </div>

          <div class="field">
            <label for="t_desc">Description</label>
            <textarea id="t_desc" name="description" required><?= e($editTask['description'] ?? '') ?></textarea>
          </div>

          <div class="field">
            <label for="t_lesson">Linked Learning Lesson (Optional)</label>
            <select id="t_lesson" name="lesson_id">
              <option value="0">-- None --</option>
              <?php foreach ($lessons as $ls): ?>
                <option value="<?= (int) $ls['id'] ?>" <?= ($editTask && (int) $editTask['lesson_id'] === (int) $ls['id']) ? 'selected' : '' ?>>
                  <?= e($ls['lesson_type']) ?>: <?= e($ls['title']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <label for="t_res">Resource Label (Optional)</label>
            <input type="text" id="t_res" name="resource_label" value="<?= e($editTask['resource_label'] ?? '') ?>" placeholder="e.g. Video: Core PHP Sessions">
          </div>

          <button type="submit" class="btn btn-primary"><?= $editTask ? 'Update Task' : 'Add Task' ?></button>
        </form>
      </div>
    </div>
  </section>
<?php endif; ?>

<?php
render_portal_footer();
