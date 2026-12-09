<?php
/**
 * SkillPath AI — Admin Student Assessment Reports
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user = require_role('admin');
$pdo  = get_pdo();

$skillFilter  = (int) ($_GET['skill_id'] ?? 0);
$statusFilter = trim((string) ($_GET['status'] ?? ''));

$skills = $pdo->query('SELECT id, name FROM skills ORDER BY name ASC')->fetchAll();

// Per-assessment aggregate summary
$summaryRows = $pdo->query('
    SELECT a.id, a.title, s.name AS skill_name,
           COUNT(at.id) AS total_attempts,
           SUM(CASE WHEN at.passed = 1 THEN 1 ELSE 0 END) AS pass_count,
           ROUND(COALESCE(AVG(at.percentage), 0), 1) AS avg_percentage
    FROM assessments a
    INNER JOIN skills s ON s.id = a.skill_id
    LEFT JOIN assessment_attempts at ON at.assessment_id = a.id
    GROUP BY a.id
    ORDER BY total_attempts DESC, s.name ASC
')->fetchAll();

// Detailed student attempts list
$sql = '
    SELECT at.*, u.full_name, u.email, a.title AS assessment_title, s.name AS skill_name
    FROM assessment_attempts at
    INNER JOIN users u ON u.id = at.user_id
    INNER JOIN assessments a ON a.id = at.assessment_id
    INNER JOIN skills s ON s.id = a.skill_id
    WHERE 1=1
';
$params = [];

if ($skillFilter > 0) {
    $sql .= ' AND s.id = ?';
    $params[] = $skillFilter;
}
if ($statusFilter === 'passed') {
    $sql .= ' AND at.passed = 1';
} elseif ($statusFilter === 'failed') {
    $sql .= ' AND at.passed = 0';
}

$sql .= ' ORDER BY at.attempted_at DESC, at.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$attempts = $stmt->fetchAll();

render_portal_header('Assessment Reports', 'reports', $user);
?>

<div class="page-header">
  <div>
    <h1>Student Assessment Reports</h1>
    <p class="text-muted">Monitor assessment pass rates, average marks, and individual student quiz performance.</p>
  </div>
</div>

<section class="card mb-3">
  <h2>Assessment Performance Overview</h2>
  <div tabindex="0" role="region" aria-labelledby="summary-report-caption" class="table-wrapper">
    <table>
      <caption id="summary-report-caption">Summary metrics per assessment</caption>
      <thead>
        <tr>
          <th scope="col">Assessment</th>
          <th scope="col">Skill</th>
          <th scope="col">Attempts</th>
          <th scope="col">Passed</th>
          <th scope="col">Average Score</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($summaryRows as $sr): ?>
          <tr>
            <th scope="row" data-label="Assessment"><?= e($sr['title']) ?></th>
            <td data-label="Skill"><span class="badge badge-purple"><?= e($sr['skill_name']) ?></span></td>
            <td data-label="Attempts"><?= (int) $sr['total_attempts'] ?></td>
            <td data-label="Passed"><?= (int) $sr['pass_count'] ?></td>
            <td data-label="Average"><strong><?= e((string) $sr['avg_percentage']) ?>%</strong></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<search>
  <form method="GET" action="<?= e(app_url('admin/reports.php')) ?>" class="filter-bar">
    <div class="field">
      <label for="skill_id">Filter by Skill</label>
      <select id="skill_id" name="skill_id">
        <option value="0">All Skills</option>
        <?php foreach ($skills as $sk): ?>
          <option value="<?= (int) $sk['id'] ?>" <?= $skillFilter === (int) $sk['id'] ? 'selected' : '' ?>><?= e($sk['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="status">Result Status</label>
      <select id="status" name="status">
        <option value="">All Results</option>
        <option value="passed" <?= $statusFilter === 'passed' ? 'selected' : '' ?>>Passed Only</option>
        <option value="failed" <?= $statusFilter === 'failed' ? 'selected' : '' ?>>Needs Review Only</option>
      </select>
    </div>
    <div class="btn-row">
      <button type="submit" class="btn btn-primary">Filter</button>
      <a href="<?= e(app_url('admin/reports.php')) ?>" class="btn btn-ghost">Reset</a>
    </div>
  </form>
</search>

<section class="card">
  <h2>Detailed Student Attempts (<?= count($attempts) ?>)</h2>
  <?php if (empty($attempts)): ?>
    <p class="text-muted">No assessment attempts matched your filter.</p>
  <?php else: ?>
    <div tabindex="0" role="region" aria-labelledby="attempt-report-caption" class="table-wrapper">
      <table>
        <caption id="attempt-report-caption">Individual student MCQ results</caption>
        <thead>
          <tr>
            <th scope="col">Student</th>
            <th scope="col">Skill &amp; Assessment</th>
            <th scope="col">Score</th>
            <th scope="col">Percentage</th>
            <th scope="col">Outcome</th>
            <th scope="col">Date</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($attempts as $at): ?>
            <tr>
              <th scope="row" data-label="Student">
                <strong><?= e($at['full_name']) ?></strong>
                <div class="text-muted"><?= e($at['email']) ?></div>
              </th>
              <td data-label="Assessment">
                <strong><?= e($at['skill_name']) ?></strong>
                <div class="text-muted"><?= e($at['assessment_title']) ?></div>
              </td>
              <td data-label="Score"><?= (int) $at['score'] ?> / <?= (int) $at['total_questions'] ?></td>
              <td data-label="Percentage"><strong><?= (int) round((float) $at['percentage']) ?>%</strong></td>
              <td data-label="Outcome">
                <span class="badge <?= (int) $at['passed'] === 1 ? 'badge-teal' : 'badge-pink' ?>">
                  <?= (int) $at['passed'] === 1 ? '✓ Passed' : '✕ Needs Review' ?>
                </span>
              </td>
              <td data-label="Date"><?= e(date('d M Y, H:i', strtotime((string) $at['attempted_at']))) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php
render_portal_footer();
