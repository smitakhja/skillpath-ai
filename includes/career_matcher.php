<?php
/**
 * SkillPath AI — Rule-Based Career Matching Engine (Core PHP)
 *
 * Compares student skills, proficiency levels, assessment results, and profile
 * interests against each career's required skills to compute a transparent match %.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/**
 * Compute ranked career matches for a given student user_id.
 *
 * @return array<int, array<string, mixed>>
 */
function match_student_careers(PDO $pdo, int $userId): array
{
    // Load student profile interests & goals for alignment check
    $profStmt = $pdo->prepare('SELECT interests, learning_goals FROM student_profiles WHERE user_id = ? LIMIT 1');
    $profStmt->execute([$userId]);
    $profile = $profStmt->fetch() ?: ['interests' => '', 'learning_goals' => ''];
    $interestText = strtolower(trim((string) $profile['interests'] . ' ' . (string) $profile['learning_goals']));

    // Load student's selected skills
    $userSkillsStmt = $pdo->prepare('
        SELECT skill_id, proficiency_level
        FROM user_skills
        WHERE user_id = ?
    ');
    $userSkillsStmt->execute([$userId]);
    $userSkillLevels = [];
    foreach ($userSkillsStmt->fetchAll() as $us) {
        $userSkillLevels[(int) $us['skill_id']] = (string) $us['proficiency_level'];
    }

    // Load best quiz percentage per skill
    $quizStmt = $pdo->prepare('
        SELECT a.skill_id, MAX(at.percentage) AS best_pct
        FROM assessment_attempts at
        INNER JOIN assessments a ON a.id = at.assessment_id
        WHERE at.user_id = ?
        GROUP BY a.skill_id
    ');
    $quizStmt->execute([$userId]);
    $quizScores = [];
    foreach ($quizStmt->fetchAll() as $q) {
        $quizScores[(int) $q['skill_id']] = (float) $q['best_pct'];
    }

    // Load all careers & their required skills
    $careers = $pdo->query('SELECT * FROM careers ORDER BY id ASC')->fetchAll();
    $reqStmt = $pdo->query('
        SELECT cs.career_id, cs.skill_id, cs.required_level, cs.importance_weight,
               s.name AS skill_name, s.category
        FROM career_skills cs
        INNER JOIN skills s ON s.id = cs.skill_id
        ORDER BY cs.importance_weight DESC, s.name ASC
    ');
    $reqsByCareer = [];
    foreach ($reqStmt->fetchAll() as $req) {
        $reqsByCareer[(int) $req['career_id']][] = $req;
    }

    $results = [];
    foreach ($careers as $career) {
        $cid      = (int) $career['id'];
        $reqs     = $reqsByCareer[$cid] ?? [];
        $totalW   = 0.0;
        $earnedW  = 0.0;

        $matchedSkills  = [];
        $levelUpSkills  = [];
        $missingSkills  = [];

        foreach ($reqs as $req) {
            $sid      = (int) $req['skill_id'];
            $weight   = max(1, (int) $req['importance_weight']);
            $reqRank  = skill_level_rank((string) $req['required_level']);
            $totalW  += $weight;

            $hasSkill = isset($userSkillLevels[$sid]);
            $bestQuiz = $quizScores[$sid] ?? null;

            if ($hasSkill) {
                $userLevel = $userSkillLevels[$sid];
                $userRank  = skill_level_rank($userLevel);

                // If student failed quiz (< 50%), cap effective credit slightly until improved
                if ($userRank >= $reqRank) {
                    $credit = ($bestQuiz !== null && $bestQuiz < 50) ? 0.70 : 1.00;
                    $earnedW += $weight * $credit;
                    if ($credit < 1.0) {
                        $levelUpSkills[] = [
                            'skill_id'       => $sid,
                            'skill_name'     => $req['skill_name'],
                            'current_level'  => $userLevel,
                            'required_level' => $req['required_level'],
                            'note'           => sprintf('Quiz score %.0f%% — review basics to solidify', $bestQuiz),
                        ];
                    } else {
                        $matchedSkills[] = [
                            'skill_id'       => $sid,
                            'skill_name'     => $req['skill_name'],
                            'current_level'  => $userLevel,
                            'required_level' => $req['required_level'],
                        ];
                    }
                } elseif ($userRank === $reqRank - 1) {
                    $earnedW += $weight * 0.65;
                    $levelUpSkills[] = [
                        'skill_id'       => $sid,
                        'skill_name'     => $req['skill_name'],
                        'current_level'  => $userLevel,
                        'required_level' => $req['required_level'],
                        'note'           => 'Upgrade from ' . $userLevel . ' to ' . $req['required_level'],
                    ];
                } else {
                    $earnedW += $weight * 0.35;
                    $levelUpSkills[] = [
                        'skill_id'       => $sid,
                        'skill_name'     => $req['skill_name'],
                        'current_level'  => $userLevel,
                        'required_level' => $req['required_level'],
                        'note'           => 'Build from ' . $userLevel . ' up to ' . $req['required_level'],
                    ];
                }
            } elseif ($bestQuiz !== null && $bestQuiz >= 60) {
                // Passed MCQ even if student forgot to add to user_skills
                $earnedW += $weight * 0.75;
                $levelUpSkills[] = [
                    'skill_id'       => $sid,
                    'skill_name'     => $req['skill_name'],
                    'current_level'  => 'Quiz Verified',
                    'required_level' => $req['required_level'],
                    'note'           => 'Add to your profile skills & practice to ' . $req['required_level'],
                ];
            } else {
                $missingSkills[] = [
                    'skill_id'       => $sid,
                    'skill_name'     => $req['skill_name'],
                    'required_level' => $req['required_level'],
                    'category'       => $req['category'],
                ];
            }
        }

        $skillMatchPct = $totalW > 0 ? (int) round(($earnedW / $totalW) * 100) : 0;

        // Check keyword alignment with student interests / learning goals
        $interestAligned = false;
        if ($interestText !== '') {
            $keywords = array_filter(preg_split('/[\s,&\/\-]+/', strtolower($career['title'] . ' ' . $career['category'])));
            foreach ($keywords as $kw) {
                if (strlen($kw) >= 3 && str_contains($interestText, $kw)) {
                    $interestAligned = true;
                    break;
                }
            }
        }

        $finalPct = $interestAligned ? min(100, $skillMatchPct + 5) : $skillMatchPct;

        // Suggestion summary
        if ($finalPct >= 80 && empty($missingSkills)) {
            $suggestion = 'Strong match! Focus on capstone projects and apply for matching internships.';
        } elseif (!empty($missingSkills)) {
            $missingNames = array_map(static fn(array $m): string => (string) $m['skill_name'], array_slice($missingSkills, 0, 3));
            $suggestion = 'Learn ' . implode(', ', $missingNames) . ' via the Learning Hub and generate a targeted roadmap.';
        } elseif (!empty($levelUpSkills)) {
            $upNames = array_map(static fn(array $u): string => (string) $u['skill_name'], array_slice($levelUpSkills, 0, 2));
            $suggestion = 'Advance your skills in ' . implode(' and ', $upNames) . ' using Step-by-Step Guidance.';
        } else {
            $suggestion = 'Add skills to your profile and complete MCQ quizzes to unlock an accurate match score.';
        }

        $results[] = [
            'career'           => $career,
            'required_skills'  => $reqs,
            'match_percentage' => $finalPct,
            'skill_match_pct'  => $skillMatchPct,
            'interest_aligned' => $interestAligned,
            'matched_skills'   => $matchedSkills,
            'level_up_skills'  => $levelUpSkills,
            'missing_skills'   => $missingSkills,
            'suggestion'       => $suggestion,
        ];
    }

    usort($results, static function (array $a, array $b): int {
        return $b['match_percentage'] <=> $a['match_percentage'];
    });

    return $results;
}
