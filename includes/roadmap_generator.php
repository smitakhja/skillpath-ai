<?php
/**
 * SkillPath AI — Personalized Weekly Learning Roadmap Generator (Core PHP)
 *
 * Builds a structured Week 1..N study roadmap from career skill gaps,
 * weak MCQ assessments, Learning Hub lessons, and Step-by-Step guidance.
 */

declare(strict_types=1);

require_once __DIR__ . '/career_matcher.php';

/**
 * Generate (or refresh) a student's personalized roadmap for a chosen career_id.
 * Returns the newly created roadmap_id.
 */
function generate_student_roadmap(PDO $pdo, int $userId, int $careerId): int
{
    $matches = match_student_careers($pdo, $userId);
    $selectedMatch = null;
    foreach ($matches as $m) {
        if ((int) $m['career']['id'] === $careerId) {
            $selectedMatch = $m;
            break;
        }
    }

    if (!$selectedMatch) {
        throw new RuntimeException('Selected career was not found.');
    }

    $career = $selectedMatch['career'];

    // Collect priority skills: missing first, then skills needing level-up, then matched for revision
    $prioritySkillIds = [];
    $skillReasons     = [];

    foreach ($selectedMatch['missing_skills'] as $ms) {
        $sid = (int) $ms['skill_id'];
        $prioritySkillIds[] = $sid;
        $skillReasons[$sid] = 'Missing skill required at ' . $ms['required_level'] . ' level for ' . $career['title'] . '.';
    }
    foreach ($selectedMatch['level_up_skills'] as $lu) {
        $sid = (int) $lu['skill_id'];
        if (!in_array($sid, $prioritySkillIds, true)) {
            $prioritySkillIds[] = $sid;
            $skillReasons[$sid] = $lu['note'] . '.';
        }
    }
    foreach ($selectedMatch['matched_skills'] as $ok) {
        $sid = (int) $ok['skill_id'];
        if (!in_array($sid, $prioritySkillIds, true)) {
            $prioritySkillIds[] = $sid;
            $skillReasons[$sid] = 'Reinforce your ' . $ok['skill_name'] . ' strength with practical application.';
        }
    }

    // Fetch lessons mapped to each skill
    $lessonStmt = $pdo->prepare('
        SELECT l.id, l.title, l.lesson_type, l.level, l.exercise_task, l.duration_minutes
        FROM learning_lessons l
        INNER JOIN learning_topics t ON t.id = l.topic_id
        WHERE t.skill_id = ? AND l.is_published = 1
        ORDER BY FIELD(l.level, "Beginner", "Intermediate", "Advanced"), l.step_order ASC
        LIMIT 2
    ');

    $stepStmt = $pdo->prepare('
        SELECT id, title, practical_exercise, level
        FROM guidance_steps
        WHERE skill_id = ?
        ORDER BY step_number ASC
        LIMIT 1
    ');

    $pdo->beginTransaction();
    try {
        $title = $career['title'] . ' Personalized Roadmap';
        $summary = sprintf(
            'Auto-generated from your current %d%% match (%d missing skills, %d skills to level up).',
            $selectedMatch['match_percentage'],
            count($selectedMatch['missing_skills']),
            count($selectedMatch['level_up_skills'])
        );

        // Replace previous auto-generated roadmap for same career or insert new active roadmap
        $existingStmt = $pdo->prepare('SELECT id FROM roadmaps WHERE user_id = ? AND career_id = ? ORDER BY id DESC LIMIT 1');
        $existingStmt->execute([$userId, $careerId]);
        $existing = $existingStmt->fetch();

        if ($existing) {
            $roadmapId = (int) $existing['id'];
            $upd = $pdo->prepare('UPDATE roadmaps SET title = ?, summary = ?, updated_at = NOW() WHERE id = ?');
            $upd->execute([$title, $summary, $roadmapId]);
            $delTasks = $pdo->prepare('DELETE FROM roadmap_tasks WHERE roadmap_id = ?');
            $delTasks->execute([$roadmapId]);
        } else {
            $ins = $pdo->prepare('INSERT INTO roadmaps (user_id, career_id, title, summary) VALUES (?, ?, ?, ?)');
            $ins->execute([$userId, $careerId, $title, $summary]);
            $roadmapId = (int) $pdo->lastInsertId();
        }

        $insertTask = $pdo->prepare('
            INSERT INTO roadmap_tasks (roadmap_id, skill_id, lesson_id, week_number, title, description, resource_label, is_completed)
            VALUES (?, ?, ?, ?, ?, ?, ?, 0)
        ');

        $week = 1;
        $tasksInWeek = 0;

        foreach ($prioritySkillIds as $sid) {
            $lessonStmt->execute([$sid]);
            $lessons = $lessonStmt->fetchAll();

            if (!empty($lessons)) {
                foreach ($lessons as $lesson) {
                    $tasksInWeek++;
                    if ($tasksInWeek > 2) {
                        $week++;
                        $tasksInWeek = 1;
                    }
                    $desc = ($skillReasons[$sid] ?? '') . ' Practice task: ' . ($lesson['exercise_task'] ?: 'Study lesson notes and summarize key points.');
                    $label = $lesson['lesson_type'] . ': ' . $lesson['title'] . ' (' . $lesson['duration_minutes'] . ' min)';
                    $insertTask->execute([
                        $roadmapId,
                        $sid,
                        (int) $lesson['id'],
                        $week,
                        $lesson['title'],
                        $desc,
                        $label,
                    ]);
                }
            } else {
                $stepStmt->execute([$sid]);
                $step = $stepStmt->fetch();
                $tasksInWeek++;
                if ($tasksInWeek > 2) {
                    $week++;
                    $tasksInWeek = 1;
                }
                $taskTitle = $step ? $step['title'] : 'Build Core Skill Foundation';
                $taskDesc  = ($skillReasons[$sid] ?? '') . ($step ? ' Exercise: ' . $step['practical_exercise'] : '');
                $insertTask->execute([
                    $roadmapId,
                    $sid,
                    null,
                    $week,
                    $taskTitle,
                    $taskDesc,
                    'Step-by-Step Guidance Module',
                ]);
            }
        }

        // Final capstone verification task
        $week = max(1, $week + ($tasksInWeek >= 2 ? 1 : 0));
        $insertTask->execute([
            $roadmapId,
            null,
            null,
            $week,
            'Retake Skill MCQ Assessments & Apply for Internships',
            'Retake relevant MCQ quizzes to achieve 75%+ across core skills for ' . $career['title'] . ', then review matching internships.',
            'MCQ Assessments & Internship Listings',
        ]);

        $pdo->commit();
        return $roadmapId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
