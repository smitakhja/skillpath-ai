<?php
/**
 * SkillPath AI — Rule-Based Student Skill Analyzer (Core PHP)
 *
 * Evaluates a student's declared proficiency levels and MCQ assessment history
 * using deterministic PHP rules (works 100% offline without any AI API).
 */

declare(strict_types=1);

/**
 * Compute full skill analysis report for a given student user_id.
 *
 * @return array{
 *   overall_score: int,
 *   assessed_count: int,
 *   selected_count: int,
 *   strengths: array<int, array<string, mixed>>,
 *   developing: array<int, array<string, mixed>>,
 *   needs_improvement: array<int, array<string, mixed>>,
 *   unassessed: array<int, array<string, mixed>>,
 *   skill_rows: array<int, array<string, mixed>>,
 *   recommendations: array<int, string>
 * }
 */
function analyze_student_skills(PDO $pdo, int $userId): array
{
    // Fetch student's declared skills
    $stmt = $pdo->prepare('
        SELECT us.skill_id, us.proficiency_level, us.target_level,
               s.name AS skill_name, s.category, s.description
        FROM user_skills us
        INNER JOIN skills s ON s.id = us.skill_id
        WHERE us.user_id = ?
        ORDER BY s.name ASC
    ');
    $stmt->execute([$userId]);
    $declaredRows = $stmt->fetchAll();

    // Fetch student's assessment attempts joined with skill info
    $attemptStmt = $pdo->prepare('
        SELECT a.skill_id, s.name AS skill_name, s.category,
               a.title AS assessment_title, a.passing_percentage,
               at.id AS attempt_id, at.score, at.total_questions,
               at.percentage, at.passed, at.attempted_at
        FROM assessment_attempts at
        INNER JOIN assessments a ON a.id = at.assessment_id
        INNER JOIN skills s ON s.id = a.skill_id
        WHERE at.user_id = ?
        ORDER BY at.attempted_at DESC, at.id DESC
    ');
    $attemptStmt->execute([$userId]);
    $attemptRows = $attemptStmt->fetchAll();

    // Index declared skills and aggregate attempts per skill_id
    $skillMap = [];
    foreach ($declaredRows as $row) {
        $sid = (int) $row['skill_id'];
        $skillMap[$sid] = [
            'skill_id'          => $sid,
            'skill_name'        => $row['skill_name'],
            'category'          => $row['category'],
            'proficiency_level' => $row['proficiency_level'],
            'target_level'      => $row['target_level'],
            'latest_percentage' => null,
            'best_percentage'   => null,
            'attempts_count'    => 0,
            'last_passed'       => null,
            'last_attempted_at' => null,
            'status_label'      => 'Unassessed',
            'status_tone'       => 'muted',
            'readiness_score'   => 0,
            'insight'           => '',
        ];
    }

    foreach ($attemptRows as $att) {
        $sid = (int) $att['skill_id'];
        if (!isset($skillMap[$sid])) {
            $skillMap[$sid] = [
                'skill_id'          => $sid,
                'skill_name'        => $att['skill_name'],
                'category'          => $att['category'],
                'proficiency_level' => 'Not Added',
                'target_level'      => 'Intermediate',
                'latest_percentage' => null,
                'best_percentage'   => null,
                'attempts_count'    => 0,
                'last_passed'       => null,
                'last_attempted_at' => null,
                'status_label'      => 'Unassessed',
                'status_tone'       => 'muted',
                'readiness_score'   => 0,
                'insight'           => '',
            ];
        }

        $pct = (float) $att['percentage'];
        if ($skillMap[$sid]['latest_percentage'] === null) {
            $skillMap[$sid]['latest_percentage'] = $pct;
            $skillMap[$sid]['last_passed']       = (int) $att['passed'] === 1;
            $skillMap[$sid]['last_attempted_at'] = $att['attempted_at'];
        }
        if ($skillMap[$sid]['best_percentage'] === null || $pct > $skillMap[$sid]['best_percentage']) {
            $skillMap[$sid]['best_percentage'] = $pct;
        }
        $skillMap[$sid]['attempts_count']++;
    }

    $strengths        = [];
    $developing       = [];
    $needsImprovement = [];
    $unassessed       = [];
    $recommendations  = [];

    $scoreSum   = 0;
    $scoreCount = 0;

    foreach ($skillMap as $sid => &$entry) {
        $levelWeight = match ($entry['proficiency_level']) {
            'Advanced'     => 90,
            'Intermediate' => 70,
            'Beginner'     => 45,
            default        => 50,
        };

        if ($entry['latest_percentage'] !== null) {
            $latestPct = (float) $entry['latest_percentage'];
            // Combine 70% objective MCQ score + 30% self-rated proficiency
            $readiness = (int) round(($latestPct * 0.70) + ($levelWeight * 0.30));
            $entry['readiness_score'] = min(100, max(0, $readiness));
            $scoreSum += $entry['readiness_score'];
            $scoreCount++;

            if ($latestPct >= 75) {
                $entry['status_label'] = 'Strength';
                $entry['status_tone']  = 'teal';
                $entry['insight']      = sprintf(
                    'Strong command (%.0f%% on latest quiz). Ready for advanced practice or portfolio projects.',
                    $latestPct
                );
                $strengths[] = $entry;
            } elseif ($latestPct >= 55) {
                $entry['status_label'] = 'Developing';
                $entry['status_tone']  = 'purple';
                $entry['insight']      = sprintf(
                    'Good progress (%.0f%%). Review intermediate tutorials and step-by-step exercises to reach 75%%+.',
                    $latestPct
                );
                $developing[] = $entry;
            } else {
                $entry['status_label'] = 'Needs Improvement';
                $entry['status_tone']  = 'pink';
                $entry['insight']      = sprintf(
                    'Scored %.0f%% on assessment. Revisit core concepts in the Learning Hub and retake the quiz.',
                    $latestPct
                );
                $needsImprovement[] = $entry;
            }
        } else {
            // Rule logic when no MCQ attempt exists yet
            $entry['readiness_score'] = (int) round($levelWeight * 0.60);
            $scoreSum += $entry['readiness_score'];
            $scoreCount++;

            if ($entry['proficiency_level'] === 'Beginner') {
                $entry['status_label'] = 'Needs Improvement';
                $entry['status_tone']  = 'pink';
                $entry['insight']      = 'Currently at Beginner level with no verified MCQ score yet. Follow beginner guidance steps.';
                $needsImprovement[]    = $entry;
            } else {
                $entry['status_label'] = 'Unverified';
                $entry['status_tone']  = 'amber';
                $entry['insight']      = 'Declared ' . $entry['proficiency_level'] . ' proficiency — take the MCQ assessment to verify.';
            }
            $unassessed[] = $entry;
        }
    }
    unset($entry);

    $overallScore = $scoreCount > 0 ? (int) round($scoreSum / $scoreCount) : 0;

    // Generate concise actionable PHP rule recommendations
    if (empty($declaredRows)) {
        $recommendations[] = 'Add your current technical skills in Skill Management so SkillPath AI can map your profile to careers.';
    }
    if (!empty($needsImprovement)) {
        foreach (array_slice($needsImprovement, 0, 3) as $weak) {
            if ($weak['latest_percentage'] !== null) {
                $recommendations[] = sprintf(
                    'Prioritize %s (latest quiz: %.0f%%) — study its Learning Hub notes and complete the Step-by-Step Guidance exercises.',
                    $weak['skill_name'],
                    $weak['latest_percentage']
                );
            } else {
                $recommendations[] = sprintf(
                    'Level up %s from Beginner by completing its beginner guidance steps and taking the MCQ assessment.',
                    $weak['skill_name']
                );
            }
        }
    }
    if (!empty($unassessed)) {
        $names = array_map(static fn(array $r): string => (string) $r['skill_name'], array_slice($unassessed, 0, 2));
        $recommendations[] = 'Verify your declared skills by taking the MCQ assessments for: ' . implode(', ', $names) . '.';
    }
    if (!empty($strengths) && empty($needsImprovement)) {
        $recommendations[] = 'Your core assessed skills are strong! Explore Career Matching and Internship Listings to apply your strengths.';
    }

    return [
        'overall_score'     => $overallScore,
        'assessed_count'    => count(array_filter($skillMap, static fn(array $r): bool => $r['latest_percentage'] !== null)),
        'selected_count'    => count($declaredRows),
        'strengths'         => $strengths,
        'developing'        => $developing,
        'needs_improvement' => $needsImprovement,
        'unassessed'        => $unassessed,
        'skill_rows'        => array_values($skillMap),
        'recommendations'   => $recommendations,
    ];
}
