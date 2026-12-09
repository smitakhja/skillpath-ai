<?php
/**
 * SkillPath AI — Landing Page
 * Tagline: Your Skills. Your Future. Your Path.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$pdo = get_pdo();

// Fetch live platform counts for the landing overview
$stats = [
    'skills'      => (int) $pdo->query('SELECT COUNT(*) FROM skills')->fetchColumn(),
    'assessments' => (int) $pdo->query('SELECT COUNT(*) FROM assessments WHERE is_active = 1')->fetchColumn(),
    'careers'     => (int) $pdo->query('SELECT COUNT(*) FROM careers')->fetchColumn(),
    'lessons'     => (int) $pdo->query('SELECT COUNT(*) FROM learning_lessons WHERE is_published = 1')->fetchColumn(),
    'internships' => (int) $pdo->query('SELECT COUNT(*) FROM internships WHERE is_active = 1')->fetchColumn(),
];

$featuredCareers = $pdo->query('SELECT title, category, short_summary, salary_range FROM careers ORDER BY id ASC LIMIT 4')->fetchAll();

render_public_header('Home — Smart Learning & Career Guidance', 'home');
?>

<section class="hero-section">
  <div class="container hero-grid">
    <div>
      <div class="hero-eyebrow">
        <span aria-hidden="true">◆</span>
        <span><?= e(APP_SUBTITLE) ?></span>
      </div>
      <h1 class="hero-title">
        Discover Your Strengths.<br>
        <span class="hero-gradient-text"><?= e(APP_TAGLINE) ?></span>
      </h1>
      <p class="hero-lead">
        SkillPath AI helps BCA and tech students evaluate their real skill levels through interactive MCQ assessments,
        analyze skill gaps without guesswork, match with high-demand tech careers, and follow structured weekly
        learning roadmaps with videos, notes, and step-by-step guidance.
      </p>
      <div class="btn-row">
        <a href="<?= e(app_url('register.php')) ?>" class="btn btn-primary">Create Student Account</a>
        <a href="<?= e(app_url('login.php')) ?>" class="btn btn-ghost">Login to Portal</a>
      </div>
    </div>

    <aside class="hero-panel" aria-label="Platform highlights">
      <h2>Live Platform Overview</h2>
      <p class="text-muted">Explore curated tech skills, quizzes, and guided career tracks ready inside SkillPath AI.</p>

      <div class="kpi-grid mb-2">
        <div class="kpi-card">
          <span class="kpi-label">Skills Tracked</span>
          <span class="kpi-value"><?= $stats['skills'] ?></span>
        </div>
        <div class="kpi-card">
          <span class="kpi-label">MCQ Quizzes</span>
          <span class="kpi-value is-purple"><?= $stats['assessments'] ?></span>
        </div>
        <div class="kpi-card">
          <span class="kpi-label">Career Paths</span>
          <span class="kpi-value is-pink"><?= $stats['careers'] ?></span>
        </div>
        <div class="kpi-card">
          <span class="kpi-label">Learning Lessons</span>
          <span class="kpi-value"><?= $stats['lessons'] ?></span>
        </div>
      </div>

      <?php render_progress_bar(100, 'Core PHP + MySQL System Readiness', 'teal'); ?>
      <p class="text-muted mt-2 mb-1">
        Includes <strong><?= $stats['internships'] ?></strong> active internship listings and an offline-ready Career Mentor.
      </p>
    </aside>
  </div>
</section>

<section class="workflow-strip">
  <div class="container">
    <h2>Complete Student Journey Workflow</h2>
    <p class="text-muted mb-2">Follow a clear, guided path from account creation to job-ready competence.</p>
    <ol class="workflow-steps">
      <li class="workflow-step">
        <span class="workflow-num">1</span>
        <h3>Register &amp; Profile</h3>
        <p class="text-muted">Create your student profile with education, interests, and weekly study goals.</p>
      </li>
      <li class="workflow-step">
        <span class="workflow-num">2</span>
        <h3>Select Skills</h3>
        <p class="text-muted">Choose technical skills and set Beginner, Intermediate, or Advanced levels.</p>
      </li>
      <li class="workflow-step">
        <span class="workflow-num">3</span>
        <h3>MCQ Assessment</h3>
        <p class="text-muted">Take skill quizzes scored securely by PHP with instant question review.</p>
      </li>
      <li class="workflow-step">
        <span class="workflow-num">4</span>
        <h3>Skill Analyzer</h3>
        <p class="text-muted">Identify strengths and improvement areas using deterministic PHP analysis.</p>
      </li>
      <li class="workflow-step">
        <span class="workflow-num">5</span>
        <h3>Career Matching</h3>
        <p class="text-muted">Discover matching careers, compatibility percentages, and missing skills.</p>
      </li>
      <li class="workflow-step">
        <span class="workflow-num">6</span>
        <h3>Learn &amp; Track</h3>
        <p class="text-muted">Use the Learning Hub, Step-by-Step Guidance, and Weekly Roadmap tracker.</p>
      </li>
    </ol>
  </div>
</section>

<section class="section-block">
  <div class="container">
    <div class="card-header">
      <div>
        <h2>Featured Tech Career Paths</h2>
        <p class="text-muted mb-1">Match your skill profile against industry roles curated for graduates.</p>
      </div>
      <a href="<?= e(app_url('register.php')) ?>" class="btn btn-secondary btn-sm">Check Your Match %</a>
    </div>

    <div class="grid-2">
      <?php foreach ($featuredCareers as $career): ?>
        <article class="card">
          <div class="card-header">
            <h3><?= e($career['title']) ?></h3>
            <span class="badge badge-purple"><?= e($career['category']) ?></span>
          </div>
          <p><?= e($career['short_summary']) ?></p>
          <?php if (!empty($career['salary_range'])): ?>
            <span class="badge badge-teal">Typical Range: <?= e($career['salary_range']) ?></span>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php
render_public_footer();
