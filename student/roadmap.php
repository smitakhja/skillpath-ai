<?php
/**
 * SkillPath AI — Personalized Learning Roadmap & Progress Tracking
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/roadmap_generator.php';

$user   = require_role('student');
$pdo    = get_pdo();
$userId = (int) $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'generate') {
        $careerId = (int) ($_POST['career_id'] ?? 0);
        if ($careerId > 0) {
            try {
                $newId = generate_student_roadmap($pdo, $userId, $careerId);
                set_flash('success', 'Generated your weekly personalized learning roadmap.');
                redirect_to('student/roadmap.php?id=' . $newId);
            } catch (Throwable $e) {
                set_flash('error', 'Failed to generate roadmap.');
            }
        }
        redirect_to('student/roadmap.php');
    }

    if ($action === 'toggle_task') {
        $taskId    = (int) ($_POST['task_id'] ?? 0);
        $roadmapId = (int) ($_POST['roadmap_id'] ?? 0);

        $tStmt = $pdo->prepare('
            SELECT rt.id, rt.is_completed
            FROM roadmap_tasks rt
            INNER JOIN roadmaps r ON r.id = rt.roadmap_id
            WHERE rt.id = ? AND r.user_id = ?
            LIMIT 1
        ');
        $tStmt->execute([$taskId, $userId]);
        $task = $tStmt->fetch();

        if ($task) {
            $newState = (int) $task['is_completed'] === 1 ? 0 : 1;
            $upd = $pdo->prepare('
                UPDATE roadmap_tasks
                SET is_completed = ?, completed_at = CASE WHEN ? = 1 THEN NOW() ELSE NULL END
                WHERE id = ?
            ');
            $upd->execute([$newState, $newState, $taskId]);
            set_flash('success', $newState === 1 ? 'Task marked as completed!' : 'Task moved back to pending.');
        }
        redirect_to('student/roadmap.php?id=' . $roadmapId);
    }

    if ($action === 'add_custom_task') {
        $roadmapId  = (int) ($_POST['roadmap_id'] ?? 0);
        $weekNum    = max(1, min(12, (int) ($_POST['week_number'] ?? 1)));
        $title      = trim((string) ($_POST['title'] ?? ''));
        $desc       = trim((string) ($_POST['description'] ?? ''));

        $ownCheck = $pdo->prepare('SELECT id FROM roadmaps WHERE id = ? AND user_id = ? LIMIT 1');
        $ownCheck->execute([$roadmapId, $userId]);
        if ($ownCheck->fetch() && $title !== '') {
            $ins = $pdo->prepare('
                INSERT INTO roadmap_tasks (roadmap_id, week_number, title, description, resource_label, is_completed)
                VALUES (?, ?, ?, ?, "Personal Study Goal", 0)
            ');
            $ins->execute([$roadmapId, $weekNum, $title, $desc !== '' ? $desc : 'Custom self-paced task.']);
            set_flash('success', 'Added personal task to Week ' . $weekNum . '.');
        } else {
            set_flash('error', 'Please enter a valid task title.');
        }
        redirect_to('student/roadmap.php?id=' . $roadmapId);
    }
}

$careers = $pdo->query('SELECT id, title, category FROM careers ORDER BY title ASC')->fetchAll();

$roadmapsStmt = $pdo->prepare('
    SELECT r.*, c.title AS career_title
    FROM roadmaps r
    LEFT JOIN careers c ON c.id = r.career_id
    WHERE r.user_id = ?
    ORDER BY r.updated_at DESC, r.id DESC
');
$roadmapsStmt->execute([$userId]);
$myRoadmaps = $roadmapsStmt->fetchAll();

$selectedId = (int) ($_GET['id'] ?? 0);
$activeRoadmap = null;
foreach ($myRoadmaps as $rm) {
    if ($selectedId === 0 || (int) $rm['id'] === $selectedId) {
        $activeRoadmap = $rm;
        break;
    }
}

$tasksByWeek   = [];
$totalTasks    = 0;
$completedTasks = 0;

if ($activeRoadmap) {
    $tStmt = $pdo->prepare('
        SELECT rt.*, s.name AS skill_name
        FROM roadmap_tasks rt
        LEFT JOIN skills s ON s.id = rt.skill_id
        WHERE rt.roadmap_id = ?
        ORDER BY rt.week_number ASC, rt.id ASC
    ');
    $tStmt->execute([(int) $activeRoadmap['id']]);
    foreach ($tStmt->fetchAll() as $task) {
        $totalTasks++;
        if ((int) $task['is_completed'] === 1) {
            $completedTasks++;
        }
        $tasksByWeek[(int) $task['week_number']][] = $task;
    }
}

$pendingTasks = $totalTasks - $completedTasks;
$progressPct  = $totalTasks > 0 ? (int) round(($completedTasks / $totalTasks) * 100) : 0;

render_portal_header('Learning Roadmap', 'roadmap', $user);
?>

<div class="page-header">
  <div>
    <h1>Learning Roadmap &amp; Progress Tracker</h1>
    <p class="text-muted">Generate a weekly study roadmap tailored to your skill gaps and career goal, then track completed tasks.</p>
  </div>
</div>

<section class="card card-accent-purple mb-3">
  <div class="split-layout">
    <form method="POST" action="<?= e(app_url('student/roadmap.php')) ?>" class="form-stack">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="generate">
      <h2>Generate / Refresh Weekly Plan</h2>
      <div class="field">
        <label for="career_id">Select Target Career Goal</label>
        <select id="career_id" name="career_id" required>
          <?php foreach ($careers as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= ($activeRoadmap && (int) $activeRoadmap['career_id'] === (int) $c['id']) ? 'selected' : '' ?>>
              <?= e($c['title']) ?> (<?= e($c['category']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <button type="submit" class="btn btn-primary">Generate Personalized Roadmap</button>
      </div>
    </form>

    <div>
      <h2>Your Saved Roadmaps (<?= count($myRoadmaps) ?>)</h2>
      <?php if (empty($myRoadmaps)): ?>
        <p class="text-muted">Select a target career on the left and click Generate to create Week 1–4 tasks.</p>
      <?php else: ?>
        <div class="chip-list">
          <?php foreach ($myRoadmaps as $rm): ?>
            <a href="<?= e(app_url('student/roadmap.php?id=' . (int) $rm['id'])) ?>"
               class="btn btn-sm <?= ($activeRoadmap && (int) $activeRoadmap['id'] === (int) $rm['id']) ? 'btn-secondary' : 'btn-ghost' ?>">
              <?= e($rm['title']) ?>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php if ($activeRoadmap): ?>
  <section class="card card-accent-teal mb-3">
    <div class="card-header">
      <div>
        <h2><?= e($activeRoadmap['title']) ?></h2>
        <p class="text-muted mb-1"><?= e($activeRoadmap['summary']) ?></p>
      </div>
      <div class="chip-list">
        <span class="badge badge-teal">✓ <?= $completedTasks ?> Completed</span>
        <span class="badge badge-amber">● <?= $pendingTasks ?> Pending</span>
      </div>
    </div>
    <?php render_progress_bar($progressPct, "Overall Learning Progress ($completedTasks / $totalTasks tasks)", 'teal'); ?>
  </section>

  <?php foreach ($tasksByWeek as $weekNum => $tasks): ?>
    <section class="week-section">
      <h2>Week <?= (int) $weekNum ?> Learning Tasks</h2>
      <?php foreach ($tasks as $t): ?>
        <?php $done = (int) $t['is_completed'] === 1; ?>
        <div class="task-row <?= $done ? 'is-done' : '' ?>">
          <div>
            <div class="chip-list mb-1">
              <span class="badge <?= $done ? 'badge-teal' : 'badge-purple' ?>">
                <?= $done ? '✓ Completed' : '● Pending' ?>
              </span>
              <?php if (!empty($t['skill_name'])): ?>
                <span class="badge badge-muted"><?= e($t['skill_name']) ?></span>
              <?php endif; ?>
              <?php if (!empty($t['resource_label'])): ?>
                <span class="badge badge-amber"><?= e($t['resource_label']) ?></span>
              <?php endif; ?>
            </div>
            <h3><?= e($t['title']) ?></h3>
            <p class="text-muted mb-1"><?= e($t['description']) ?></p>
            <?php if (!empty($t['lesson_id'])): ?>
              <a href="<?= e(app_url('student/lesson_view.php?id=' . (int) $t['lesson_id'])) ?>" class="btn btn-ghost btn-sm">
                Open Recommended Lesson
              </a>
            <?php endif; ?>
          </div>

          <form method="POST" action="<?= e(app_url('student/roadmap.php')) ?>" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle_task">
            <input type="hidden" name="task_id" value="<?= (int) $t['id'] ?>">
            <input type="hidden" name="roadmap_id" value="<?= (int) $activeRoadmap['id'] ?>">
            <button type="submit" class="btn btn-sm <?= $done ? 'btn-ghost' : 'btn-primary' ?>">
              <?= $done ? 'Reopen Task' : '✓ Mark Completed' ?>
            </button>
          </form>
        </div>
      <?php endforeach; ?>
    </section>
  <?php endforeach; ?>

  <section class="card mt-3">
    <h2>Add Custom Study Task to This Roadmap</h2>
    <form method="POST" action="<?= e(app_url('student/roadmap.php')) ?>" class="form-stack">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_custom_task">
      <input type="hidden" name="roadmap_id" value="<?= (int) $activeRoadmap['id'] ?>">

      <div class="form-grid-2">
        <div class="field">
          <label for="week_number">Week Number</label>
          <input type="number" id="week_number" name="week_number" min="1" max="12" value="1" required>
        </div>
        <div class="field">
          <label for="custom_title">Task Title</label>
          <input type="text" id="custom_title" name="title" required placeholder="e.g. Build 2-table MySQL CRUD mini project">
        </div>
      </div>

      <div class="field">
        <label for="custom_desc">Study Notes / Task Description</label>
        <textarea id="custom_desc" name="description" placeholder="Write what you plan to practice or revise..."></textarea>
      </div>

      <div>
        <button type="submit" class="btn btn-secondary">Add Personal Task</button>
      </div>
    </form>
  </section>
<?php endif; ?>

<?php
render_portal_footer();
