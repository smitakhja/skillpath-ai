<?php
/**
 * SkillPath AI — Optional AI Career Mentor Helper (Core PHP)
 *
 * Works seamlessly offline via deterministic PHP rule-based mentoring.
 * If AI_API_KEY is configured in config/app.php or environment, calls the
 * external chat completions API via cURL with automatic rule-based fallback.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/analyzer.php';
require_once __DIR__ . '/career_matcher.php';

/**
 * Build personalized mentoring guidance for a student prompt.
 *
 * @return array{mode: string, answer: string, suggested_resources: array<int, array<string, mixed>>}
 */
function generate_mentor_advice(PDO $pdo, int $userId, string $question): array
{
    $analysis = analyze_student_skills($pdo, $userId);
    $matches  = match_student_careers($pdo, $userId);
    $topMatch = $matches[0] ?? null;

    // Fetch student's profile goals
    $pStmt = $pdo->prepare('
        SELECT u.full_name, sp.education_level, sp.interests, sp.learning_goals, sp.weekly_hours
        FROM users u
        LEFT JOIN student_profiles sp ON sp.user_id = u.id
        WHERE u.id = ? LIMIT 1
    ');
    $pStmt->execute([$userId]);
    $profile = $pStmt->fetch() ?: [];

    // Collect relevant Learning Hub lessons for weak or missing skills
    $targetSkillIds = [];
    foreach ($analysis['needs_improvement'] as $weak) {
        $targetSkillIds[] = (int) $weak['skill_id'];
    }
    if ($topMatch) {
        foreach ($topMatch['missing_skills'] as $miss) {
            $targetSkillIds[] = (int) $miss['skill_id'];
        }
    }
    $targetSkillIds = array_values(array_unique($targetSkillIds));

    $resources = [];
    if (!empty($targetSkillIds)) {
        $placeholders = implode(',', array_fill(0, count($targetSkillIds), '?'));
        $rStmt = $pdo->prepare("
            SELECT l.id, l.title, l.lesson_type, l.level, l.duration_minutes, s.name AS skill_name
            FROM learning_lessons l
            INNER JOIN learning_topics t ON t.id = l.topic_id
            INNER JOIN skills s ON s.id = t.skill_id
            WHERE l.is_published = 1 AND t.skill_id IN ($placeholders)
            ORDER BY FIELD(l.level, 'Beginner', 'Intermediate', 'Advanced'), l.step_order ASC
            LIMIT 4
        ");
        $rStmt->execute($targetSkillIds);
        $resources = $rStmt->fetchAll();
    } else {
        $resources = $pdo->query("
            SELECT l.id, l.title, l.lesson_type, l.level, l.duration_minutes, s.name AS skill_name
            FROM learning_lessons l
            INNER JOIN learning_topics t ON t.id = l.topic_id
            INNER JOIN skills s ON s.id = t.skill_id
            WHERE l.is_published = 1
            ORDER BY l.id ASC
            LIMIT 4
        ")->fetchAll();
    }

    // Attempt live external AI API call ONLY if AI_API_KEY is configured and cURL exists
    if (AI_API_KEY !== '' && function_exists('curl_init')) {
        $aiReply = call_optional_ai_api($profile, $analysis, $topMatch, $question);
        if ($aiReply !== null) {
            return [
                'mode'                => 'Live AI API (' . AI_MODEL . ')',
                'answer'              => $aiReply,
                'suggested_resources' => $resources,
            ];
        }
    }

    // Rule-Based Offline Mentor (100% functional without any external API)
    $answer = build_rule_based_mentor_reply($profile, $analysis, $matches, $question);

    return [
        'mode'                => 'Smart Rule-Based Mentor (Offline Core PHP)',
        'answer'              => $answer,
        'suggested_resources' => $resources,
    ];
}

/**
 * Deterministic PHP career guidance response tailored to the student's live DB profile.
 */
function build_rule_based_mentor_reply(array $profile, array $analysis, array $matches, string $question): string
{
    $name        = $profile['full_name'] ?? 'Student';
    $weeklyHours = (int) ($profile['weekly_hours'] ?? 8);
    $topMatch    = $matches[0] ?? null;
    $qLower      = strtolower($question);

    $lines = [];
    $lines[] = "Hello {$name}, here is your personalized guidance based on your SkillPath AI profile and assessments:";
    $lines[] = '';
    $lines[] = sprintf(
        '1. Current Readiness Snapshot: Overall Skill Readiness is %d%% across %d selected skills (%d verified by MCQ assessments).',
        $analysis['overall_score'],
        $analysis['selected_count'],
        $analysis['assessed_count']
    );

    if (!empty($analysis['strengths'])) {
        $strongNames = array_map(static fn(array $s): string => (string) $s['skill_name'], $analysis['strengths']);
        $lines[] = '   - Top Strengths: ' . implode(', ', $strongNames) . '.';
    }
    if (!empty($analysis['needs_improvement'])) {
        $weakNames = array_map(static fn(array $w): string => (string) $w['skill_name'], $analysis['needs_improvement']);
        $lines[] = '   - Priority Improvement Areas: ' . implode(', ', $weakNames) . '.';
    }

    if ($topMatch) {
        $lines[] = '';
        $lines[] = sprintf(
            '2. Best Career Fit: %s (%d%% match).',
            $topMatch['career']['title'],
            $topMatch['match_percentage']
        );
        if (!empty($topMatch['missing_skills'])) {
            $missing = array_map(
                static fn(array $m): string => $m['skill_name'] . ' (' . $m['required_level'] . ')',
                $topMatch['missing_skills']
            );
            $lines[] = '   - Missing Skills to Unlock Higher Match: ' . implode(', ', $missing) . '.';
        }
        if (!empty($topMatch['level_up_skills'])) {
            $ups = array_map(static fn(array $u): string => (string) $u['skill_name'], $topMatch['level_up_skills']);
            $lines[] = '   - Skills to Level Up: ' . implode(', ', $ups) . '.';
        }
    }

    $lines[] = '';
    if (str_contains($qLower, 'intern') || str_contains($qLower, 'job') || str_contains($qLower, 'resume')) {
        $lines[] = '3. Internship Readiness Action Plan:';
        $lines[] = '   - Aim for 75%+ in at least 3 core MCQ assessments so recruiters can trust your proficiency.';
        $lines[] = '   - Build 1 clean end-to-end Core PHP + MySQL CRUD project on GitHub with clear documentation.';
        $lines[] = '   - Check the Internship Listings page for roles matching your strongest skills.';
    } elseif (str_contains($qLower, 'week') || str_contains($qLower, 'plan') || str_contains($qLower, 'study')) {
        $lines[] = "3. Weekly Study Schedule ({$weeklyHours} hrs/week):";
        $lines[] = '   - Dedicate 50% of your time to your highest-priority gap skill in the Learning Hub.';
        $lines[] = '   - Spend 30% completing the Step-by-Step Guidance practical exercises.';
        $lines[] = '   - Spend 20% testing yourself on MCQ Assessments and updating your Weekly Roadmap tasks.';
    } else {
        $lines[] = '3. Next Recommended Action Steps:';
        if (!empty($analysis['recommendations'])) {
            foreach (array_slice($analysis['recommendations'], 0, 3) as $rec) {
                $lines[] = '   - ' . $rec;
            }
        } else {
            $lines[] = '   - Keep completing weekly roadmap tasks and explore Step-by-Step Guidance for advanced exercises.';
        }
    }

    return implode("\n", $lines);
}

/**
 * Optional external LLM integration using PHP cURL when AI_API_KEY is supplied.
 */
function call_optional_ai_api(array $profile, array $analysis, ?array $topMatch, string $question): ?string
{
    $context = [
        'student_name'    => $profile['full_name'] ?? 'Student',
        'education'       => $profile['education_level'] ?? 'BCA Student',
        'goals'           => $profile['learning_goals'] ?? '',
        'overall_score'   => $analysis['overall_score'],
        'strengths'       => array_column($analysis['strengths'], 'skill_name'),
        'weak_skills'     => array_column($analysis['needs_improvement'], 'skill_name'),
        'top_career'      => $topMatch ? $topMatch['career']['title'] . ' (' . $topMatch['match_percentage'] . '%)' : 'Not matched yet',
    ];

    $payload = json_encode([
        'model'    => AI_MODEL,
        'messages' => [
            [
                'role'    => 'system',
                'content' => 'You are SkillPath AI Career Mentor for a BCA student. Be concise, practical, encouraging, and structure advice into clear numbered points.',
            ],
            [
                'role'    => 'user',
                'content' => "Student Data: " . json_encode($context) . "\n\nStudent Question: " . $question,
            ],
        ],
        'temperature' => 0.5,
        'max_tokens'  => 450,
    ]);

    if ($payload === false) {
        return null;
    }

    $ch = curl_init(AI_API_ENDPOINT);
    if ($ch === false) {
        return null;
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . AI_API_KEY,
        ],
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);

    if (!is_string($response) || $httpCode < 200 || $httpCode >= 300) {
        return null;
    }

    $decoded = json_decode($response, true);
    $content = $decoded['choices'][0]['message']['content'] ?? null;
    return is_string($content) && trim($content) !== '' ? trim($content) : null;
}
