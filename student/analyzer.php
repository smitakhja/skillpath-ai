<?php
/**
 * SkillPath AI — Student Skill Analyzer (Rule-Based PHP Report)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/analyzer.php';

$user     = require_role('student');
$pdo      = get_pdo();
$analysis = analyze_student_skills($pdo, (int) $user['id']);

render_portal_header('Skill Analyzer', 'analyzer', $user);
?>

<div class="page-header">
  <div>
    <h1>Student Skill Analyzer</h1>
    <p class="text-muted">Rule-based analysis combining your declared proficiency levels and verified MCQ assessment scores.</p>
  </div>
  <div class="btn-row">
    <a href="<?= e(app_url('student/careers.php')) ?>" class="btn btn-primary btn-sm">Match Careers</a>
    <a href="<?= e(app_url('student/assessments.php')) ?>" class="btn btn-ghost btn-sm">Retake Quizzes</a>
  </div>
</div>

<section class="kpi-grid">
  <div class="kpi-card">
    <span class="kpi-label">Overall Readiness</span>
    <span class="kpi-value"><?= $analysis['overall_score'] ?>%</span>
    <span class="kpi-sub">Combined score</span>
  </div>
  <div class="kpi-card">
    <span class="kpi-label">Strengths</span>
    <span class="kpi-value"><?= count($analysis['strengths']) ?></span>
    <span class="kpi-sub">Quiz score 75%+</span>
  </div>
  <div class="kpi-card">
    <span class="kpi-label">Developing</span>
    <span class="kpi-value is-purple"><?= count($analysis['developing']) ?></span>
    <span class="kpi-sub">Quiz score 55–74%</span>
  </div>
  <div class="kpi-card">
    <span class="kpi-label">Needs Improvement</span>
    <span class="kpi-value is-pink"><?= count($analysis['needs_improvement']) ?></span>
    <span class="kpi-sub">Focus areas</span>
  </div>
</section>

<div class="grid-2 mb-3">
  <section class="card card-accent-teal">
    <h2>Identified Strengths</h2>
    <?php if (empty($analysis['strengths'])): ?>
      <p class="text-muted">Score 75% or above in any skill MCQ assessment to establish verified strengths.</p>
    <?php else: ?>
      <ul>
        <?php foreach ($analysis['strengths'] as $st): ?>
          <li class="mb-1">
            <strong><?= e($st['skill_name']) ?></strong>
            <span class="badge badge-teal">✓ <?= (int) round((float) $st['latest_percentage']) ?>%</span>
            <div class="text-muted"><?= e($st['insight']) ?></div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="card card-accent-pink">
    <h2>Skills Needing Improvement</h2>
    <?php if (empty($analysis['needs_improvement'])): ?>
      <p class="text-muted">Great work! No critical gaps found among your tracked skills.</p>
    <?php else: ?>
      <ul>
        <?php foreach ($analysis['needs_improvement'] as $wk): ?>
          <li class="mb-1">
            <strong><?= e($wk['skill_name']) ?></strong>
            <span class="badge badge-pink">▲ <?= $wk['latest_percentage'] !== null ? (int) round((float) $wk['latest_percentage']) . '%' : e($wk['proficiency_level']) ?></span>
            <div class="text-muted"><?= e($wk['insight']) ?></div>
            <div class="btn-row mt-1">
              <a href="<?= e(app_url('student/learning_hub.php?skill_id=' . (int) $wk['skill_id'])) ?>" class="btn btn-ghost btn-sm">Study Notes &amp; Videos</a>
              <a href="<?= e(app_url('student/guidance.php?skill_id=' . (int) $wk['skill_id'])) ?>" class="btn btn-secondary btn-sm">Step Guidance</a>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>

<section class="card mb-3">
  <h2>PHP Rule Engine Recommendations</h2>
  <ul>
    <?php foreach ($analysis['recommendations'] as $rec): ?>
      <li class="mb-1"><?= e($rec) ?></li>
    <?php endforeach; ?>
  </ul>
</section>

<section class="card">
  <h2>Detailed Skill Breakdown</h2>
  <?php if (empty($analysis['skill_rows'])): ?>
    <p class="text-muted">No skills selected or assessed yet. Start by adding skills in <a href="<?= e(app_url('student/skills.php')) ?>">My Skills</a>.</p>
  <?php else: ?>
    <div tabindex="0" role="region" aria-labelledby="analyzer-table-caption" class="table-wrapper">
      <table>
        <caption id="analyzer-table-caption">Complete skill evaluation matrix</caption>
        <thead>
          <tr>
            <th scope="col">Skill</th>
            <th scope="col">Declared Level</th>
            <th scope="col">Latest Quiz</th>
            <th scope="col">Best Quiz</th>
            <th scope="col">Readiness</th>
            <th scope="col">Status</th>
            <th scope="col">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($analysis['skill_rows'] as $row): ?>
            <?php
            $badgeClass = match ($row['status_tone']) {
                'teal'   => 'badge-teal',
                'purple' => 'badge-purple',
                'pink'   => 'badge-pink',
                'amber'  => 'badge-amber',
                default  => 'badge-muted',
            };
            ?>
            <tr>
              <th scope="row" data-label="Skill">
                <strong><?= e($row['skill_name']) ?></strong>
                <div class="text-muted"><?= e($row['category']) ?></div>
              </th>
              <td data-label="Declared Level"><?= e($row['proficiency_level']) ?></td>
              <td data-label="Latest Quiz">
                <?= $row['latest_percentage'] !== null ? (int) round((float) $row['latest_percentage']) . '%' : 'Not taken' ?>
              </td>
              <td data-label="Best Quiz">
                <?= $row['best_percentage'] !== null ? (int) round((float) $row['best_percentage']) . '%' : '—' ?>
              </td>
              <td data-label="Readiness"><?= (int) $row['readiness_score'] ?>%</td>
              <td data-label="Status">
                <span class="badge <?= $badgeClass ?>"><?= e($row['status_label']) ?></span>
              </td>
              <td data-label="Action">
                <a href="<?= e(app_url('student/guidance.php?skill_id=' . (int) $row['skill_id'])) ?>" class="btn btn-ghost btn-sm">Practice Steps</a>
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
