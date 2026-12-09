<?php
/**
 * SkillPath AI — Assessment Result & Answer Review (Post-Submission Only)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user   = require_role('student');
$pdo    = get_pdo();
$userId = (int) $user['id'];

$attemptId = (int) ($_GET['attempt_id'] ?? 0);
if ($attemptId <= 0) {
    set_flash('error', 'Assessment result not found.');
    redirect_to('student/assessments.php');
}

$attStmt = $pdo->prepare('
    SELECT at.*, a.title AS assessment_title, a.passing_percentage, s.id AS skill_id, s.name AS skill_name
    FROM assessment_attempts at
    INNER JOIN assessments a ON a.id = at.assessment_id
    INNER JOIN skills s ON s.id = a.skill_id
    WHERE at.id = ? AND at.user_id = ?
    LIMIT 1
');
$attStmt->execute([$attemptId, $userId]);
$attempt = $attStmt->fetch();

if (!$attempt) {
    set_flash('error', 'Assessment attempt not found.');
    redirect_to('student/assessments.php');
}

$revStmt = $pdo->prepare('
    SELECT aa.selected_option, aa.is_correct,
           q.question_text, q.option_a, q.option_b, q.option_c, q.option_d,
           q.correct_option, q.explanation
    FROM assessment_attempt_answers aa
    INNER JOIN assessment_questions q ON q.id = aa.question_id
    WHERE aa.attempt_id = ?
    ORDER BY q.id ASC
');
$revStmt->execute([$attemptId]);
$reviewRows = $revStmt->fetchAll();

$passed = (int) $attempt['passed'] === 1;

render_portal_header('Assessment Result', 'assessments', $user);
?>

<div class="page-header">
  <div>
    <span class="badge <?= $passed ? 'badge-teal' : 'badge-pink' ?> mb-1">
      <?= $passed ? '✓ Passed Assessment' : '✕ Needs Improvement' ?>
    </span>
    <h1><?= e($attempt['assessment_title']) ?></h1>
    <p class="text-muted">Skill: <?= e($attempt['skill_name']) ?> &bull; Attempted on <?= e(date('d M Y, H:i', strtotime((string) $attempt['attempted_at']))) ?></p>
  </div>
  <div class="btn-row">
    <a href="<?= e(app_url('student/analyzer.php')) ?>" class="btn btn-primary btn-sm">Open Skill Analyzer</a>
    <a href="<?= e(app_url('student/assessments.php')) ?>" class="btn btn-ghost btn-sm">All Assessments</a>
  </div>
</div>

<section class="card <?= $passed ? 'card-accent-teal' : 'card-accent-pink' ?> mb-3">
  <div class="kpi-grid mb-1">
    <div class="kpi-card">
      <span class="kpi-label">Marks Scored</span>
      <span class="kpi-value"><?= (int) $attempt['score'] ?> / <?= (int) $attempt['total_questions'] ?></span>
    </div>
    <div class="kpi-card">
      <span class="kpi-label">Percentage</span>
      <span class="kpi-value is-purple"><?= (int) round((float) $attempt['percentage']) ?>%</span>
    </div>
    <div class="kpi-card">
      <span class="kpi-label">Passing Threshold</span>
      <span class="kpi-value is-pink"><?= (int) $attempt['passing_percentage'] ?>%</span>
    </div>
  </div>
  <?php render_progress_bar((float) $attempt['percentage'], 'Attempt Score', $passed ? 'teal' : 'pink'); ?>
  <div class="btn-row mt-2">
    <a href="<?= e(app_url('student/take_assessment.php?id=' . (int) $attempt['assessment_id'])) ?>" class="btn btn-ghost btn-sm">Retake Assessment</a>
    <a href="<?= e(app_url('student/guidance.php?skill_id=' . (int) $attempt['skill_id'])) ?>" class="btn btn-secondary btn-sm">View <?= e($attempt['skill_name']) ?> Step Guidance</a>
  </div>
</section>

<section>
  <h2>Question-by-Question Review</h2>
  <?php foreach ($reviewRows as $idx => $row): ?>
    <?php
    $optMap = [
        'A' => $row['option_a'],
        'B' => $row['option_b'],
        'C' => $row['option_c'],
        'D' => $row['option_d'],
    ];
    $sel = $row['selected_option'];
    $cor = $row['correct_option'];
    $ok  = (int) $row['is_correct'] === 1;
    ?>
    <article class="card mb-2 <?= $ok ? 'card-accent-teal' : 'card-accent-pink' ?>">
      <div class="card-header">
        <strong>Q<?= $idx + 1 ?>. <?= e($row['question_text']) ?></strong>
        <span class="badge <?= $ok ? 'badge-teal' : 'badge-pink' ?>">
          <?= $ok ? '✓ Correct' : '✕ Incorrect' ?>
        </span>
      </div>
      <p>
        <strong>Your Answer:</strong>
        <?= $sel ? e($sel . '. ' . ($optMap[$sel] ?? '')) : 'Not answered' ?>
      </p>
      <p>
        <strong>Correct Answer:</strong>
        <span class="text-teal"><?= e($cor . '. ' . ($optMap[$cor] ?? '')) ?></span>
      </p>
      <?php if (!empty($row['explanation'])): ?>
        <p class="text-muted mb-1"><strong>Explanation:</strong> <?= e($row['explanation']) ?></p>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</section>

<?php
render_portal_footer();
