<?php
/**
 * SkillPath AI — Career Matching & Gap Analysis
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/career_matcher.php';
require_once __DIR__ . '/../includes/roadmap_generator.php';

$user   = require_role('student');
$pdo    = get_pdo();
$userId = (int) $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'generate_roadmap') {
    verify_csrf();
    $careerId = (int) ($_POST['career_id'] ?? 0);
    if ($careerId > 0) {
        try {
            $roadmapId = generate_student_roadmap($pdo, $userId, $careerId);
            set_flash('success', 'Personalized weekly learning roadmap generated! Start completing Week 1 tasks.');
            redirect_to('student/roadmap.php?id=' . $roadmapId);
        } catch (Throwable $e) {
            set_flash('error', 'Unable to generate roadmap for that career.');
        }
    }
    redirect_to('student/careers.php');
}

$matches = match_student_careers($pdo, $userId);

render_portal_header('Career Matching', 'careers', $user);
?>

<div class="page-header">
  <div>
    <h1>Career Matching</h1>
    <p class="text-muted">Careers ranked by compatibility with your skill levels, MCQ verification, and profile interests.</p>
  </div>
  <a href="<?= e(app_url('student/skills.php')) ?>" class="btn btn-ghost btn-sm">Update My Skills</a>
</div>

<div class="form-stack">
  <?php foreach ($matches as $index => $match): ?>
    <?php
    $career  = $match['career'];
    $pct     = (int) $match['match_percentage'];
    $tone    = $pct >= 75 ? 'teal' : ($pct >= 45 ? 'purple' : 'pink');
    ?>
    <article class="card <?= $index === 0 ? 'card-accent-teal' : '' ?>">
      <div class="card-header">
        <div>
          <div class="btn-row mb-1">
            <span class="badge badge-purple"><?= e($career['category']) ?></span>
            <?php if ($index === 0): ?>
              <span class="badge badge-teal">★ Top Career Match</span>
            <?php endif; ?>
            <?php if ($match['interest_aligned']): ?>
              <span class="badge badge-teal">✓ Aligns with Your Interests</span>
            <?php endif; ?>
          </div>
          <h2><?= e($career['title']) ?></h2>
        </div>

        <div class="btn-row">
          <span class="badge badge-<?= $tone ?>"><?= $pct ?>% Match</span>
          <form method="POST" action="<?= e(app_url('student/careers.php')) ?>" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="generate_roadmap">
            <input type="hidden" name="career_id" value="<?= (int) $career['id'] ?>">
            <button type="submit" class="btn btn-primary btn-sm">Generate Learning Roadmap</button>
          </form>
        </div>
      </div>

      <p><?= e($career['description']) ?></p>

      <?php render_progress_bar($pct, 'Career Compatibility Score', $tone); ?>

      <div class="btn-row mt-1 mb-2 text-muted">
        <?php if (!empty($career['salary_range'])): ?>
          <span><strong>Salary Range:</strong> <?= e($career['salary_range']) ?></span>
        <?php endif; ?>
        <?php if (!empty($career['growth_outlook'])): ?>
          <span>&bull; <strong>Outlook:</strong> <?= e($career['growth_outlook']) ?></span>
        <?php endif; ?>
      </div>

      <div class="grid-3">
        <div>
          <h3>Required Skills</h3>
          <div class="chip-list">
            <?php foreach ($match['required_skills'] as $rs): ?>
              <span class="badge badge-muted"><?= e($rs['skill_name']) ?> (<?= e($rs['required_level']) ?>)</span>
            <?php endforeach; ?>
          </div>
        </div>

        <div>
          <h3 class="text-teal">Matched &amp; Level-Up</h3>
          <?php if (empty($match['matched_skills']) && empty($match['level_up_skills'])): ?>
            <p class="text-muted">None matched yet.</p>
          <?php else: ?>
            <div class="chip-list">
              <?php foreach ($match['matched_skills'] as $ok): ?>
                <span class="badge badge-teal">✓ <?= e($ok['skill_name']) ?> (<?= e($ok['current_level']) ?>)</span>
              <?php endforeach; ?>
              <?php foreach ($match['level_up_skills'] as $lu): ?>
                <span class="badge badge-amber">▲ <?= e($lu['skill_name']) ?>: <?= e($lu['current_level']) ?> → <?= e($lu['required_level']) ?></span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <div>
          <h3 class="text-pink">Missing Skills</h3>
          <?php if (empty($match['missing_skills'])): ?>
            <span class="badge badge-teal">✓ All required skills covered!</span>
          <?php else: ?>
            <div class="chip-list">
              <?php foreach ($match['missing_skills'] as $ms): ?>
                <a href="<?= e(app_url('student/learning_hub.php?skill_id=' . (int) $ms['skill_id'])) ?>" class="badge badge-pink">
                  + Learn <?= e($ms['skill_name']) ?> (<?= e($ms['required_level']) ?>)
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="alert alert-info mt-2 mb-1">
        <span class="alert-icon" aria-hidden="true">ℹ</span>
        <span><strong>Improvement Suggestion:</strong> <?= e($match['suggestion']) ?></span>
      </div>
    </article>
  <?php endforeach; ?>
</div>

<?php
render_portal_footer();
