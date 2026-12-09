<?php
/**
 * SkillPath AI — Take MCQ Assessment
 *
 * SECURITY RULE: Never fetch or send `correct_option` or `explanation` in HTML
 * prior to submission. Grading happens 100% server-side in PHP upon POST.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/layout.php';

$user   = require_role('student');
$pdo    = get_pdo();
$userId = (int) $user['id'];

$assessmentId = (int) ($_GET['id'] ?? $_POST['assessment_id'] ?? 0);
if ($assessmentId <= 0) {
    set_flash('error', 'Assessment not specified.');
    redirect_to('student/assessments.php');
}

$aStmt = $pdo->prepare('
    SELECT a.id, a.title, a.description, a.duration_minutes, a.passing_percentage,
           a.is_active, s.name AS skill_name
    FROM assessments a
    INNER JOIN skills s ON s.id = a.skill_id
    WHERE a.id = ? AND a.is_active = 1
    LIMIT 1
');
$aStmt->execute([$assessmentId]);
$assessment = $aStmt->fetch();

if (!$assessment) {
    set_flash('error', 'Assessment not found or currently inactive.');
    redirect_to('student/assessments.php');
}

// Handle POST submission and grade server-side
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $submittedAnswers = $_POST['answers'] ?? [];
    if (!is_array($submittedAnswers)) {
        $submittedAnswers = [];
    }

    // Load ground-truth answers ONLY during POST grading
    $qGradeStmt = $pdo->prepare('
        SELECT id, correct_option
        FROM assessment_questions
        WHERE assessment_id = ?
        ORDER BY id ASC
    ');
    $qGradeStmt->execute([$assessmentId]);
    $gradeQuestions = $qGradeStmt->fetchAll();

    if (empty($gradeQuestions)) {
        set_flash('error', 'This assessment has no questions to grade.');
        redirect_to('student/assessments.php');
    }

    $totalQuestions = count($gradeQuestions);
    $score          = 0;
    $answerRecords  = [];

    foreach ($gradeQuestions as $gq) {
        $qid      = (int) $gq['id'];
        $selected = strtoupper(trim((string) ($submittedAnswers[$qid] ?? '')));
        if (!in_array($selected, ['A', 'B', 'C', 'D'], true)) {
            $selected = null;
        }
        $isCorrect = ($selected !== null && $selected === $gq['correct_option']) ? 1 : 0;
        $score += $isCorrect;

        $answerRecords[] = [
            'question_id'     => $qid,
            'selected_option' => $selected,
            'is_correct'      => $isCorrect,
        ];
    }

    $percentage = round(($score / $totalQuestions) * 100, 2);
    $passed     = ($percentage >= (float) $assessment['passing_percentage']) ? 1 : 0;

    $pdo->beginTransaction();
    try {
        $insAttempt = $pdo->prepare('
            INSERT INTO assessment_attempts (user_id, assessment_id, score, total_questions, percentage, passed)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $insAttempt->execute([$userId, $assessmentId, $score, $totalQuestions, $percentage, $passed]);
        $attemptId = (int) $pdo->lastInsertId();

        $insAns = $pdo->prepare('
            INSERT INTO assessment_attempt_answers (attempt_id, question_id, selected_option, is_correct)
            VALUES (?, ?, ?, ?)
        ');
        foreach ($answerRecords as $rec) {
            $insAns->execute([$attemptId, $rec['question_id'], $rec['selected_option'], $rec['is_correct']]);
        }

        $pdo->commit();
        set_flash(
            $passed ? 'success' : 'warning',
            sprintf('Assessment submitted! You scored %d/%d (%.0f%%).', $score, $totalQuestions, $percentage)
        );
        redirect_to('student/assessment_result.php?attempt_id=' . $attemptId);
    } catch (Throwable $e) {
        $pdo->rollBack();
        set_flash('error', 'Failed to save your assessment attempt. Please try again.');
        redirect_to('student/assessments.php');
    }
}

// GET view: select ONLY non-answer columns!
$qStmt = $pdo->prepare('
    SELECT id, question_text, option_a, option_b, option_c, option_d, difficulty
    FROM assessment_questions
    WHERE assessment_id = ?
    ORDER BY id ASC
');
$qStmt->execute([$assessmentId]);
$questions = $qStmt->fetchAll();

if (empty($questions)) {
    set_flash('warning', 'This assessment has no questions yet.');
    redirect_to('student/assessments.php');
}

render_portal_header($assessment['title'], 'assessments', $user);
?>

<div class="page-header">
  <div>
    <span class="badge badge-purple mb-1"><?= e($assessment['skill_name']) ?> &bull; Pass Mark <?= (int) $assessment['passing_percentage'] ?>%</span>
    <h1><?= e($assessment['title']) ?></h1>
    <p class="text-muted"><?= e($assessment['description']) ?> (<?= count($questions) ?> questions &bull; Suggested <?= (int) $assessment['duration_minutes'] ?> min)</p>
  </div>
  <a href="<?= e(app_url('student/assessments.php')) ?>" class="btn btn-ghost btn-sm">Back to Assessments</a>
</div>

<form method="POST" action="<?= e(app_url('student/take_assessment.php')) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="assessment_id" value="<?= (int) $assessment['id'] ?>">

  <?php foreach ($questions as $index => $q): ?>
    <?php $qid = (int) $q['id']; ?>
    <div class="quiz-question-card">
      <fieldset class="quiz-fieldset">
        <legend class="quiz-legend">
          Q<?= $index + 1 ?>. <?= e($q['question_text']) ?>
          <span class="badge badge-muted"><?= e($q['difficulty']) ?></span>
        </legend>

        <div class="option-list">
          <?php
          $options = [
              'A' => $q['option_a'],
              'B' => $q['option_b'],
              'C' => $q['option_c'],
              'D' => $q['option_d'],
          ];
          ?>
          <?php foreach ($options as $letter => $optText): ?>
            <label class="option-label" for="q<?= $qid ?>_<?= $letter ?>">
              <input
                type="radio"
                id="q<?= $qid ?>_<?= $letter ?>"
                name="answers[<?= $qid ?>]"
                value="<?= $letter ?>"
                required>
              <span><strong><?= $letter ?>.</strong> <?= e($optText) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </fieldset>
    </div>
  <?php endforeach; ?>

  <div class="btn-row mt-2">
    <button type="submit" class="btn btn-primary">Submit Assessment for Grading</button>
    <a href="<?= e(app_url('student/assessments.php')) ?>" class="btn btn-ghost">Cancel</a>
  </div>
</form>

<?php
render_portal_footer();
