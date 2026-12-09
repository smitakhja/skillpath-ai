<?php
/**
 * SkillPath AI — Admin Internship Listings Manager
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user = require_role('admin');
$pdo  = get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save') {
        $id          = (int) ($_POST['internship_id'] ?? 0);
        $title       = trim((string) ($_POST['title'] ?? ''));
        $company     = trim((string) ($_POST['company'] ?? ''));
        $roleName    = trim((string) ($_POST['role_name'] ?? ''));
        $location    = trim((string) ($_POST['location'] ?? 'Remote'));
        $workMode    = in_array($_POST['work_mode'] ?? 'Remote', ['Remote', 'Hybrid', 'On-site'], true)
            ? $_POST['work_mode'] : 'Remote';
        $duration    = trim((string) ($_POST['duration'] ?? ''));
        $stipend     = trim((string) ($_POST['stipend'] ?? ''));
        $reqSkills   = trim((string) ($_POST['required_skills_text'] ?? ''));
        $primaryId   = (int) ($_POST['primary_skill_id'] ?? 0);
        $description = trim((string) ($_POST['description'] ?? ''));
        $rawUrl      = trim((string) ($_POST['apply_url'] ?? ''));
        $applyUrl    = $rawUrl !== '' ? safe_external_url($rawUrl) : null;
        $isActive    = isset($_POST['is_active']) ? 1 : 0;

        if ($rawUrl !== '' && $applyUrl === null) {
            set_flash('error', 'Apply URL must start with http:// or https://.');
            redirect_to('admin/internships.php' . ($id > 0 ? '?edit=' . $id : ''));
        }

        if ($title === '' || $company === '' || $roleName === '' || $duration === '' || $reqSkills === '' || $description === '') {
            set_flash('error', 'Please fill in all required internship fields.');
            redirect_to('admin/internships.php' . ($id > 0 ? '?edit=' . $id : ''));
        }

        if ($id > 0) {
            $upd = $pdo->prepare('
                UPDATE internships
                SET title = ?, company = ?, role_name = ?, location = ?, work_mode = ?, duration = ?,
                    stipend = ?, required_skills_text = ?, primary_skill_id = ?, description = ?, apply_url = ?, is_active = ?
                WHERE id = ?
            ');
            $upd->execute([
                $title, $company, $roleName, $location, $workMode, $duration,
                $stipend, $reqSkills, $primaryId > 0 ? $primaryId : null, $description, $applyUrl, $isActive, $id,
            ]);
            set_flash('success', 'Internship "' . $title . '" updated.');
        } else {
            $ins = $pdo->prepare('
                INSERT INTO internships
                    (title, company, role_name, location, work_mode, duration, stipend, required_skills_text, primary_skill_id, description, apply_url, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $ins->execute([
                $title, $company, $roleName, $location, $workMode, $duration,
                $stipend, $reqSkills, $primaryId > 0 ? $primaryId : null, $description, $applyUrl, $isActive,
            ]);
            set_flash('success', 'Added new internship listing.');
        }
        redirect_to('admin/internships.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['internship_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM internships WHERE id = ?');
        $del->execute([$id]);
        set_flash('success', 'Internship listing deleted.');
        redirect_to('admin/internships.php');
    }
}

$skills = $pdo->query('SELECT id, name FROM skills ORDER BY name ASC')->fetchAll();
$internships = $pdo->query('
    SELECT i.*, s.name AS primary_skill_name
    FROM internships i
    LEFT JOIN skills s ON s.id = i.primary_skill_id
    ORDER BY i.id DESC
')->fetchAll();

$editId   = (int) ($_GET['edit'] ?? 0);
$editItem = null;
if ($editId > 0) {
    $eStmt = $pdo->prepare('SELECT * FROM internships WHERE id = ? LIMIT 1');
    $eStmt->execute([$editId]);
    $editItem = $eStmt->fetch() ?: null;
}

render_portal_header('Internships Manager', 'internships', $user);
?>

<div class="page-header">
  <div>
    <h1>Internship Listings Management</h1>
    <p class="text-muted">Publish, edit, or remove student internship opportunities.</p>
  </div>
</div>

<div class="split-layout">
  <section class="card">
    <h2>Internships (<?= count($internships) ?>)</h2>
    <div tabindex="0" role="region" aria-labelledby="admin-internships-caption" class="table-wrapper">
      <table>
        <caption id="admin-internships-caption">Published and draft internships</caption>
        <thead>
          <tr>
            <th scope="col">Role &amp; Company</th>
            <th scope="col">Mode &amp; Duration</th>
            <th scope="col">Required Skills</th>
            <th scope="col">Status</th>
            <th scope="col">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($internships as $job): ?>
            <tr>
              <th scope="row" data-label="Role">
                <strong><?= e($job['title']) ?></strong>
                <div class="text-muted"><?= e($job['company']) ?> &bull; <?= e($job['location']) ?></div>
              </th>
              <td data-label="Duration">
                <span class="badge badge-purple"><?= e($job['work_mode']) ?></span>
                <div class="text-muted"><?= e($job['duration']) ?></div>
              </td>
              <td data-label="Skills"><?= e($job['required_skills_text']) ?></td>
              <td data-label="Status">
                <span class="badge <?= (int) $job['is_active'] === 1 ? 'badge-teal' : 'badge-pink' ?>">
                  <?= (int) $job['is_active'] === 1 ? 'Active' : 'Closed' ?>
                </span>
              </td>
              <td data-label="Actions">
                <div class="btn-row">
                  <a href="<?= e(app_url('admin/internships.php?edit=' . (int) $job['id'])) ?>" class="btn btn-ghost btn-sm">Edit</a>
                  <form method="POST" action="<?= e(app_url('admin/internships.php')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="internship_id" value="<?= (int) $job['id'] ?>">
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
      <h2><?= $editItem ? 'Edit Internship' : 'Add Internship' ?></h2>
      <?php if ($editItem): ?>
        <a href="<?= e(app_url('admin/internships.php')) ?>" class="btn btn-ghost btn-sm">New</a>
      <?php endif; ?>
    </div>

    <form method="POST" action="<?= e(app_url('admin/internships.php')) ?>" class="form-stack">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="internship_id" value="<?= (int) ($editItem['id'] ?? 0) ?>">

      <div class="field">
        <label for="i_title">Listing Title</label>
        <input type="text" id="i_title" name="title" value="<?= e($editItem['title'] ?? '') ?>" required>
      </div>
      <div class="form-grid-2">
        <div class="field">
          <label for="i_comp">Company</label>
          <input type="text" id="i_comp" name="company" value="<?= e($editItem['company'] ?? '') ?>" required>
        </div>
        <div class="field">
          <label for="i_role">Role Name</label>
          <input type="text" id="i_role" name="role_name" value="<?= e($editItem['role_name'] ?? '') ?>" required>
        </div>
      </div>

      <div class="form-grid-2">
        <div class="field">
          <label for="i_loc">Location</label>
          <input type="text" id="i_loc" name="location" value="<?= e($editItem['location'] ?? 'Remote') ?>" required>
        </div>
        <div class="field">
          <label for="i_mode">Work Mode</label>
          <select id="i_mode" name="work_mode">
            <?php foreach (['Remote', 'Hybrid', 'On-site'] as $m): ?>
              <option value="<?= $m ?>" <?= ($editItem && $editItem['work_mode'] === $m) ? 'selected' : '' ?>><?= $m ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-grid-2">
        <div class="field">
          <label for="i_dur">Duration</label>
          <input type="text" id="i_dur" name="duration" value="<?= e($editItem['duration'] ?? '') ?>" required placeholder="e.g. 3 Months (120 Hours)">
        </div>
        <div class="field">
          <label for="i_stipend">Stipend</label>
          <input type="text" id="i_stipend" name="stipend" value="<?= e($editItem['stipend'] ?? '') ?>" placeholder="e.g. INR 10,000 / month">
        </div>
      </div>

      <div class="field">
        <label for="i_skills">Required Skills (Comma-Separated)</label>
        <input type="text" id="i_skills" name="required_skills_text" value="<?= e($editItem['required_skills_text'] ?? '') ?>" required placeholder="HTML5, CSS3, Core PHP, MySQL">
      </div>

      <div class="field">
        <label for="i_primary">Primary Skill Tag</label>
        <select id="i_primary" name="primary_skill_id">
          <option value="0">-- None --</option>
          <?php foreach ($skills as $sk): ?>
            <option value="<?= (int) $sk['id'] ?>" <?= ($editItem && (int) $editItem['primary_skill_id'] === (int) $sk['id']) ? 'selected' : '' ?>><?= e($sk['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="i_desc">Description</label>
        <textarea id="i_desc" name="description" required><?= e($editItem['description'] ?? '') ?></textarea>
      </div>

      <div class="field">
        <label for="i_url">External Application URL (Optional)</label>
        <input type="url" id="i_url" name="apply_url" value="<?= e($editItem['apply_url'] ?? '') ?>" placeholder="https://...">
      </div>

      <label class="option-label" for="i_active">
        <input type="checkbox" id="i_active" name="is_active" value="1" <?= (!$editItem || (int) $editItem['is_active'] === 1) ? 'checked' : '' ?>>
        <span>Active Listing (Visible to Students)</span>
      </label>

      <button type="submit" class="btn btn-primary"><?= $editItem ? 'Update Internship' : 'Add Internship' ?></button>
    </form>
  </section>
</div>

<?php
render_portal_footer();
