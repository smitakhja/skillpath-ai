<?php
/**
 * SkillPath AI — Student Skill Management
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user   = require_role('student');
$pdo    = get_pdo();
$userId = (int) $user['id'];

$allowedLevels = ['Beginner', 'Intermediate', 'Advanced'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add_or_update') {
        $skillId     = (int) ($_POST['skill_id'] ?? 0);
        $proficiency = (string) ($_POST['proficiency_level'] ?? 'Beginner');
        $targetLevel = (string) ($_POST['target_level'] ?? 'Intermediate');

        if ($skillId <= 0 || !in_array($proficiency, $allowedLevels, true) || !in_array($targetLevel, $allowedLevels, true)) {
            set_flash('error', 'Please select a valid skill and proficiency level.');
            redirect_to('student/skills.php');
        }

        // Verify skill exists
        $sCheck = $pdo->prepare('SELECT id, name FROM skills WHERE id = ? LIMIT 1');
        $sCheck->execute([$skillId]);
        $skillRow = $sCheck->fetch();
        if (!$skillRow) {
            set_flash('error', 'Selected skill does not exist.');
            redirect_to('student/skills.php');
        }

        $upsert = $pdo->prepare('
            INSERT INTO user_skills (user_id, skill_id, proficiency_level, target_level)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                proficiency_level = VALUES(proficiency_level),
                target_level = VALUES(target_level)
        ');
        $upsert->execute([$userId, $skillId, $proficiency, $targetLevel]);
        set_flash('success', 'Saved "' . $skillRow['name'] . '" at ' . $proficiency . ' level.');
        redirect_to('student/skills.php');
    }

    if ($action === 'remove') {
        $userSkillId = (int) ($_POST['user_skill_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM user_skills WHERE id = ? AND user_id = ?');
        $del->execute([$userSkillId, $userId]);
        set_flash('success', 'Skill removed from your profile.');
        redirect_to('student/skills.php');
    }
}

$allSkills = $pdo->query('SELECT * FROM skills ORDER BY category ASC, name ASC')->fetchAll();

$myStmt = $pdo->prepare('
    SELECT us.id AS user_skill_id, us.skill_id, us.proficiency_level, us.target_level, us.updated_at,
           s.name, s.category, s.description
    FROM user_skills us
    INNER JOIN skills s ON s.id = us.skill_id
    WHERE us.user_id = ?
    ORDER BY s.name ASC
');
$myStmt->execute([$userId]);
$mySkills = $myStmt->fetchAll();

$ownedSkillIds = array_map(static fn(array $r): int => (int) $r['skill_id'], $mySkills);

render_portal_header('My Skills', 'skills', $user);
?>

<div class="page-header">
  <div>
    <h1>Skill Management</h1>
    <p class="text-muted">Add technical skills to your profile and track your current vs target proficiency levels.</p>
  </div>
  <a href="<?= e(app_url('student/assessments.php')) ?>" class="btn btn-secondary btn-sm">Next: Take MCQ Quiz</a>
</div>

<div class="split-layout">
  <section class="card">
    <div class="card-header">
      <h2>Your Selected Skills (<?= count($mySkills) ?>)</h2>
    </div>

    <?php if (empty($mySkills)): ?>
      <p class="text-muted">You haven't added any skills yet. Choose a skill on the right to start building your skill profile.</p>
    <?php else: ?>
      <div tabindex="0" role="region" aria-labelledby="my-skills-caption" class="table-wrapper">
        <table>
          <caption id="my-skills-caption">Selected skills and proficiency levels</caption>
          <thead>
            <tr>
              <th scope="col">Skill</th>
              <th scope="col">Current Level</th>
              <th scope="col">Target</th>
              <th scope="col">Update / Remove</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($mySkills as $ms): ?>
              <tr>
                <th scope="row" data-label="Skill">
                  <strong><?= e($ms['name']) ?></strong>
                  <div class="text-muted"><?= e($ms['category']) ?></div>
                </th>
                <td data-label="Current Level">
                  <?php
                  $tone = match ($ms['proficiency_level']) {
                      'Advanced'     => 'badge-teal',
                      'Intermediate' => 'badge-purple',
                      default        => 'badge-amber',
                  };
                  ?>
                  <span class="badge <?= $tone ?>"><?= e($ms['proficiency_level']) ?></span>
                </td>
                <td data-label="Target"><?= e($ms['target_level']) ?></td>
                <td data-label="Actions">
                  <form method="POST" action="<?= e(app_url('student/skills.php')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_or_update">
                    <input type="hidden" name="skill_id" value="<?= (int) $ms['skill_id'] ?>">
                    <input type="hidden" name="target_level" value="<?= e($ms['target_level']) ?>">
                    <label class="visually-hidden" for="lvl-<?= (int) $ms['user_skill_id'] ?>">Level for <?= e($ms['name']) ?></label>
                    <select id="lvl-<?= (int) $ms['user_skill_id'] ?>" name="proficiency_level">
                      <?php foreach ($allowedLevels as $lvl): ?>
                        <option value="<?= e($lvl) ?>" <?= $ms['proficiency_level'] === $lvl ? 'selected' : '' ?>><?= e($lvl) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm">Update</button>
                  </form>

                  <form method="POST" action="<?= e(app_url('student/skills.php')) ?>" class="inline-form mt-1">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="user_skill_id" value="<?= (int) $ms['user_skill_id'] ?>">
                    <button type="submit" class="btn btn-danger-outline btn-sm">Remove</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="card card-accent-teal">
    <h2>Add Skill to Profile</h2>
    <p class="text-muted">Select any skill from the SkillPath AI catalog and choose your current proficiency.</p>

    <form method="POST" action="<?= e(app_url('student/skills.php')) ?>" class="form-stack">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_or_update">

      <div class="field">
        <label for="skill_id">Choose Skill</label>
        <select id="skill_id" name="skill_id" required>
          <option value="">-- Select a skill --</option>
          <?php foreach ($allSkills as $sk): ?>
            <option value="<?= (int) $sk['id'] ?>">
              <?= e($sk['name']) ?> (<?= e($sk['category']) ?>)<?= in_array((int) $sk['id'], $ownedSkillIds, true) ? ' [Already Added]' : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="proficiency_level">Current Proficiency Level</label>
        <select id="proficiency_level" name="proficiency_level" required>
          <?php foreach ($allowedLevels as $lvl): ?>
            <option value="<?= e($lvl) ?>"><?= e($lvl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="target_level">Target Mastery Level</label>
        <select id="target_level" name="target_level" required>
          <option value="Beginner">Beginner</option>
          <option value="Intermediate" selected>Intermediate</option>
          <option value="Advanced">Advanced</option>
        </select>
      </div>

      <button type="submit" class="btn btn-primary">Save Skill to Profile</button>
    </form>
  </section>
</div>

<section class="card mt-3">
  <h2>Available Skill Catalog</h2>
  <div class="grid-3">
    <?php foreach ($allSkills as $sk): ?>
      <article class="card">
        <div class="card-header">
          <h3><?= e($sk['name']) ?></h3>
          <span class="badge badge-purple"><?= e($sk['category']) ?></span>
        </div>
        <p class="text-muted"><?= e($sk['description']) ?></p>
        <?php if (in_array((int) $sk['id'], $ownedSkillIds, true)): ?>
          <span class="badge badge-teal">✓ Added to Profile</span>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<?php
render_portal_footer();
