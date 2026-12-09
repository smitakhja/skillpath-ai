<?php
/**
 * SkillPath AI — Step-by-Step Guidance (Beginner -> Intermediate -> Advanced)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user   = require_role('student');
$pdo    = get_pdo();
$userId = (int) $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_step') {
    verify_csrf();
    $stepId  = (int) ($_POST['step_id'] ?? 0);
    $skillId = (int) ($_POST['skill_id'] ?? 0);

    $check = $pdo->prepare('SELECT id FROM guidance_step_progress WHERE user_id = ? AND step_id = ? LIMIT 1');
    $check->execute([$userId, $stepId]);
    if ($check->fetch()) {
        $del = $pdo->prepare('DELETE FROM guidance_step_progress WHERE user_id = ? AND step_id = ?');
        $del->execute([$userId, $stepId]);
        set_flash('info', 'Step marked as pending.');
    } else {
        $ins = $pdo->prepare('INSERT INTO guidance_step_progress (user_id, step_id) VALUES (?, ?)');
        $ins->execute([$userId, $stepId]);
        set_flash('success', 'Step completed! Move on to the next recommended learning step.');
    }
    redirect_to('student/guidance.php?skill_id=' . $skillId);
}

// Fetch skills that have guidance steps (or all skills)
$skills = $pdo->query('
    SELECT s.id, s.name, s.category, COUNT(gs.id) AS step_count
    FROM skills s
    LEFT JOIN guidance_steps gs ON gs.skill_id = s.id
    GROUP BY s.id
    HAVING step_count > 0
    ORDER BY s.id ASC
')->fetchAll();

$selectedSkillId = (int) ($_GET['skill_id'] ?? 0);
if ($selectedSkillId <= 0 && !empty($skills)) {
    $selectedSkillId = (int) $skills[0]['id'];
}

$selectedSkill = null;
foreach ($skills as $sk) {
    if ((int) $sk['id'] === $selectedSkillId) {
        $selectedSkill = $sk;
        break;
    }
}

$steps = [];
if ($selectedSkill) {
    $stStmt = $pdo->prepare('
        SELECT gs.*, l.title AS lesson_title, l.lesson_type,
               gsp.id AS completed_row_id
        FROM guidance_steps gs
        LEFT JOIN learning_lessons l ON l.id = gs.recommended_lesson_id
        LEFT JOIN guidance_step_progress gsp ON gsp.step_id = gs.id AND gsp.user_id = ?
        WHERE gs.skill_id = ?
        ORDER BY FIELD(gs.level, "Beginner", "Intermediate", "Advanced"), gs.step_number ASC
    ');
    $stStmt->execute([$userId, $selectedSkillId]);
    $steps = $stStmt->fetchAll();
}

// Determine Recommended Next Learning Step (first incomplete step)
$nextStep       = null;
$completedSteps = 0;
foreach ($steps as $st) {
    if ($st['completed_row_id'] !== null) {
        $completedSteps++;
    } elseif ($nextStep === null) {
        $nextStep = $st;
    }
}
$stepPct = !empty($steps) ? (int) round(($completedSteps / count($steps)) * 100) : 0;

render_portal_header('Step-by-Step Guidance', 'guidance', $user);
?>

<div class="page-header">
  <div>
    <h1>Step-by-Step Skill Guidance</h1>
    <p class="text-muted">Structured Beginner to Advanced instructions, practical exercises, and your next recommended step.</p>
  </div>
</div>

<section class="card mb-3">
  <h2>Select Skill Track</h2>
  <div class="chip-list">
    <?php foreach ($skills as $sk): ?>
      <?php $active = ((int) $sk['id'] === $selectedSkillId); ?>
      <a href="<?= e(app_url('student/guidance.php?skill_id=' . (int) $sk['id'])) ?>"
         class="btn btn-sm <?= $active ? 'btn-primary' : 'btn-ghost' ?>">
        <?= e($sk['name']) ?> (<?= (int) $sk['step_count'] ?> steps)
      </a>
    <?php endforeach; ?>
  </div>
</section>

<?php if ($selectedSkill): ?>
  <section class="card card-accent-teal mb-3">
    <div class="card-header">
      <h2><?= e($selectedSkill['name']) ?> Learning Path</h2>
      <span class="badge badge-teal"><?= $completedSteps ?> / <?= count($steps) ?> Steps Completed</span>
    </div>
    <?php render_progress_bar($stepPct, $selectedSkill['name'] . ' Guidance Completion', 'teal'); ?>

    <?php if ($nextStep): ?>
      <div class="alert alert-info mt-2 mb-1">
        <span class="alert-icon" aria-hidden="true">→</span>
        <div>
          <strong>Recommended Next Learning Step:</strong>
          Step <?= (int) $nextStep['step_number'] ?> (<?= e($nextStep['level']) ?>) &mdash; <?= e($nextStep['title']) ?>
        </div>
      </div>
    <?php elseif (!empty($steps)): ?>
      <div class="alert alert-success mt-2 mb-1">
        <span class="alert-icon" aria-hidden="true">✓</span>
        <span>You completed every guidance step for <?= e($selectedSkill['name']) ?>! Challenge yourself with the MCQ Assessment.</span>
      </div>
    <?php endif; ?>
  </section>

  <?php foreach ($steps as $st): ?>
    <?php
    $isDone = $st['completed_row_id'] !== null;
    $isNext = $nextStep && (int) $nextStep['id'] === (int) $st['id'];
    $lvlTone = match ($st['level']) {
        'Advanced'     => 'badge-pink',
        'Intermediate' => 'badge-purple',
        default        => 'badge-teal',
    };
    ?>
    <article class="step-card <?= $isDone ? 'is-completed' : ($isNext ? 'is-next' : '') ?>">
      <div class="card-header">
        <div class="chip-list">
          <span class="badge <?= $lvlTone ?>"><?= e($st['level']) ?> &bull; Step <?= (int) $st['step_number'] ?></span>
          <?php if ($isNext): ?>
            <span class="badge badge-teal">★ Recommended Next</span>
          <?php elseif ($isDone): ?>
            <span class="badge badge-teal">✓ Completed</span>
          <?php endif; ?>
        </div>

        <form method="POST" action="<?= e(app_url('student/guidance.php')) ?>" class="inline-form">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="toggle_step">
          <input type="hidden" name="step_id" value="<?= (int) $st['id'] ?>">
          <input type="hidden" name="skill_id" value="<?= (int) $selectedSkill['id'] ?>">
          <button type="submit" class="btn btn-sm <?= $isDone ? 'btn-ghost' : 'btn-primary' ?>">
            <?= $isDone ? 'Mark Pending' : '✓ Complete Step' ?>
          </button>
        </form>
      </div>

      <h3><?= e($st['title']) ?></h3>
      <p><?= nl2br(e($st['instructions'])) ?></p>
      <p><strong>Practical Exercise:</strong> <?= e($st['practical_exercise']) ?></p>
      <p class="text-muted"><strong>Expected Outcome:</strong> <?= e($st['expected_outcome']) ?></p>

      <?php if (!empty($st['recommended_lesson_id']) && !empty($st['lesson_title'])): ?>
        <a href="<?= e(app_url('student/lesson_view.php?id=' . (int) $st['recommended_lesson_id'])) ?>" class="btn btn-secondary btn-sm">
          Open <?= e($st['lesson_type']) ?>: <?= e($st['lesson_title']) ?>
        </a>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
<?php endif; ?>

<?php
render_portal_footer();
