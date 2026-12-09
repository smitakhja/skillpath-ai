<?php
/**
 * SkillPath AI — Dedicated Learning Hub
 * Videos, Study Notes, Tutorials, and Practical Examples by Category/Skill.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user   = require_role('student');
$pdo    = get_pdo();
$userId = (int) $user['id'];

$skillFilter = (int) ($_GET['skill_id'] ?? 0);
$catFilter   = trim((string) ($_GET['category'] ?? ''));
$typeFilter  = trim((string) ($_GET['type'] ?? ''));
$levelFilter = trim((string) ($_GET['level'] ?? ''));
$searchQuery = trim((string) ($_GET['q'] ?? ''));

$skills     = $pdo->query('SELECT id, name, category FROM skills ORDER BY name ASC')->fetchAll();
$categories = $pdo->query('SELECT DISTINCT category FROM learning_topics ORDER BY category ASC')->fetchAll(PDO::FETCH_COLUMN);

$sql = '
    SELECT l.*, t.title AS topic_title, t.category, s.id AS skill_id, s.name AS skill_name,
           lp.status AS progress_status
    FROM learning_lessons l
    INNER JOIN learning_topics t ON t.id = l.topic_id
    INNER JOIN skills s ON s.id = t.skill_id
    LEFT JOIN lesson_progress lp ON lp.lesson_id = l.id AND lp.user_id = ?
    WHERE l.is_published = 1
';
$params = [$userId];

if ($skillFilter > 0) {
    $sql .= ' AND s.id = ?';
    $params[] = $skillFilter;
}
if ($catFilter !== '') {
    $sql .= ' AND t.category = ?';
    $params[] = $catFilter;
}
if (in_array($typeFilter, ['Video', 'Note', 'Tutorial', 'Example'], true)) {
    $sql .= ' AND l.lesson_type = ?';
    $params[] = $typeFilter;
}
if (in_array($levelFilter, ['Beginner', 'Intermediate', 'Advanced'], true)) {
    $sql .= ' AND l.level = ?';
    $params[] = $levelFilter;
}
if ($searchQuery !== '') {
    $sql .= ' AND (l.title LIKE ? OR l.study_notes LIKE ? OR s.name LIKE ?)';
    $like = '%' . $searchQuery . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= ' ORDER BY t.sort_order ASC, l.step_order ASC, l.id ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$lessons = $stmt->fetchAll();

$completedCount = count(array_filter($lessons, static fn(array $r): bool => $r['progress_status'] === 'completed'));

render_portal_header('Learning Hub', 'learning', $user);
?>

<div class="page-header">
  <div>
    <h1>Learning Hub</h1>
    <p class="text-muted">Explore curated videos, study notes, tutorials, and practical code examples across HTML, CSS, PHP, MySQL, and more.</p>
  </div>
  <span class="badge badge-teal">✓ <?= $completedCount ?> / <?= count($lessons) ?> Shown Lessons Completed</span>
</div>

<search>
  <form method="GET" action="<?= e(app_url('student/learning_hub.php')) ?>" class="filter-bar">
    <div class="field">
      <label for="q">Keyword Search</label>
      <input type="search" id="q" name="q" value="<?= e($searchQuery) ?>" placeholder="Search PHP, PDO, Flexbox, SQL...">
    </div>

    <div class="field">
      <label for="category">Category</label>
      <select id="category" name="category">
        <option value="">All Categories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= e($cat) ?>" <?= $catFilter === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field">
      <label for="skill_id">Skill</label>
      <select id="skill_id" name="skill_id">
        <option value="0">All Skills</option>
        <?php foreach ($skills as $sk): ?>
          <option value="<?= (int) $sk['id'] ?>" <?= $skillFilter === (int) $sk['id'] ? 'selected' : '' ?>><?= e($sk['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field">
      <label for="type">Resource Type</label>
      <select id="type" name="type">
        <option value="">All Types</option>
        <?php foreach (['Video', 'Note', 'Tutorial', 'Example'] as $tp): ?>
          <option value="<?= e($tp) ?>" <?= $typeFilter === $tp ? 'selected' : '' ?>><?= e($tp) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field">
      <label for="level">Level</label>
      <select id="level" name="level">
        <option value="">All Levels</option>
        <?php foreach (['Beginner', 'Intermediate', 'Advanced'] as $lv): ?>
          <option value="<?= e($lv) ?>" <?= $levelFilter === $lv ? 'selected' : '' ?>><?= e($lv) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="btn-row">
      <button type="submit" class="btn btn-primary">Filter</button>
      <a href="<?= e(app_url('student/learning_hub.php')) ?>" class="btn btn-ghost">Reset</a>
    </div>
  </form>
</search>

<?php if (empty($lessons)): ?>
  <div class="card">
    <p class="text-muted">No lessons matched your current filter criteria. Try resetting filters above.</p>
  </div>
<?php else: ?>
  <div class="grid-2">
    <?php foreach ($lessons as $lesson): ?>
      <?php
      $isDone    = $lesson['progress_status'] === 'completed';
      $typeTone  = match ($lesson['lesson_type']) {
          'Video'    => 'badge-pink',
          'Note'     => 'badge-purple',
          'Tutorial' => 'badge-teal',
          default    => 'badge-amber',
      };
      ?>
      <article class="card <?= $isDone ? 'card-accent-teal' : '' ?>">
        <div class="card-header">
          <div class="chip-list">
            <span class="badge <?= $typeTone ?>"><?= e($lesson['lesson_type']) ?></span>
            <span class="badge badge-muted"><?= e($lesson['category']) ?> &bull; <?= e($lesson['skill_name']) ?></span>
          </div>
          <?php if ($isDone): ?>
            <span class="badge badge-teal">✓ Completed</span>
          <?php else: ?>
            <span class="badge badge-muted"><?= e($lesson['level']) ?></span>
          <?php endif; ?>
        </div>

        <h3><?= e($lesson['title']) ?></h3>
        <p class="text-muted">
          <?= e(mb_strimwidth((string) $lesson['study_notes'], 0, 150, '...')) ?>
        </p>

        <div class="card-header mt-2">
          <span class="text-muted">Duration: <strong><?= (int) $lesson['duration_minutes'] ?> min</strong> &bull; Topic: <?= e($lesson['topic_title']) ?></span>
          <a href="<?= e(app_url('student/lesson_view.php?id=' . (int) $lesson['id'])) ?>" class="btn btn-primary btn-sm">
            Open Lesson
          </a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php
render_portal_footer();
