<?php
/**
 * SkillPath AI — Admin Assessments & MCQ Question Bank CRUD
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user = require_role('admin');
$pdo  = get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_assessment') {
        $id       = (int) ($_POST['assessment_id'] ?? 0);
        $skillId  = (int) ($_POST['skill_id'] ?? 0);
        $title    = trim((string) ($_POST['title'] ?? ''));
        $desc     = trim((string) ($_POST['description'] ?? ''));
        $duration = max(1, min(120, (int) ($_POST['duration_minutes'] ?? 10)));
        $passPct  = max(10, min(100, (int) ($_POST['passing_percentage'] ?? 60)));
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($skillId <= 0 || $title === '' || $desc === '') {
            set_flash('error', 'Skill, assessment title, and description are required.');
            redirect_to('admin/assessments.php');
        }

        if ($id > 0) {
            $upd = $pdo->prepare('
                UPDATE assessments
                SET skill_id = ?, title = ?, description = ?, duration_minutes = ?, passing_percentage = ?, is_active = ?
                WHERE id = ?
            ');
            $upd->execute([$skillId, $title, $desc, $duration, $passPct, $isActive, $id]);
            set_flash('success', 'Assessment updated.');
        } else {
            $ins = $pdo->prepare('
                INSERT INTO assessments (skill_id, title, description, duration_minutes, passing_percentage, is_active)
                VALUES (?, ?, ?, ?, ?, ?)
            ');
            $ins->execute([$skillId, $title, $desc, $duration, $passPct, $isActive]);
            $id = (int) $pdo->lastInsertId();
            set_flash('success', 'Created assessment. Add MCQ questions below.');
        }
        redirect_to('admin/assessments.php?manage=' . $id);
    }

    if ($action === 'delete_assessment') {
        $id = (int) ($_POST['assessment_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM assessments WHERE id = ?');
        $del->execute([$id]);
        set_flash('success', 'Assessment and its questions deleted.');
        redirect_to('admin/assessments.php');
    }

    if ($action === 'save_question') {
        $qId          = (int) ($_POST['question_id'] ?? 0);
        $assessmentId = (int) ($_POST['assessment_id'] ?? 0);
        $qText        = trim((string) ($_POST['question_text'] ?? ''));
        $optA         = trim((string) ($_POST['option_a'] ?? ''));
        $optB         = trim((string) ($_POST['option_b'] ?? ''));
        $optC         = trim((string) ($_POST['option_c'] ?? ''));
        $optD         = trim((string) ($_POST['option_d'] ?? ''));
        $correct      = in_array($_POST['correct_option'] ?? 'A', ['A', 'B', 'C', 'D'], true) ? $_POST['correct_option'] : 'A';
        $explanation  = trim((string) ($_POST['explanation'] ?? ''));
        $difficulty   = in_array($_POST['difficulty'] ?? 'Beginner', ['Beginner', 'Intermediate', 'Advanced'], true)
            ? $_POST['difficulty'] : 'Beginner';

        if ($assessmentId <= 0 || $qText === '' || $optA === '' || $optB === '' || $optC === '' || $optD === '') {
            set_flash('error', 'Question text and all 4 options (A, B, C, D) are required.');
            redirect_to('admin/assessments.php?manage=' . $assessmentId);
        }

        if ($qId > 0) {
            $upd = $pdo->prepare('
                UPDATE assessment_questions
                SET question_text = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?,
                    correct_option = ?, explanation = ?, difficulty = ?
                WHERE id = ? AND assessment_id = ?
            ');
            $upd->execute([$qText, $optA, $optB, $optC, $optD, $correct, $explanation, $difficulty, $qId, $assessmentId]);
            set_flash('success', 'MCQ question updated.');
        } else {
            $ins = $pdo->prepare('
                INSERT INTO assessment_questions
                    (assessment_id, question_text, option_a, option_b, option_c, option_d, correct_option, explanation, difficulty)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $ins->execute([$assessmentId, $qText, $optA, $optB, $optC, $optD, $correct, $explanation, $difficulty]);
            set_flash('success', 'Added new MCQ question.');
        }
        redirect_to('admin/assessments.php?manage=' . $assessmentId);
    }

    if ($action === 'delete_question') {
        $qId          = (int) ($_POST['question_id'] ?? 0);
        $assessmentId = (int) ($_POST['assessment_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM assessment_questions WHERE id = ? AND assessment_id = ?');
        $del->execute([$qId, $assessmentId]);
        set_flash('success', 'MCQ question deleted.');
        redirect_to('admin/assessments.php?manage=' . $assessmentId);
    }
}

$skills = $pdo->query('SELECT id, name FROM skills ORDER BY name ASC')->fetchAll();

$assessments = $pdo->query('
    SELECT a.*, s.name AS skill_name, COUNT(DISTINCT q.id) AS question_count
    FROM assessments a
    INNER JOIN skills s ON s.id = a.skill_id
    LEFT JOIN assessment_questions q ON q.assessment_id = a.id
    GROUP BY a.id
    ORDER BY s.name ASC, a.id DESC
')->fetchAll();

$manageId         = (int) ($_GET['manage'] ?? 0);
$editAssessmentId = (int) ($_GET['edit_assessment'] ?? 0);
$editQuestionId   = (int) ($_GET['edit_question'] ?? 0);

$editAssessment = null;
if ($editAssessmentId > 0) {
    $eaStmt = $pdo->prepare('SELECT * FROM assessments WHERE id = ? LIMIT 1');
    $eaStmt->execute([$editAssessmentId]);
    $editAssessment = $eaStmt->fetch() ?: null;
}

$managedAssessment = null;
$questions         = [];
$editQuestion      = null;
if ($manageId > 0) {
    $maStmt = $pdo->prepare('SELECT a.*, s.name AS skill_name FROM assessments a INNER JOIN skills s ON s.id = a.skill_id WHERE a.id = ? LIMIT 1');
    $maStmt->execute([$manageId]);
    $managedAssessment = $maStmt->fetch() ?: null;

    if ($managedAssessment) {
        $qStmt = $pdo->prepare('SELECT * FROM assessment_questions WHERE assessment_id = ? ORDER BY id ASC');
        $qStmt->execute([$manageId]);
        $questions = $qStmt->fetchAll();

        if ($editQuestionId > 0) {
            foreach ($questions as $q) {
                if ((int) $q['id'] === $editQuestionId) {
                    $editQuestion = $q;
                    break;
                }
            }
        }
    }
}

render_portal_header('MCQs & Assessments', 'assessments', $user);
?>

<div class="page-header">
  <div>
    <h1>Assessments &amp; MCQ Question Manager</h1>
    <p class="text-muted">Create skill assessments, set passing thresholds, and manage 4-option MCQ questions.</p>
  </div>
</div>

<div class="split-layout mb-3">
  <section class="card">
    <h2>All Assessments (<?= count($assessments) ?>)</h2>
    <div tabindex="0" role="region" aria-labelledby="assess-list-caption" class="table-wrapper">
      <table>
        <caption id="assess-list-caption">Configured MCQ assessments</caption>
        <thead>
          <tr>
            <th scope="col">Assessment</th>
            <th scope="col">Skill</th>
            <th scope="col">MCQs</th>
            <th scope="col">Status</th>
            <th scope="col">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($assessments as $as): ?>
            <tr>
              <th scope="row" data-label="Assessment">
                <strong><?= e($as['title']) ?></strong>
                <div class="text-muted">Pass: <?= (int) $as['passing_percentage'] ?>% &bull; <?= (int) $as['duration_minutes'] ?>m</div>
              </th>
              <td data-label="Skill"><?= e($as['skill_name']) ?></td>
              <td data-label="MCQs"><?= (int) $as['question_count'] ?></td>
              <td data-label="Status">
                <span class="badge <?= (int) $as['is_active'] === 1 ? 'badge-teal' : 'badge-pink' ?>">
                  <?= (int) $as['is_active'] === 1 ? 'Active' : 'Hidden' ?>
                </span>
              </td>
              <td data-label="Actions">
                <div class="btn-row">
                  <a href="<?= e(app_url('admin/assessments.php?manage=' . (int) $as['id'])) ?>" class="btn btn-primary btn-sm">MCQs</a>
                  <a href="<?= e(app_url('admin/assessments.php?edit_assessment=' . (int) $as['id'])) ?>" class="btn btn-ghost btn-sm">Edit</a>
                  <form method="POST" action="<?= e(app_url('admin/assessments.php')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_assessment">
                    <input type="hidden" name="assessment_id" value="<?= (int) $as['id'] ?>">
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
      <h2><?= $editAssessment ? 'Edit Assessment' : 'Create Assessment' ?></h2>
      <?php if ($editAssessment): ?>
        <a href="<?= e(app_url('admin/assessments.php')) ?>" class="btn btn-ghost btn-sm">New</a>
      <?php endif; ?>
    </div>

    <form method="POST" action="<?= e(app_url('admin/assessments.php')) ?>" class="form-stack">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_assessment">
      <input type="hidden" name="assessment_id" value="<?= (int) ($editAssessment['id'] ?? 0) ?>">

      <div class="field">
        <label for="as_skill">Skill</label>
        <select id="as_skill" name="skill_id" required>
          <?php foreach ($skills as $sk): ?>
            <option value="<?= (int) $sk['id'] ?>" <?= ($editAssessment && (int) $editAssessment['skill_id'] === (int) $sk['id']) ? 'selected' : '' ?>>
              <?= e($sk['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="as_title">Assessment Title</label>
        <input type="text" id="as_title" name="title" value="<?= e($editAssessment['title'] ?? '') ?>" required placeholder="e.g. Core PHP OOP Quiz">
      </div>

      <div class="field">
        <label for="as_desc">Description</label>
        <textarea id="as_desc" name="description" required><?= e($editAssessment['description'] ?? '') ?></textarea>
      </div>

      <div class="form-grid-2">
        <div class="field">
          <label for="as_dur">Duration (Minutes)</label>
          <input type="number" id="as_dur" name="duration_minutes" min="1" max="120" value="<?= (int) ($editAssessment['duration_minutes'] ?? 10) ?>" required>
        </div>
        <div class="field">
          <label for="as_pass">Passing %</label>
          <input type="number" id="as_pass" name="passing_percentage" min="10" max="100" value="<?= (int) ($editAssessment['passing_percentage'] ?? 60) ?>" required>
        </div>
      </div>

      <label class="option-label" for="as_active">
        <input type="checkbox" id="as_active" name="is_active" value="1" <?= (!$editAssessment || (int) $editAssessment['is_active'] === 1) ? 'checked' : '' ?>>
        <span>Active (Visible to students)</span>
      </label>

      <button type="submit" class="btn btn-primary"><?= $editAssessment ? 'Update Assessment' : 'Create Assessment' ?></button>
    </form>
  </section>
</div>

<?php if ($managedAssessment): ?>
  <section class="card card-accent-purple">
    <div class="card-header">
      <div>
        <span class="badge badge-purple"><?= e($managedAssessment['skill_name']) ?></span>
        <h2>MCQ Questions for: <?= e($managedAssessment['title']) ?> (<?= count($questions) ?>)</h2>
      </div>
      <a href="<?= e(app_url('admin/assessments.php')) ?>" class="btn btn-ghost btn-sm">Close Questions</a>
    </div>

    <div class="split-layout">
      <div>
        <?php if (empty($questions)): ?>
          <p class="text-muted">No MCQ questions added to this assessment yet. Use the form on the right to add questions.</p>
        <?php else: ?>
          <?php foreach ($questions as $idx => $q): ?>
            <article class="card mb-2">
              <div class="card-header">
                <strong>Q<?= $idx + 1 ?>. <?= e($q['question_text']) ?></strong>
                <span class="badge badge-teal">Correct: <?= e($q['correct_option']) ?> &bull; <?= e($q['difficulty']) ?></span>
              </div>
              <ul class="text-muted">
                <li><strong>A:</strong> <?= e($q['option_a']) ?></li>
                <li><strong>B:</strong> <?= e($q['option_b']) ?></li>
                <li><strong>C:</strong> <?= e($q['option_c']) ?></li>
                <li><strong>D:</strong> <?= e($q['option_d']) ?></li>
              </ul>
              <div class="btn-row">
                <a href="<?= e(app_url('admin/assessments.php?manage=' . (int) $managedAssessment['id'] . '&edit_question=' . (int) $q['id'])) ?>" class="btn btn-ghost btn-sm">Edit MCQ</a>
                <form method="POST" action="<?= e(app_url('admin/assessments.php')) ?>" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_question">
                  <input type="hidden" name="assessment_id" value="<?= (int) $managedAssessment['id'] ?>">
                  <input type="hidden" name="question_id" value="<?= (int) $q['id'] ?>">
                  <button type="submit" class="btn btn-danger-outline btn-sm">Delete MCQ</button>
                </form>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="card">
        <h3><?= $editQuestion ? 'Edit MCQ Question' : 'Add New MCQ Question' ?></h3>
        <form method="POST" action="<?= e(app_url('admin/assessments.php')) ?>" class="form-stack">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save_question">
          <input type="hidden" name="assessment_id" value="<?= (int) $managedAssessment['id'] ?>">
          <input type="hidden" name="question_id" value="<?= (int) ($editQuestion['id'] ?? 0) ?>">

          <div class="field">
            <label for="q_text">Question Text</label>
            <textarea id="q_text" name="question_text" required><?= e($editQuestion['question_text'] ?? '') ?></textarea>
          </div>
          <div class="field">
            <label for="opt_a">Option A</label>
            <input type="text" id="opt_a" name="option_a" value="<?= e($editQuestion['option_a'] ?? '') ?>" required>
          </div>
          <div class="field">
            <label for="opt_b">Option B</label>
            <input type="text" id="opt_b" name="option_b" value="<?= e($editQuestion['option_b'] ?? '') ?>" required>
          </div>
          <div class="field">
            <label for="opt_c">Option C</label>
            <input type="text" id="opt_c" name="option_c" value="<?= e($editQuestion['option_c'] ?? '') ?>" required>
          </div>
          <div class="field">
            <label for="opt_d">Option D</label>
            <input type="text" id="opt_d" name="option_d" value="<?= e($editQuestion['option_d'] ?? '') ?>" required>
          </div>

          <div class="form-grid-2">
            <div class="field">
              <label for="correct_opt">Correct Option</label>
              <select id="correct_opt" name="correct_option">
                <?php foreach (['A', 'B', 'C', 'D'] as $opt): ?>
                  <option value="<?= $opt ?>" <?= ($editQuestion && $editQuestion['correct_option'] === $opt) ? 'selected' : '' ?>>Option <?= $opt ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="q_diff">Difficulty</label>
              <select id="q_diff" name="difficulty">
                <?php foreach (['Beginner', 'Intermediate', 'Advanced'] as $d): ?>
                  <option value="<?= $d ?>" <?= ($editQuestion && $editQuestion['difficulty'] === $d) ? 'selected' : '' ?>><?= $d ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="field">
            <label for="q_exp">Answer Explanation (Shown only after submission)</label>
            <textarea id="q_exp" name="explanation"><?= e($editQuestion['explanation'] ?? '') ?></textarea>
          </div>

          <button type="submit" class="btn btn-primary"><?= $editQuestion ? 'Update Question' : 'Add MCQ Question' ?></button>
        </form>
      </div>
    </div>
  </section>
<?php endif; ?>

<?php
render_portal_footer();
