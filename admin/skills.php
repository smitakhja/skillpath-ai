<?php
/**
 * SkillPath AI — Admin Skills Catalog CRUD
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user = require_role('admin');
$pdo  = get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save') {
        $skillId     = (int) ($_POST['skill_id'] ?? 0);
        $name        = trim((string) ($_POST['name'] ?? ''));
        $category    = trim((string) ($_POST['category'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));

        if ($name === '' || $category === '' || $description === '') {
            set_flash('error', 'Skill name, category, and description are required.');
            redirect_to('admin/skills.php' . ($skillId > 0 ? '?edit=' . $skillId : ''));
        }

        $slug = make_slug($name);
        if ($skillId > 0) {
            $upd = $pdo->prepare('UPDATE skills SET name = ?, slug = ?, category = ?, description = ? WHERE id = ?');
            $upd->execute([$name, $slug . '-' . $skillId, $category, $description, $skillId]);
            set_flash('success', 'Skill "' . $name . '" updated.');
        } else {
            $ins = $pdo->prepare('INSERT INTO skills (name, slug, category, description) VALUES (?, ?, ?, ?)');
            $ins->execute([$name, $slug . '-' . substr((string) time(), -4), $category, $description]);
            set_flash('success', 'Added new skill "' . $name . '".');
        }
        redirect_to('admin/skills.php');
    }

    if ($action === 'delete') {
        $skillId = (int) ($_POST['skill_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM skills WHERE id = ?');
        $del->execute([$skillId]);
        set_flash('success', 'Skill deleted from catalog.');
        redirect_to('admin/skills.php');
    }
}

$editId    = (int) ($_GET['edit'] ?? 0);
$editSkill = null;
if ($editId > 0) {
    $eStmt = $pdo->prepare('SELECT * FROM skills WHERE id = ? LIMIT 1');
    $eStmt->execute([$editId]);
    $editSkill = $eStmt->fetch() ?: null;
}

$skills = $pdo->query('
    SELECT s.*, COUNT(DISTINCT us.user_id) AS student_count, COUNT(DISTINCT a.id) AS quiz_count
    FROM skills s
    LEFT JOIN user_skills us ON us.skill_id = s.id
    LEFT JOIN assessments a ON a.skill_id = s.id
    GROUP BY s.id
    ORDER BY s.category ASC, s.name ASC
')->fetchAll();

render_portal_header('Skills Catalog', 'skills', $user);
?>

<div class="page-header">
  <div>
    <h1>Skills Catalog Management</h1>
    <p class="text-muted">Add, edit, or delete skills available to students, assessments, careers, and Learning Hub tracks.</p>
  </div>
</div>

<div class="split-layout">
  <section class="card">
    <h2>All Skills (<?= count($skills) ?>)</h2>
    <div tabindex="0" role="region" aria-labelledby="skills-table-caption" class="table-wrapper">
      <table>
        <caption id="skills-table-caption">Skills catalog</caption>
        <thead>
          <tr>
            <th scope="col">Skill</th>
            <th scope="col">Category</th>
            <th scope="col">Usage</th>
            <th scope="col">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($skills as $sk): ?>
            <tr>
              <th scope="row" data-label="Skill">
                <strong><?= e($sk['name']) ?></strong>
                <div class="text-muted"><?= e(mb_strimwidth((string) $sk['description'], 0, 80, '...')) ?></div>
              </th>
              <td data-label="Category"><span class="badge badge-purple"><?= e($sk['category']) ?></span></td>
              <td data-label="Usage"><?= (int) $sk['student_count'] ?> students &bull; <?= (int) $sk['quiz_count'] ?> quizzes</td>
              <td data-label="Actions">
                <div class="btn-row">
                  <a href="<?= e(app_url('admin/skills.php?edit=' . (int) $sk['id'])) ?>" class="btn btn-ghost btn-sm">Edit</a>
                  <form method="POST" action="<?= e(app_url('admin/skills.php')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="skill_id" value="<?= (int) $sk['id'] ?>">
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

  <section class="card card-accent-teal">
    <div class="card-header">
      <h2><?= $editSkill ? 'Edit Skill' : 'Add New Skill' ?></h2>
      <?php if ($editSkill): ?>
        <a href="<?= e(app_url('admin/skills.php')) ?>" class="btn btn-ghost btn-sm">New Skill</a>
      <?php endif; ?>
    </div>

    <form method="POST" action="<?= e(app_url('admin/skills.php')) ?>" class="form-stack">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="skill_id" value="<?= (int) ($editSkill['id'] ?? 0) ?>">

      <div class="field">
        <label for="skill_name">Skill Name</label>
        <input type="text" id="skill_name" name="name" value="<?= e($editSkill['name'] ?? '') ?>" required placeholder="e.g. REST APIs">
      </div>

      <div class="field">
        <label for="skill_category">Category</label>
        <input type="text" id="skill_category" name="category" value="<?= e($editSkill['category'] ?? '') ?>" required placeholder="e.g. Frontend, Backend, Database, Data">
      </div>

      <div class="field">
        <label for="skill_desc">Description</label>
        <textarea id="skill_desc" name="description" required placeholder="Briefly describe what students learn in this skill..."><?= e($editSkill['description'] ?? '') ?></textarea>
      </div>

      <button type="submit" class="btn btn-primary">
        <?= $editSkill ? 'Update Skill' : 'Add Skill' ?>
      </button>
    </form>
  </section>
</div>

<?php
render_portal_footer();
