<?php
/**
 * SkillPath AI — Optional AI Career Mentor
 * Works offline via Core PHP rule logic, or connects to an optional LLM API when configured.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/ai_mentor.php';

$user   = require_role('student');
$pdo    = get_pdo();
$userId = (int) $user['id'];

$question = 'Analyze my current skills and tell me what to focus on this week for my top career match.';
$result   = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $preset   = trim((string) ($_POST['prompt_preset'] ?? ''));
    $customQ  = trim((string) ($_POST['question'] ?? ''));
    $question = $preset !== '' ? $preset : ($customQ !== '' ? $customQ : $question);
    $result   = generate_mentor_advice($pdo, $userId, $question);
} else {
    $result = generate_mentor_advice($pdo, $userId, $question);
}

render_portal_header('AI Career Mentor', 'mentor', $user);
?>

<div class="page-header">
  <div>
    <h1>Career Mentor Assistant</h1>
    <p class="text-muted">Personalized guidance generated from your live profile, MCQ scores, and career gaps.</p>
  </div>
  <span class="badge <?= AI_API_KEY !== '' ? 'badge-teal' : 'badge-purple' ?>">
    Mode: <?= e($result['mode']) ?>
  </span>
</div>

<div class="split-layout">
  <section class="card card-accent-teal">
    <h2>Ask Your Career Mentor</h2>
    <p class="text-muted">Pick a quick prompt or ask your own question below.</p>

    <form method="POST" action="<?= e(app_url('student/ai_mentor.php')) ?>" class="btn-row mb-2">
      <?= csrf_field() ?>
      <button type="submit" name="prompt_preset" value="What should I study this week to improve my weak skills?" class="btn btn-ghost btn-sm">
        Weekly Study Focus
      </button>
      <button type="submit" name="prompt_preset" value="How can I prepare for a software or PHP internship?" class="btn btn-ghost btn-sm">
        Internship Readiness
      </button>
      <button type="submit" name="prompt_preset" value="Which career path fits my current strengths best?" class="btn btn-ghost btn-sm">
        Career Fit Advice
      </button>
    </form>

    <form method="POST" action="<?= e(app_url('student/ai_mentor.php')) ?>" class="form-stack">
      <?= csrf_field() ?>
      <div class="field">
        <label for="question">Your Career or Learning Question</label>
        <textarea id="question" name="question" required><?= e($question) ?></textarea>
      </div>
      <div>
        <button type="submit" class="btn btn-primary">Get Personalized Guidance</button>
      </div>
    </form>

    <div class="mt-3">
      <h3>Mentor Guidance</h3>
      <div class="mentor-reply"><?= e($result['answer']) ?></div>
    </div>
  </section>

  <aside class="card card-accent-purple">
    <h2>Suggested Learning Resources</h2>
    <p class="text-muted">Matched directly to your improvement areas and missing career skills.</p>

    <div class="form-stack">
      <?php foreach ($result['suggested_resources'] as $res): ?>
        <article class="card">
          <div class="card-header">
            <span class="badge badge-purple"><?= e($res['lesson_type']) ?> &bull; <?= e($res['skill_name']) ?></span>
            <span class="badge badge-muted"><?= (int) $res['duration_minutes'] ?>m</span>
          </div>
          <h3><?= e($res['title']) ?></h3>
          <a href="<?= e(app_url('student/lesson_view.php?id=' . (int) $res['id'])) ?>" class="btn btn-primary btn-sm">
            Open Resource
          </a>
        </article>
      <?php endforeach; ?>
    </div>

    <div class="alert alert-info mt-2 mb-1">
      <span class="alert-icon" aria-hidden="true">ℹ</span>
      <span>
        Optional AI API support: Leave <code>AI_API_KEY</code> blank to run 100% locally in XAMPP via PHP rule logic,
        or set <code>SKILLPATH_AI_API_KEY</code> in <code>config/app.php</code> for live LLM replies.
      </span>
    </div>
  </aside>
</div>

<?php
render_portal_footer();
