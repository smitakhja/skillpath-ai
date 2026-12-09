<?php
/**
 * SkillPath AI — Student Internship Listings
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user   = require_role('student');
$pdo    = get_pdo();
$userId = (int) $user['id'];

$modeFilter  = trim((string) ($_GET['mode'] ?? ''));
$searchQuery = trim((string) ($_GET['q'] ?? ''));

// Fetch student's own skill names for highlighting match badges
$mySkillStmt = $pdo->prepare('
    SELECT LOWER(s.name) AS skill_name
    FROM user_skills us
    INNER JOIN skills s ON s.id = us.skill_id
    WHERE us.user_id = ?
');
$mySkillStmt->execute([$userId]);
$mySkillNames = $mySkillStmt->fetchAll(PDO::FETCH_COLUMN);

$sql = '
    SELECT i.*, s.name AS primary_skill_name
    FROM internships i
    LEFT JOIN skills s ON s.id = i.primary_skill_id
    WHERE i.is_active = 1
';
$params = [];

if (in_array($modeFilter, ['Remote', 'Hybrid', 'On-site'], true)) {
    $sql .= ' AND i.work_mode = ?';
    $params[] = $modeFilter;
}
if ($searchQuery !== '') {
    $sql .= ' AND (i.title LIKE ? OR i.company LIKE ? OR i.required_skills_text LIKE ?)';
    $like = '%' . $searchQuery . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= ' ORDER BY i.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$internships = $stmt->fetchAll();

render_portal_header('Internship Listings', 'internships', $user);
?>

<div class="page-header">
  <div>
    <h1>Internship Opportunities</h1>
    <p class="text-muted">Explore curated beginner-friendly internships matched against your SkillPath AI profile.</p>
  </div>
</div>

<search>
  <form method="GET" action="<?= e(app_url('student/internships.php')) ?>" class="filter-bar">
    <div class="field">
      <label for="q">Search Role, Company, or Skill</label>
      <input type="search" id="q" name="q" value="<?= e($searchQuery) ?>" placeholder="e.g. PHP, MySQL, Frontend...">
    </div>
    <div class="field">
      <label for="mode">Work Mode</label>
      <select id="mode" name="mode">
        <option value="">All Modes</option>
        <?php foreach (['Remote', 'Hybrid', 'On-site'] as $m): ?>
          <option value="<?= e($m) ?>" <?= $modeFilter === $m ? 'selected' : '' ?>><?= e($m) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="btn-row">
      <button type="submit" class="btn btn-primary">Filter</button>
      <a href="<?= e(app_url('student/internships.php')) ?>" class="btn btn-ghost">Reset</a>
    </div>
  </form>
</search>

<?php if (empty($internships)): ?>
  <div class="card">
    <p class="text-muted">No active internships matched your filter.</p>
  </div>
<?php else: ?>
  <div class="grid-2">
    <?php foreach ($internships as $job): ?>
      <?php
      $reqTokens = array_filter(array_map('trim', explode(',', (string) $job['required_skills_text'])));
      $matchedCount = 0;
      foreach ($reqTokens as $tok) {
          if (in_array(strtolower($tok), $mySkillNames, true)) {
              $matchedCount++;
          }
      }
      $applyUrl = safe_external_url($job['apply_url'] ?? '');
      ?>
      <article class="card">
        <div class="card-header">
          <span class="badge badge-purple"><?= e($job['work_mode']) ?> &bull; <?= e($job['duration']) ?></span>
          <?php if ($matchedCount > 0): ?>
            <span class="badge badge-teal">✓ <?= $matchedCount ?> / <?= count($reqTokens) ?> Skills Matched</span>
          <?php endif; ?>
        </div>

        <h2><?= e($job['title']) ?></h2>
        <p>
          <strong><?= e($job['company']) ?></strong> &bull; <?= e($job['role_name']) ?> &bull; <?= e($job['location']) ?>
        </p>
        <p class="text-muted"><?= e($job['description']) ?></p>

        <div class="chip-list mb-2">
          <?php foreach ($reqTokens as $tok): ?>
            <?php $has = in_array(strtolower($tok), $mySkillNames, true); ?>
            <span class="badge <?= $has ? 'badge-teal' : 'badge-muted' ?>">
              <?= $has ? '✓ ' : '' ?><?= e($tok) ?>
            </span>
          <?php endforeach; ?>
        </div>

        <div class="card-header">
          <span class="text-muted">Stipend: <strong><?= e($job['stipend'] ?: 'Certificate / Unpaid') ?></strong></span>
          <?php if ($applyUrl): ?>
            <a href="<?= e($applyUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">Apply Now ↗</a>
          <?php else: ?>
            <span class="badge badge-amber">Apply via Campus Placement Cell</span>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php
render_portal_footer();
