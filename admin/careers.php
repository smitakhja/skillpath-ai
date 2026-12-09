<?php
/**
 * SkillPath AI — Admin Careers & Required Skill Mapping CRUD
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user = require_role('admin');
$pdo  = get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_career') {
        $careerId     = (int) ($_POST['career_id'] ?? 0);
        $title        = trim((string) ($_POST['title'] ?? ''));
        $category     = trim((string) ($_POST['category'] ?? ''));
        $shortSummary = trim((string) ($_POST['short_summary'] ?? ''));
        $description  = trim((string) ($_POST['description'] ?? ''));
        $salaryRange  = trim((string) ($_POST['salary_range'] ?? ''));
        $growth       = trim((string) ($_POST['growth_outlook'] ?? ''));

        if ($title === '' || $category === '' || $shortSummary === '' || $description === '') {
            set_flash('error', 'Career title, category, summary, and description are required.');
            redirect_to('admin/careers.php' . ($careerId > 0 ? '?edit=' . $careerId : ''));
        }

        $slug = make_slug($title);
        if ($careerId > 0) {
            $upd = $pdo->prepare('
                UPDATE careers
                SET title = ?, slug = ?, category = ?, short_summary = ?, description = ?, salary_range = ?, growth_outlook = ?
                WHERE id = ?
            ');
            $upd->execute([$title, $slug . '-' . $careerId, $category, $shortSummary, $description, $salaryRange, $growth, $careerId]);
            set_flash('success', 'Career "' . $title . '" updated.');
        } else {
            $ins = $pdo->prepare('
                INSERT INTO careers (title, slug, category, short_summary, description, salary_range, growth_outlook)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ');
            $ins->execute([$title, $slug . '-' . substr((string) time(), -4), $category, $shortSummary, $description, $salaryRange, $growth]);
            $careerId = (int) $pdo->lastInsertId();
            set_flash('success', 'Created career "' . $title . '". Map required skills below.');
        }
        redirect_to('admin/careers.php?edit=' . $careerId);
    }

    if ($action === 'delete_career') {
        $careerId = (int) ($_POST['career_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM careers WHERE id = ?');
        $del->execute([$careerId]);
        set_flash('success', 'Career deleted.');
        redirect_to('admin/careers.php');
    }

    if ($action === 'add_career_skill') {
        $careerId = (int) ($_POST['career_id'] ?? 0);
        $skillId  = (int) ($_POST['skill_id'] ?? 0);
        $reqLevel = in_array($_POST['required_level'] ?? 'Intermediate', ['Beginner', 'Intermediate', 'Advanced'], true)
            ? $_POST['required_level'] : 'Intermediate';
        $weight   = max(1, min(5, (int) ($_POST['importance_weight'] ?? 3)));

        if ($careerId > 0 && $skillId > 0) {
            $ins = $pdo->prepare('
                INSERT INTO career_skills (career_id, skill_id, required_level, importance_weight)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    required_level = VALUES(required_level),
                    importance_weight = VALUES(importance_weight)
            ');
            $ins->execute([$careerId, $skillId, $reqLevel, $weight]);
            set_flash('success', 'Mapped required skill to career.');
        }
        redirect_to('admin/careers.php?edit=' . $careerId);
    }

    if ($action === 'remove_career_skill') {
        $careerId      = (int) ($_POST['career_id'] ?? 0);
        $careerSkillId = (int) ($_POST['career_skill_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM career_skills WHERE id = ? AND career_id = ?');
        $del->execute([$careerSkillId, $careerId]);
        set_flash('success', 'Removed skill requirement from career.');
        redirect_to('admin/careers.php?edit=' . $careerId);
    }
}

$careers   = $pdo->query('
    SELECT c.*, COUNT(cs.id) AS skill_count
    FROM careers c
    LEFT JOIN career_skills cs ON cs.career_id = c.id
    GROUP BY c.id
    ORDER BY c.id ASC
')->fetchAll();
$allSkills = $pdo->query('SELECT id, name, category FROM skills ORDER BY name ASC')->fetchAll();

$editId     = (int) ($_GET['edit'] ?? 0);
$editCareer = null;
$mappedSkills = [];
if ($editId > 0) {
    $cStmt = $pdo->prepare('SELECT * FROM careers WHERE id = ? LIMIT 1');
    $cStmt->execute([$editId]);
    $editCareer = $cStmt->fetch() ?: null;

    if ($editCareer) {
        $mStmt = $pdo->prepare('
            SELECT cs.id AS career_skill_id, cs.required_level, cs.importance_weight, s.name, s.category
            FROM career_skills cs
            INNER JOIN skills s ON s.id = cs.skill_id
            WHERE cs.career_id = ?
            ORDER BY cs.importance_weight DESC, s.name ASC
        ');
        $mStmt->execute([$editId]);
        $mappedSkills = $mStmt->fetchAll();
    }
}

render_portal_header('Careers & Mapping', 'careers', $user);
?>

<div class="page-header">
  <div>
    <h1>Career Information &amp; Skill Mapping</h1>
    <p class="text-muted">Manage career profiles and configure required skills + importance weights for matching.</p>
  </div>
</div>

<div class="split-layout">
  <section class="card">
    <h2>Careers List (<?= count($careers) ?>)</h2>
    <div tabindex="0" role="region" aria-labelledby="careers-table-caption" class="table-wrapper">
      <table>
        <caption id="careers-table-caption">Configured career tracks</caption>
        <thead>
          <tr>
            <th scope="col">Career</th>
            <th scope="col">Category</th>
            <th scope="col">Required Skills</th>
            <th scope="col">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($careers as $c): ?>
            <tr>
              <th scope="row" data-label="Career">
                <strong><?= e($c['title']) ?></strong>
                <div class="text-muted"><?= e($c['salary_range'] ?: '') ?></div>
              </th>
              <td data-label="Category"><span class="badge badge-purple"><?= e($c['category']) ?></span></td>
              <td data-label="Skills"><?= (int) $c['skill_count'] ?> mapped</td>
              <td data-label="Actions">
                <div class="btn-row">
                  <a href="<?= e(app_url('admin/careers.php?edit=' . (int) $c['id'])) ?>" class="btn btn-ghost btn-sm">Edit &amp; Map</a>
                  <form method="POST" action="<?= e(app_url('admin/careers.php')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_career">
                    <input type="hidden" name="career_id" value="<?= (int) $c['id'] ?>">
                    <button type="submit" class="btn btn-danger-outline btn-sm">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <div class="form-stack">
    <section class="card card-accent-teal">
      <div class="card-header">
        <h2><?= $editCareer ? 'Edit Career' : 'Add New Career' ?></h2>
        <?php if ($editCareer): ?>
          <a href="<?= e(app_url('admin/careers.php')) ?>" class="btn btn-ghost btn-sm">New Career</a>
        <?php endif; ?>
      </div>

      <form method="POST" action="<?= e(app_url('admin/careers.php')) ?>" class="form-stack">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_career">
        <input type="hidden" name="career_id" value="<?= (int) ($editCareer['id'] ?? 0) ?>">

        <div class="field">
          <label for="c_title">Career Title</label>
          <input type="text" id="c_title" name="title" value="<?= e($editCareer['title'] ?? '') ?>" required placeholder="e.g. Full-Stack PHP Developer">
        </div>
        <div class="field">
          <label for="c_cat">Category</label>
          <input type="text" id="c_cat" name="category" value="<?= e($editCareer['category'] ?? '') ?>" required placeholder="e.g. Web Development">
        </div>
        <div class="field">
          <label for="c_sum">Short Summary</label>
          <input type="text" id="c_sum" name="short_summary" value="<?= e($editCareer['short_summary'] ?? '') ?>" required>
        </div>
        <div class="field">
          <label for="c_desc">Full Description</label>
          <textarea id="c_desc" name="description" required><?= e($editCareer['description'] ?? '') ?></textarea>
        </div>
        <div class="form-grid-2">
          <div class="field">
            <label for="c_sal">Salary Range</label>
            <input type="text" id="c_sal" name="salary_range" value="<?= e($editCareer['salary_range'] ?? '') ?>" placeholder="INR 3.5L - 8.0L / yr">
          </div>
          <div class="field">
            <label for="c_grow">Growth Outlook</label>
            <input type="text" id="c_grow" name="growth_outlook" value="<?= e($editCareer['growth_outlook'] ?? '') ?>" placeholder="High Demand">
          </div>
        </div>
        <button type="submit" class="btn btn-primary"><?= $editCareer ? 'Update Career' : 'Create Career' ?></button>
      </form>
    </section>

    <?php if ($editCareer): ?>
      <section class="card card-accent-purple">
        <h2>Required Skills for <?= e($editCareer['title']) ?></h2>

        <?php if (!empty($mappedSkills)): ?>
          <div class="mb-2">
            <?php foreach ($mappedSkills as $ms): ?>
              <div class="task-row">
                <div>
                  <strong><?= e($ms['name']) ?></strong>
                  <div class="text-muted">Required: <?= e($ms['required_level']) ?> &bull; Weight: <?= (int) $ms['importance_weight'] ?>/5</div>
                </div>
                <form method="POST" action="<?= e(app_url('admin/careers.php')) ?>" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="remove_career_skill">
                  <input type="hidden" name="career_id" value="<?= (int) $editCareer['id'] ?>">
                  <input type="hidden" name="career_skill_id" value="<?= (int) $ms['career_skill_id'] ?>">
                  <button type="submit" class="btn btn-danger-outline btn-sm">Remove</button>
                </form>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="POST" action="<?= e(app_url('admin/careers.php')) ?>" class="form-stack">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add_career_skill">
          <input type="hidden" name="career_id" value="<?= (int) $editCareer['id'] ?>">

          <div class="field">
            <label for="map_skill">Skill</label>
            <select id="map_skill" name="skill_id" required>
              <?php foreach ($allSkills as $sk): ?>
                <option value="<?= (int) $sk['id'] ?>"><?= e($sk['name']) ?> (<?= e($sk['category']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-grid-2">
            <div class="field">
              <label for="map_lvl">Required Level</label>
              <select id="map_lvl" name="required_level">
                <option value="Beginner">Beginner</option>
                <option value="Intermediate" selected>Intermediate</option>
                <option value="Advanced">Advanced</option>
              </select>
            </div>
            <div class="field">
              <label for="map_wt">Weight (1–5)</label>
              <input type="number" id="map_wt" name="importance_weight" min="1" max="5" value="4" required>
            </div>
          </div>
          <button type="submit" class="btn btn-secondary">Map Skill to Career</button>
        </form>
      </section>
    <?php endif; ?>
  </div>
</div>

<?php
render_portal_footer();
