<?php
/**
 * SkillPath AI — Admin Learning Hub CMS (Topics, Videos, Notes, Tutorials, Examples)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user = require_role('admin');
$pdo  = get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_topic') {
        $skillId   = (int) ($_POST['skill_id'] ?? 0);
        $title     = trim((string) ($_POST['topic_title'] ?? ''));
        $category  = trim((string) ($_POST['topic_category'] ?? ''));
        $desc      = trim((string) ($_POST['topic_description'] ?? ''));
        $sortOrder = max(1, (int) ($_POST['sort_order'] ?? 1));

        if ($skillId > 0 && $title !== '' && $category !== '') {
            $ins = $pdo->prepare('
                INSERT INTO learning_topics (skill_id, title, category, description, sort_order)
                VALUES (?, ?, ?, ?, ?)
            ');
            $ins->execute([$skillId, $title, $category, $desc !== '' ? $desc : $title, $sortOrder]);
            set_flash('success', 'Created learning topic "' . $title . '".');
        } else {
            set_flash('error', 'Topic title, skill, and category are required.');
        }
        redirect_to('admin/learning.php');
    }

    if ($action === 'save_lesson') {
        $lessonId    = (int) ($_POST['lesson_id'] ?? 0);
        $topicId     = (int) ($_POST['topic_id'] ?? 0);
        $title       = trim((string) ($_POST['title'] ?? ''));
        $lessonType  = in_array($_POST['lesson_type'] ?? 'Video', ['Video', 'Note', 'Tutorial', 'Example'], true)
            ? $_POST['lesson_type'] : 'Video';
        $level       = in_array($_POST['level'] ?? 'Beginner', ['Beginner', 'Intermediate', 'Advanced'], true)
            ? $_POST['level'] : 'Beginner';
        $rawUrl      = trim((string) ($_POST['video_url'] ?? ''));
        $videoUrl    = $rawUrl !== '' ? safe_external_url($rawUrl) : null;
        $duration    = max(1, min(300, (int) ($_POST['duration_minutes'] ?? 15)));
        $notes       = trim((string) ($_POST['study_notes'] ?? ''));
        $codeExample = trim((string) ($_POST['code_example'] ?? ''));
        $exercise    = trim((string) ($_POST['exercise_task'] ?? ''));
        $stepOrder   = max(1, (int) ($_POST['step_order'] ?? 1));
        $isPublished = isset($_POST['is_published']) ? 1 : 0;

        if ($rawUrl !== '' && $videoUrl === null) {
            set_flash('error', 'Video/Reference URL must start with http:// or https://.');
            redirect_to('admin/learning.php' . ($lessonId > 0 ? '?edit=' . $lessonId : ''));
        }

        if ($topicId <= 0 || $title === '' || $notes === '') {
            set_flash('error', 'Topic, lesson title, and study notes are required.');
            redirect_to('admin/learning.php' . ($lessonId > 0 ? '?edit=' . $lessonId : ''));
        }

        if ($lessonId > 0) {
            $upd = $pdo->prepare('
                UPDATE learning_lessons
                SET topic_id = ?, title = ?, lesson_type = ?, level = ?, video_url = ?, duration_minutes = ?,
                    study_notes = ?, code_example = ?, exercise_task = ?, step_order = ?, is_published = ?
                WHERE id = ?
            ');
            $upd->execute([
                $topicId, $title, $lessonType, $level, $videoUrl, $duration,
                $notes, $codeExample !== '' ? $codeExample : null,
                $exercise !== '' ? $exercise : null, $stepOrder, $isPublished, $lessonId,
            ]);
            set_flash('success', 'Updated lesson "' . $title . '".');
        } else {
            $ins = $pdo->prepare('
                INSERT INTO learning_lessons
                    (topic_id, title, lesson_type, level, video_url, duration_minutes, study_notes, code_example, exercise_task, step_order, is_published)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $ins->execute([
                $topicId, $title, $lessonType, $level, $videoUrl, $duration,
                $notes, $codeExample !== '' ? $codeExample : null,
                $exercise !== '' ? $exercise : null, $stepOrder, $isPublished,
            ]);
            set_flash('success', 'Published new ' . $lessonType . ': "' . $title . '".');
        }
        redirect_to('admin/learning.php');
    }

    if ($action === 'delete_lesson') {
        $lessonId = (int) ($_POST['lesson_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM learning_lessons WHERE id = ?');
        $del->execute([$lessonId]);
        set_flash('success', 'Learning lesson deleted.');
        redirect_to('admin/learning.php');
    }
}

$skills = $pdo->query('SELECT id, name FROM skills ORDER BY name ASC')->fetchAll();
$topics = $pdo->query('
    SELECT t.*, s.name AS skill_name
    FROM learning_topics t
    INNER JOIN skills s ON s.id = t.skill_id
    ORDER BY t.sort_order ASC, t.title ASC
')->fetchAll();

$lessons = $pdo->query('
    SELECT l.*, t.title AS topic_title, t.category, s.name AS skill_name
    FROM learning_lessons l
    INNER JOIN learning_topics t ON t.id = l.topic_id
    INNER JOIN skills s ON s.id = t.skill_id
    ORDER BY t.sort_order ASC, l.step_order ASC, l.id DESC
')->fetchAll();

$editId     = (int) ($_GET['edit'] ?? 0);
$editLesson = null;
if ($editId > 0) {
    $eStmt = $pdo->prepare('SELECT * FROM learning_lessons WHERE id = ? LIMIT 1');
    $eStmt->execute([$editId]);
    $editLesson = $eStmt->fetch() ?: null;
}

render_portal_header('Learning Hub CMS', 'learning', $user);
?>

<div class="page-header">
  <div>
    <h1>Learning Hub Content Manager</h1>
    <p class="text-muted">Add, edit, and delete learning videos, study notes, tutorials, and practical code examples.</p>
  </div>
</div>

<div class="split-layout mb-3">
  <section class="card">
    <h2>All Learning Content (<?= count($lessons) ?>)</h2>
    <div tabindex="0" role="region" aria-labelledby="admin-lessons-caption" class="table-wrapper">
      <table>
        <caption id="admin-lessons-caption">Learning Hub videos, notes, tutorials, and examples</caption>
        <thead>
          <tr>
            <th scope="col">Lesson</th>
            <th scope="col">Type / Level</th>
            <th scope="col">Topic &amp; Skill</th>
            <th scope="col">Status</th>
            <th scope="col">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($lessons as $ls): ?>
            <tr>
              <th scope="row" data-label="Lesson">
                <strong><?= e($ls['title']) ?></strong>
                <div class="text-muted"><?= (int) $ls['duration_minutes'] ?> min</div>
              </th>
              <td data-label="Type">
                <span class="badge badge-purple"><?= e($ls['lesson_type']) ?></span>
                <div class="text-muted"><?= e($ls['level']) ?></div>
              </td>
              <td data-label="Skill">
                <?= e($ls['skill_name']) ?>
                <div class="text-muted"><?= e($ls['category']) ?></div>
              </td>
              <td data-label="Status">
                <span class="badge <?= (int) $ls['is_published'] === 1 ? 'badge-teal' : 'badge-pink' ?>">
                  <?= (int) $ls['is_published'] === 1 ? 'Published' : 'Draft' ?>
                </span>
              </td>
              <td data-label="Actions">
                <div class="btn-row">
                  <a href="<?= e(app_url('admin/learning.php?edit=' . (int) $ls['id'])) ?>" class="btn btn-ghost btn-sm">Edit</a>
                  <form method="POST" action="<?= e(app_url('admin/learning.php')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_lesson">
                    <input type="hidden" name="lesson_id" value="<?= (int) $ls['id'] ?>">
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
        <h2><?= $editLesson ? 'Edit Lesson' : 'Add Video / Note / Tutorial' ?></h2>
        <?php if ($editLesson): ?>
          <a href="<?= e(app_url('admin/learning.php')) ?>" class="btn btn-ghost btn-sm">New Lesson</a>
        <?php endif; ?>
      </div>

      <form method="POST" action="<?= e(app_url('admin/learning.php')) ?>" class="form-stack">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_lesson">
        <input type="hidden" name="lesson_id" value="<?= (int) ($editLesson['id'] ?? 0) ?>">

        <div class="field">
          <label for="l_topic">Topic &amp; Skill</label>
          <select id="l_topic" name="topic_id" required>
            <?php foreach ($topics as $tp): ?>
              <option value="<?= (int) $tp['id'] ?>" <?= ($editLesson && (int) $editLesson['topic_id'] === (int) $tp['id']) ? 'selected' : '' ?>>
                <?= e($tp['skill_name']) ?> &mdash; <?= e($tp['title']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="l_title">Title</label>
          <input type="text" id="l_title" name="title" value="<?= e($editLesson['title'] ?? '') ?>" required placeholder="e.g. PHP PDO Prepared Statements Deep Dive">
        </div>

        <div class="form-grid-2">
          <div class="field">
            <label for="l_type">Content Type</label>
            <select id="l_type" name="lesson_type">
              <?php foreach (['Video', 'Note', 'Tutorial', 'Example'] as $t): ?>
                <option value="<?= $t ?>" <?= ($editLesson && $editLesson['lesson_type'] === $t) ? 'selected' : '' ?>><?= $t ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="l_level">Difficulty Level</label>
            <select id="l_level" name="level">
              <?php foreach (['Beginner', 'Intermediate', 'Advanced'] as $lv): ?>
                <option value="<?= $lv ?>" <?= ($editLesson && $editLesson['level'] === $lv) ? 'selected' : '' ?>><?= $lv ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-grid-2">
          <div class="field">
            <label for="l_url">Video or Tutorial Link (Optional)</label>
            <input type="url" id="l_url" name="video_url" value="<?= e($editLesson['video_url'] ?? '') ?>" placeholder="https://www.youtube.com/watch?v=...">
          </div>
          <div class="field">
            <label for="l_dur">Duration (Min)</label>
            <input type="number" id="l_dur" name="duration_minutes" min="1" max="300" value="<?= (int) ($editLesson['duration_minutes'] ?? 20) ?>" required>
          </div>
        </div>

        <div class="field">
          <label for="l_notes">Study Notes / Tutorial Text</label>
          <textarea id="l_notes" name="study_notes" required><?= e($editLesson['study_notes'] ?? '') ?></textarea>
        </div>

        <div class="field">
          <label for="l_code">Practical Code Example (Optional)</label>
          <textarea id="l_code" name="code_example"><?= e($editLesson['code_example'] ?? '') ?></textarea>
        </div>

        <div class="form-grid-2">
          <div class="field">
            <label for="l_ex">Hands-on Exercise (Optional)</label>
            <input type="text" id="l_ex" name="exercise_task" value="<?= e($editLesson['exercise_task'] ?? '') ?>">
          </div>
          <div class="field">
            <label for="l_order">Step Order</label>
            <input type="number" id="l_order" name="step_order" min="1" value="<?= (int) ($editLesson['step_order'] ?? 1) ?>">
          </div>
        </div>

        <label class="option-label" for="l_pub">
          <input type="checkbox" id="l_pub" name="is_published" value="1" <?= (!$editLesson || (int) $editLesson['is_published'] === 1) ? 'checked' : '' ?>>
          <span>Published in Student Learning Hub</span>
        </label>

        <button type="submit" class="btn btn-primary"><?= $editLesson ? 'Update Lesson' : 'Save Learning Content' ?></button>
      </form>
    </section>

    <section class="card card-accent-purple">
      <h2>Add Learning Topic Category</h2>
      <form method="POST" action="<?= e(app_url('admin/learning.php')) ?>" class="form-stack">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_topic">

        <div class="field">
          <label for="t_skill">Skill</label>
          <select id="t_skill" name="skill_id" required>
            <?php foreach ($skills as $sk): ?>
              <option value="<?= (int) $sk['id'] ?>"><?= e($sk['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-grid-2">
          <div class="field">
            <label for="t_title">Topic Title</label>
            <input type="text" id="t_title" name="topic_title" required placeholder="e.g. PHP Form Security">
          </div>
          <div class="field">
            <label for="t_cat">Category Label</label>
            <input type="text" id="t_cat" name="topic_category" required placeholder="e.g. PHP, HTML, CSS, MySQL">
          </div>
        </div>
        <div class="field">
          <label for="t_desc">Short Description</label>
          <input type="text" id="t_desc" name="topic_description">
        </div>
        <button type="submit" class="btn btn-secondary">Add Topic</button>
      </form>
    </section>
  </div>
</div>

<?php
render_portal_footer();
