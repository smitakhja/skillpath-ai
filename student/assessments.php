<?php
/**
 * SkillPath AI — Student MCQ Skill Assessments & History
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user   = require_role('student');
$pdo    = get_pdo();
$userId = (int) $user['id'];

// Fetch active assessments with question count and student's best score
$assessStmt = $pdo->prepare('
    SELECT a.id, a.title, a.description, a.duration_minutes, a.passing_percentage,
           s.name AS skill_name, s.category,
           COUNT(DISTINCT q.id) AS question_count,
           MAX(at.percentage) AS best_percentage,
           COUNT(DISTINCT at.id) AS attempts_taken
    FROM assessments a
    INNER JOIN skills s ON s.id = a.skill_id
    LEFT JOIN assessment_questions q ON q.assessment_id = a.id
    LEFT JOIN assessment_attempts at ON at.assessment_id = a.id AND at.user_id = ?
    WHERE a.is_active = 1
    GROUP BY a.id
    HAVING question_count > 0
    ORDER BY s.name ASC
');
$assessStmt->execute([$userId]);
$assessments = $assessStmt->fetchAll();

// Fetch full attempt history
$histStmt = $pdo->prepare('
    SELECT at.id AS attempt_id, at.score, at.total_questions, at.percentage,
           at.passed, at.attempted_at, a.title AS assessment_title, s.name AS skill_name
    FROM assessment_attempts at
    INNER JOIN assessments a ON a.id = at.assessment_id
    INNER JOIN skills s ON s.id = a.skill_id
    WHERE at.user_id = ?
    ORDER BY at.attempted_at DESC, at.id DESC
');
$histStmt->execute([$userId]);
$history = $histStmt->fetchAll();

render_portal_header('MCQ Assessments', 'assessments', $user);
?>

<div class="page-header">
  <div>
    <h1>MCQ Skill Assessments</h1>
    <p class="text-muted">Verify your practical knowledge across key technical skills. Answers are graded securely on the server.</p>
  </div>
  <a href="<?= e(app_url('student/analyzer.php')) ?>" class="btn btn-secondary btn-sm">View Skill Analysis</a>
</div>

<section class="mb-3">
  <h2>Available Skill Assessments</h2>
  <?php if (empty($assessments)): ?>
    <div class="card">
      <p class="text-muted">No active assessments with questions are published right now.</p>
    </div>
  <?php else: ?>
    <div class="grid-3">
      <?php foreach ($assessments as $as): ?>
        <article class="card">
          <div class="card-header">
            <span class="badge badge-purple"><?= e($as['skill_name']) ?></span>
            <span class="badge badge-muted"><?= (int) $as['question_count'] ?> MCQs &bull; <?= (int) $as['duration_minutes'] ?>m</span>
          </div>
          <h3><?= e($as['title']) ?></h3>
          <p class="text-muted"><?= e($as['description']) ?></p>
          <p class="text-muted">Pass mark: <strong><?= (int) $as['passing_percentage'] ?>%</strong></p>

          <?php if ($as['best_percentage'] !== null): ?>
            <?php render_progress_bar((float) $as['best_percentage'], 'Best Score (' . (int) $as['attempts_taken'] . ' attempt' . ((int) $as['attempts_taken'] > 1 ? 's' : '') . ')', (float) $as['best_percentage'] >= (int) $as['passing_percentage'] ? 'teal' : 'pink'); ?>
          <?php endif; ?>

          <div class="btn-row mt-2">
            <a href="<?= e(app_url('student/take_assessment.php?id=' . (int) $as['id'])) ?>" class="btn btn-primary btn-sm">
              <?= $as['attempts_taken'] > 0 ? 'Retake Quiz' : 'Start Assessment' ?>
            </a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<section class="card">
  <h2>Assessment History (<?= count($history) ?>)</h2>
  <?php if (empty($history)): ?>
    <p class="text-muted">No assessment attempts recorded yet. Pick a skill quiz above to begin!</p>
  <?php else: ?>
    <div tabindex="0" role="region" aria-labelledby="history-caption" class="table-wrapper">
      <table>
        <caption id="history-caption">Your past MCQ assessment attempts</caption>
        <thead>
          <tr>
            <th scope="col">Skill</th>
            <th scope="col">Assessment</th>
            <th scope="col">Marks</th>
            <th scope="col">Percentage</th>
            <th scope="col">Result</th>
            <th scope="col">Date</th>
            <th scope="col">Review</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($history as $row): ?>
            <tr>
              <th scope="row" data-label="Skill"><?= e($row['skill_name']) ?></th>
              <td data-label="Assessment"><?= e($row['assessment_title']) ?></td>
              <td data-label="Marks"><?= (int) $row['score'] ?> / <?= (int) $row['total_questions'] ?></td>
              <td data-label="Percentage"><strong><?= (int) round((float) $row['percentage']) ?>%</strong></td>
              <td data-label="Result">
                <span class="badge <?= (int) $row['passed'] === 1 ? 'badge-teal' : 'badge-pink' ?>">
                  <?= (int) $row['passed'] === 1 ? '✓ Passed' : '✕ Needs Review' ?>
                </span>
              </td>
              <td data-label="Date"><?= e(date('d M Y, H:i', strtotime((string) $row['attempted_at']))) ?></td>
              <td data-label="Review">
                <a href="<?= e(app_url('student/assessment_result.php?attempt_id=' . (int) $row['attempt_id'])) ?>" class="btn btn-ghost btn-sm">View Answers</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php
render_portal_footer();
