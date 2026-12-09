<?php
/**
 * SkillPath AI — Individual Lesson View (Video Link, Notes, Practical Example, Completion)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user   = require_role('student');
$pdo    = get_pdo();
$userId = (int) $user['id'];

$lessonId = (int) ($_GET['id'] ?? $_POST['lesson_id'] ?? 0);
if ($lessonId <= 0) {
    set_flash('error', 'Lesson not found.');
    redirect_to('student/learning_hub.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_progress') {
    verify_csrf();

    $check = $pdo->prepare('SELECT id, status FROM lesson_progress WHERE user_id = ? AND lesson_id = ? LIMIT 1');
    $check->execute([$userId, $lessonId]);
    $existing = $check->fetch();

    if ($existing && $existing['status'] === 'completed') {
        $del = $pdo->prepare('DELETE FROM lesson_progress WHERE id = ?');
        $del->execute([(int) $existing['id']]);
        set_flash('info', 'Lesson marked as incomplete.');
    } else {
        $ins = $pdo->prepare('
            INSERT INTO lesson_progress (user_id, lesson_id, status, completed_at)
            VALUES (?, ?, "completed", NOW())
            ON DUPLICATE KEY UPDATE status = "completed", completed_at = NOW()
        ');
        $ins->execute([$userId, $lessonId]);
        set_flash('success', 'Awesome! Lesson marked as completed.');
    }

    redirect_to('student/lesson_view.php?id=' . $lessonId);
}

$stmt = $pdo->prepare('
    SELECT l.*, t.title AS topic_title, t.category, s.id AS skill_id, s.name AS skill_name,
           lp.status AS progress_status, lp.completed_at
    FROM learning_lessons l
    INNER JOIN learning_topics t ON t.id = l.topic_id
    INNER JOIN skills s ON s.id = t.skill_id
    LEFT JOIN lesson_progress lp ON lp.lesson_id = l.id AND lp.user_id = ?
    WHERE l.id = ? AND l.is_published = 1
    LIMIT 1
');
$stmt->execute([$userId, $lessonId]);
$lesson = $stmt->fetch();

if (!$lesson) {
    set_flash('error', 'Lesson does not exist or is unpublished.');
    redirect_to('student/learning_hub.php');
}

$isDone   = $lesson['progress_status'] === 'completed';
$videoUrl = safe_external_url($lesson['video_url'] ?? '');

render_portal_header($lesson['title'], 'learning', $user);
?>

<div class="page-header">
  <div>
    <div class="chip-list mb-1">
      <span class="badge badge-purple"><?= e($lesson['category']) ?> &bull; <?= e($lesson['skill_name']) ?></span>
      <span class="badge badge-muted"><?= e($lesson['lesson_type']) ?> &bull; <?= e($lesson['level']) ?></span>
      <span class="badge <?= $isDone ? 'badge-teal' : 'badge-amber' ?>">
        <?= $isDone ? '✓ Completed' : '● In Progress' ?>
      </span>
    </div>
    <h1><?= e($lesson['title']) ?></h1>
    <p class="text-muted">Topic: <?= e($lesson['topic_title']) ?> &bull; Estimated time: <?= (int) $lesson['duration_minutes'] ?> minutes</p>
  </div>

  <div class="btn-row">
    <form method="POST" action="<?= e(app_url('student/lesson_view.php')) ?>" class="inline-form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="toggle_progress">
      <input type="hidden" name="lesson_id" value="<?= (int) $lesson['id'] ?>">
      <button type="submit" class="btn <?= $isDone ? 'btn-ghost' : 'btn-primary' ?> btn-sm">
        <?= $isDone ? 'Mark as Incomplete' : '✓ Mark Lesson Completed' ?>
      </button>
    </form>
    <a href="<?= e(app_url('student/learning_hub.php')) ?>" class="btn btn-ghost btn-sm">Back to Hub</a>
  </div>
</div>

<div class="form-stack">
  <?php if ($videoUrl): ?>
    <section class="card card-accent-pink">
      <div class="card-header">
        <h2>Educational Video / Reference Resource</h2>
        <a href="<?= e($videoUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-pink btn-sm">
          Watch Video / Open Reference ↗
        </a>
      </div>
      <p class="text-muted mb-1">
        External URL: <code><?= e($videoUrl) ?></code>
      </p>
    </section>
  <?php endif; ?>

  <section class="card">
    <h2>Study Notes &amp; Concept Breakdown</h2>
    <p><?= nl2br(e($lesson['study_notes'])) ?></p>
  </section>

  <?php if (!empty($lesson['code_example'])): ?>
    <section class="card card-accent-purple">
      <h2>Practical Code Example</h2>
      <pre class="code-box"><code><?= e($lesson['code_example']) ?></code></pre>
    </section>
  <?php endif; ?>

  <?php if (!empty($lesson['exercise_task'])): ?>
    <section class="card card-accent-teal">
      <h2>Hands-On Practice Task</h2>
      <p><?= nl2br(e($lesson['exercise_task'])) ?></p>
      <div class="btn-row">
        <a href="<?= e(app_url('student/guidance.php?skill_id=' . (int) $lesson['skill_id'])) ?>" class="btn btn-secondary btn-sm">
          See Full <?= e($lesson['skill_name']) ?> Step Guidance
        </a>
        <a href="<?= e(app_url('student/assessments.php')) ?>" class="btn btn-ghost btn-sm">
          Test Knowledge with MCQ Quiz
        </a>
      </div>
    </section>
  <?php endif; ?>
</div>

<?php
render_portal_footer();
