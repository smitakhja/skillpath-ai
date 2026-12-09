<?php
/**
 * SkillPath AI — Administrator Dashboard
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user = require_role('admin');
$pdo  = get_pdo();

$metrics = [
    'students'    => (int) $pdo->query('SELECT COUNT(*) FROM users WHERE role = "student"')->fetchColumn(),
    'active_stud' => (int) $pdo->query('SELECT COUNT(*) FROM users WHERE role = "student" AND status = "active"')->fetchColumn(),
    'skills'      => (int) $pdo->query('SELECT COUNT(*) FROM skills')->fetchColumn(),
    'careers'     => (int) $pdo->query('SELECT COUNT(*) FROM careers')->fetchColumn(),
    'assessments' => (int) $pdo->query('SELECT COUNT(*) FROM assessments')->fetchColumn(),
    'questions'   => (int) $pdo->query('SELECT COUNT(*) FROM assessment_questions')->fetchColumn(),
    'attempts'    => (int) $pdo->query('SELECT COUNT(*) FROM assessment_attempts')->fetchColumn(),
    'lessons'     => (int) $pdo->query('SELECT COUNT(*) FROM learning_lessons')->fetchColumn(),
    'guidance'    => (int) $pdo->query('SELECT COUNT(*) FROM guidance_steps')->fetchColumn(),
    'internships' => (int) $pdo->query('SELECT COUNT(*) FROM internships WHERE is_active = 1')->fetchColumn(),
];

$avgPct = (float) ($pdo->query('SELECT COALESCE(AVG(percentage), 0) FROM assessment_attempts')->fetchColumn() ?: 0);

$recentAttempts = $pdo->query('
    SELECT at.id, at.score, at.total_questions, at.percentage, at.passed, at.attempted_at,
           u.full_name, u.email, a.title AS assessment_title, s.name AS skill_name
    FROM assessment_attempts at
    INNER JOIN users u ON u.id = at.user_id
    INNER JOIN assessments a ON a.id = at.assessment_id
    INNER JOIN skills s ON s.id = a.skill_id
    ORDER BY at.attempted_at DESC, at.id DESC
    LIMIT 6
')->fetchAll();

$recentStudents = $pdo->query('
    SELECT u.id, u.full_name, u.email, u.status, u.created_at, sp.education_level
    FROM users u
    LEFT JOIN student_profiles sp ON sp.user_id = u.id
    WHERE u.role = "student"
    ORDER BY u.created_at DESC, u.id DESC
    LIMIT 5
')->fetchAll();

render_portal_header('Admin Dashboard', 'dashboard', $user);
?>

<div class="page-header">
  <div>
    <h1>Administrator Control Center</h1>
    <p class="text-muted">Manage students, skills, career paths, MCQ assessments, learning content, roadmaps, and internships.</p>
  </div>
  <div class="btn-row">
    <a href="<?= e(app_url('admin/assessments.php')) ?>" class="btn btn-primary btn-sm">+ Manage MCQs</a>
    <a href="<?= e(app_url('admin/learning.php')) ?>" class="btn btn-secondary btn-sm">+ Manage Learning Hub</a>
  </div>
</div>

<section class="kpi-grid" aria-label="Platform statistics">
  <div class="kpi-card">
    <span class="kpi-label">Total Students</span>
    <span class="kpi-value"><?= $metrics['students'] ?></span>
    <span class="kpi-sub"><?= $metrics['active_stud'] ?> active accounts</span>
  </div>
  <div class="kpi-card">
    <span class="kpi-label">Skills &amp; Careers</span>
    <span class="kpi-value is-purple"><?= $metrics['skills'] ?> / <?= $metrics['careers'] ?></span>
    <span class="kpi-sub">Catalog skills / career paths</span>
  </div>
  <div class="kpi-card">
    <span class="kpi-label">Assessments &amp; MCQs</span>
    <span class="kpi-value is-pink"><?= $metrics['assessments'] ?> / <?= $metrics['questions'] ?></span>
    <span class="kpi-sub"><?= $metrics['attempts'] ?> student attempts (<?= (int) round($avgPct) ?>% avg)</span>
  </div>
  <div class="kpi-card">
    <span class="kpi-label">Learning &amp; Internships</span>
    <span class="kpi-value"><?= $metrics['lessons'] ?> / <?= $metrics['internships'] ?></span>
    <span class="kpi-sub"><?= $metrics['guidance'] ?> guidance steps published</span>
  </div>
</section>

<div class="split-layout">
  <section class="card">
    <div class="card-header">
      <h2>Recent Student Assessment Reports</h2>
      <a href="<?= e(app_url('admin/reports.php')) ?>" class="btn btn-ghost btn-sm">View All Reports</a>
    </div>

    <?php if (empty($recentAttempts)): ?>
      <p class="text-muted">No assessment attempts recorded yet.</p>
    <?php else: ?>
      <div tabindex="0" role="region" aria-labelledby="admin-recent-attempts" class="table-wrapper">
        <table>
          <caption id="admin-recent-attempts">Latest MCQ attempts across students</caption>
          <thead>
            <tr>
              <th scope="col">Student</th>
              <th scope="col">Skill</th>
              <th scope="col">Score</th>
              <th scope="col">Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentAttempts as $att): ?>
              <tr>
                <th scope="row" data-label="Student">
                  <strong><?= e($att['full_name']) ?></strong>
                  <div class="text-muted"><?= e($att['assessment_title']) ?></div>
                </th>
                <td data-label="Skill"><?= e($att['skill_name']) ?></td>
                <td data-label="Score"><?= (int) $att['score'] ?>/<?= (int) $att['total_questions'] ?> (<?= (int) round((float) $att['percentage']) ?>%)</td>
                <td data-label="Status">
                  <span class="badge <?= (int) $att['passed'] === 1 ? 'badge-teal' : 'badge-pink' ?>">
                    <?= (int) $att['passed'] === 1 ? '✓ Passed' : '✕ Below Pass' ?>
                  </span>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="card card-accent-purple">
    <div class="card-header">
      <h2>Newest Registered Students</h2>
      <a href="<?= e(app_url('admin/students.php')) ?>" class="btn btn-ghost btn-sm">Manage Students</a>
    </div>
    <?php foreach ($recentStudents as $st): ?>
      <div class="task-row">
        <div>
          <strong><?= e($st['full_name']) ?></strong>
          <div class="text-muted"><?= e($st['email']) ?></div>
          <div class="text-muted"><?= e($st['education_level'] ?: 'Profile pending') ?></div>
        </div>
        <span class="badge <?= $st['status'] === 'active' ? 'badge-teal' : 'badge-pink' ?>">
          <?= e(ucfirst($st['status'])) ?>
        </span>
      </div>
    <?php endforeach; ?>
  </section>
</div>

<section class="card mt-3">
  <h2>Quick Admin Shortcuts</h2>
  <div class="btn-row">
    <a href="<?= e(app_url('admin/skills.php')) ?>" class="btn btn-ghost btn-sm">Add / Edit Skills</a>
    <a href="<?= e(app_url('admin/careers.php')) ?>" class="btn btn-ghost btn-sm">Manage Careers</a>
    <a href="<?= e(app_url('admin/guidance.php')) ?>" class="btn btn-ghost btn-sm">Step-by-Step Guidance</a>
    <a href="<?= e(app_url('admin/roadmaps.php')) ?>" class="btn btn-ghost btn-sm">Manage Roadmap Tasks</a>
    <a href="<?= e(app_url('admin/internships.php')) ?>" class="btn btn-ghost btn-sm">Manage Internships</a>
  </div>
</section>

<?php
render_portal_footer();
