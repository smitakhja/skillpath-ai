<?php
/**
 * SkillPath AI — Student Dashboard
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/analyzer.php';
require_once __DIR__ . '/../includes/career_matcher.php';

$user   = require_role('student');
$pdo    = get_pdo();
$userId = (int) $user['id'];

// Profile completeness calculation
$profStmt = $pdo->prepare('SELECT * FROM student_profiles WHERE user_id = ? LIMIT 1');
$profStmt->execute([$userId]);
$profile = $profStmt->fetch() ?: [];

$profileFields = ['phone', 'location', 'education_level', 'institution', 'field_of_study', 'graduation_year', 'interests', 'learning_goals', 'bio'];
$filledCount = 0;
foreach ($profileFields as $pf) {
    if (!empty(trim((string) ($profile[$pf] ?? '')))) {
        $filledCount++;
    }
}
$profilePct = (int) round(($filledCount / count($profileFields)) * 100);

// Skill analysis & career matching
$analysis   = analyze_student_skills($pdo, $userId);
$careerList = match_student_careers($pdo, $userId);
$topCareers = array_slice($careerList, 0, 3);

// Assessment summary
$activeAssessments = (int) $pdo->query('SELECT COUNT(*) FROM assessments WHERE is_active = 1')->fetchColumn();
$latestAttemptStmt = $pdo->prepare('
    SELECT at.id, at.score, at.total_questions, at.percentage, at.passed, at.attempted_at,
           a.title AS assessment_title, s.name AS skill_name
    FROM assessment_attempts at
    INNER JOIN assessments a ON a.id = at.assessment_id
    INNER JOIN skills s ON s.id = a.skill_id
    WHERE at.user_id = ?
    ORDER BY at.attempted_at DESC, at.id DESC
    LIMIT 3
');
$latestAttemptStmt->execute([$userId]);
$recentAttempts = $latestAttemptStmt->fetchAll();

// Learning & roadmap progress
$roadmapStmt = $pdo->prepare('SELECT id, title FROM roadmaps WHERE user_id = ? ORDER BY updated_at DESC, id DESC LIMIT 1');
$roadmapStmt->execute([$userId]);
$activeRoadmap = $roadmapStmt->fetch();

$roadmapDone  = 0;
$roadmapTotal = 0;
if ($activeRoadmap) {
    $taskCountStmt = $pdo->prepare('
        SELECT COUNT(*) AS total,
               SUM(CASE WHEN is_completed = 1 THEN 1 ELSE 0 END) AS done
        FROM roadmap_tasks
        WHERE roadmap_id = ?
    ');
    $taskCountStmt->execute([(int) $activeRoadmap['id']]);
    $counts       = $taskCountStmt->fetch();
    $roadmapTotal = (int) ($counts['total'] ?? 0);
    $roadmapDone  = (int) ($counts['done'] ?? 0);
}
$roadmapPct = $roadmapTotal > 0 ? (int) round(($roadmapDone / $roadmapTotal) * 100) : 0;

$lessonsDoneStmt = $pdo->prepare('SELECT COUNT(*) FROM lesson_progress WHERE user_id = ? AND status = "completed"');
$lessonsDoneStmt->execute([$userId]);
$lessonsDone = (int) $lessonsDoneStmt->fetchColumn();
$totalLessons = (int) $pdo->query('SELECT COUNT(*) FROM learning_lessons WHERE is_published = 1')->fetchColumn();

// Recommended learning content targeting gap/missing skills
$gapSkillIds = array_map(static fn(array $r): int => (int) $r['skill_id'], $analysis['needs_improvement']);
if (empty($gapSkillIds) && !empty($topCareers[0]['missing_skills'])) {
    $gapSkillIds = array_map(static fn(array $m): int => (int) $m['skill_id'], $topCareers[0]['missing_skills']);
}

if (!empty($gapSkillIds)) {
    $ph = implode(',', array_fill(0, count($gapSkillIds), '?'));
    $recStmt = $pdo->prepare("
        SELECT l.id, l.title, l.lesson_type, l.level, l.duration_minutes, s.name AS skill_name
        FROM learning_lessons l
        INNER JOIN learning_topics t ON t.id = l.topic_id
        INNER JOIN skills s ON s.id = t.skill_id
        WHERE l.is_published = 1 AND t.skill_id IN ($ph)
        ORDER BY FIELD(l.level, 'Beginner', 'Intermediate', 'Advanced'), l.step_order ASC
        LIMIT 4
    ");
    $recStmt->execute($gapSkillIds);
    $recommendedLessons = $recStmt->fetchAll();
} else {
    $recommendedLessons = $pdo->query("
        SELECT l.id, l.title, l.lesson_type, l.level, l.duration_minutes, s.name AS skill_name
        FROM learning_lessons l
        INNER JOIN learning_topics t ON t.id = l.topic_id
        INNER JOIN skills s ON s.id = t.skill_id
        WHERE l.is_published = 1
        ORDER BY l.id ASC
        LIMIT 4
    ")->fetchAll();
}

render_portal_header('Student Dashboard', 'dashboard', $user);
?>

<div class="page-header">
  <div>
    <h1>Welcome back, <?= e($user['full_name']) ?></h1>
    <p class="text-muted">
      <?= e($profile['education_level'] ?? 'BCA Student') ?>
      <?php if (!empty($profile['institution'])): ?>
        &bull; <?= e($profile['institution']) ?>
      <?php endif; ?>
    </p>
  </div>
  <div class="btn-row">
    <a href="<?= e(app_url('student/assessments.php')) ?>" class="btn btn-primary btn-sm">Take MCQ Assessment</a>
    <a href="<?= e(app_url('student/roadmap.php')) ?>" class="btn btn-secondary btn-sm">Open Roadmap</a>
  </div>
</div>

<section class="kpi-grid" aria-label="Student key metrics">
  <div class="kpi-card">
    <span class="kpi-label">Skill Readiness</span>
    <span class="kpi-value"><?= $analysis['overall_score'] ?>%</span>
    <span class="kpi-sub"><?= $analysis['selected_count'] ?> skills selected</span>
  </div>
  <div class="kpi-card">
    <span class="kpi-label">Assessment Status</span>
    <span class="kpi-value is-purple"><?= $analysis['assessed_count'] ?> / <?= $activeAssessments ?></span>
    <span class="kpi-sub">Skill quizzes attempted</span>
  </div>
  <div class="kpi-card">
    <span class="kpi-label">Top Career Match</span>
    <span class="kpi-value is-pink"><?= $topCareers ? $topCareers[0]['match_percentage'] . '%' : '0%' ?></span>
    <span class="kpi-sub"><?= $topCareers ? e($topCareers[0]['career']['title']) : 'Add skills to match' ?></span>
  </div>
  <div class="kpi-card">
    <span class="kpi-label">Learning Progress</span>
    <span class="kpi-value"><?= $roadmapPct ?>%</span>
    <span class="kpi-sub"><?= $lessonsDone ?>/<?= $totalLessons ?> lessons completed</span>
  </div>
</section>

<div class="split-layout">
  <div class="form-stack">
    <section class="card card-accent-teal">
      <div class="card-header">
        <h2>Skill Analysis Summary</h2>
        <a href="<?= e(app_url('student/analyzer.php')) ?>" class="btn btn-ghost btn-sm">Full Report</a>
      </div>
      <?php render_progress_bar($analysis['overall_score'], 'Overall Skill Readiness', 'teal'); ?>

      <div class="grid-2 mt-2">
        <div>
          <h3 class="text-teal">Strengths (<?= count($analysis['strengths']) ?>)</h3>
          <?php if (empty($analysis['strengths'])): ?>
            <p class="text-muted">Score 75%+ on skill quizzes to unlock verified strengths.</p>
          <?php else: ?>
            <div class="chip-list">
              <?php foreach ($analysis['strengths'] as $st): ?>
                <span class="badge badge-teal">✓ <?= e($st['skill_name']) ?> (<?= (int) round((float) $st['latest_percentage']) ?>%)</span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
        <div>
          <h3 class="text-pink">Needs Improvement (<?= count($analysis['needs_improvement']) ?>)</h3>
          <?php if (empty($analysis['needs_improvement'])): ?>
            <p class="text-muted">No critical weak skills detected right now.</p>
          <?php else: ?>
            <div class="chip-list">
              <?php foreach ($analysis['needs_improvement'] as $wk): ?>
                <span class="badge badge-pink">▲ <?= e($wk['skill_name']) ?></span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <?php if (!empty($analysis['recommendations'])): ?>
        <div class="mt-2">
          <h3>Recommended Next Focus</h3>
          <ul>
            <?php foreach (array_slice($analysis['recommendations'], 0, 2) as $rec): ?>
              <li><?= e($rec) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
    </section>

    <section class="card">
      <div class="card-header">
        <h2>Recommended Careers</h2>
        <a href="<?= e(app_url('student/careers.php')) ?>" class="btn btn-ghost btn-sm">Explore All</a>
      </div>

      <?php foreach ($topCareers as $match): ?>
        <div class="mb-2">
          <div class="card-header mb-1">
            <strong><?= e($match['career']['title']) ?></strong>
            <span class="badge <?= $match['match_percentage'] >= 70 ? 'badge-teal' : 'badge-purple' ?>">
              <?= $match['match_percentage'] ?>% Match
            </span>
          </div>
          <?php render_progress_bar($match['match_percentage'], '', $match['match_percentage'] >= 70 ? 'teal' : 'purple'); ?>
          <p class="text-muted mt-1"><?= e($match['suggestion']) ?></p>
        </div>
      <?php endforeach; ?>
    </section>
  </div>

  <div class="form-stack">
    <section class="card card-accent-purple">
      <div class="card-header">
        <h2>Profile Summary</h2>
        <a href="<?= e(app_url('student/profile.php')) ?>" class="btn btn-ghost btn-sm">Edit Profile</a>
      </div>
      <?php render_progress_bar($profilePct, 'Profile Completion', 'purple'); ?>
      <p class="mt-2"><strong>Goal:</strong> <?= e($profile['learning_goals'] ?: 'Set your target learning goal in My Profile.') ?></p>
      <p><strong>Interests:</strong> <?= e($profile['interests'] ?: 'Not specified yet') ?></p>
      <p class="mb-1"><strong>Weekly Study Target:</strong> <?= (int) ($profile['weekly_hours'] ?? 8) ?> hours/week</p>
    </section>

    <section class="card">
      <div class="card-header">
        <h2>Learning Roadmap Progress</h2>
        <a href="<?= e(app_url('student/roadmap.php')) ?>" class="btn btn-ghost btn-sm">Track Tasks</a>
      </div>
      <?php if ($activeRoadmap): ?>
        <p><strong><?= e($activeRoadmap['title']) ?></strong></p>
        <?php render_progress_bar($roadmapPct, "$roadmapDone of $roadmapTotal weekly tasks completed", 'teal'); ?>
      <?php else: ?>
        <p class="text-muted">No personalized roadmap generated yet.</p>
        <a href="<?= e(app_url('student/roadmap.php')) ?>" class="btn btn-primary btn-sm">Generate Roadmap</a>
      <?php endif; ?>
    </section>

    <section class="card">
      <div class="card-header">
        <h2>Recent MCQ Attempts</h2>
        <a href="<?= e(app_url('student/assessments.php')) ?>" class="btn btn-ghost btn-sm">History</a>
      </div>
      <?php if (empty($recentAttempts)): ?>
        <p class="text-muted">You have not attempted any MCQ assessment yet.</p>
      <?php else: ?>
        <?php foreach ($recentAttempts as $att): ?>
          <div class="task-row">
            <div>
              <strong><?= e($att['skill_name']) ?></strong>
              <div class="text-muted"><?= e($att['assessment_title']) ?></div>
            </div>
            <div class="btn-row">
              <span class="badge <?= (int) $att['passed'] === 1 ? 'badge-teal' : 'badge-pink' ?>">
                <?= (int) $att['passed'] === 1 ? '✓' : '✕' ?> <?= (int) round((float) $att['percentage']) ?>%
              </span>
              <a href="<?= e(app_url('student/assessment_result.php?attempt_id=' . (int) $att['id'])) ?>" class="btn btn-ghost btn-sm">Review</a>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>
  </div>
</div>

<section class="card mt-3">
  <div class="card-header">
    <h2>Recommended Learning Content</h2>
    <a href="<?= e(app_url('student/learning_hub.php')) ?>" class="btn btn-ghost btn-sm">Open Learning Hub</a>
  </div>
  <div class="grid-2">
    <?php foreach ($recommendedLessons as $lesson): ?>
      <article class="card">
        <div class="card-header">
          <span class="badge badge-purple"><?= e($lesson['lesson_type']) ?> &bull; <?= e($lesson['skill_name']) ?></span>
          <span class="badge badge-muted"><?= e($lesson['level']) ?> &bull; <?= (int) $lesson['duration_minutes'] ?>m</span>
        </div>
        <h3><?= e($lesson['title']) ?></h3>
        <a href="<?= e(app_url('student/lesson_view.php?id=' . (int) $lesson['id'])) ?>" class="btn btn-primary btn-sm">Start Lesson</a>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<?php
render_portal_footer();
