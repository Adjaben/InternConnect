<?php
/**
 * InternLink - Smart Recommendation Engine
 * Scores opportunities 0–100 based on profile, skills, history, etc.
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

/**
 * Fetch user profile context for scoring.
 */
function get_user_recommendation_context(int $userId): array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch() ?: [];

    $skills = db()->prepare('SELECT skill_id FROM user_skills WHERE user_id = ?');
    $skills->execute([$userId]);
    $skillIds = array_map('intval', $skills->fetchAll(PDO::FETCH_COLUMN));

    $interests = db()->prepare('SELECT interest_id FROM user_interests WHERE user_id = ?');
    $interests->execute([$userId]);
    $interestIds = array_map('intval', $interests->fetchAll(PDO::FETCH_COLUMN));

    $industries = db()->prepare('SELECT industry_id FROM user_preferred_industries WHERE user_id = ?');
    $industries->execute([$userId]);
    $industryIds = array_map('intval', $industries->fetchAll(PDO::FETCH_COLUMN));

    $saved = db()->prepare('SELECT opportunity_id FROM saved_opportunities WHERE user_id = ?');
    $saved->execute([$userId]);
    $savedIds = array_map('intval', $saved->fetchAll(PDO::FETCH_COLUMN));

    $applied = db()->prepare('SELECT opportunity_id FROM applications WHERE user_id = ?');
    $applied->execute([$userId]);
    $appliedIds = array_map('intval', $applied->fetchAll(PDO::FETCH_COLUMN));

    $history = db()->prepare(
        'SELECT keyword, filters_json FROM user_search_history WHERE user_id = ? ORDER BY created_at DESC LIMIT 20'
    );
    $history->execute([$userId]);
    $searches = $history->fetchAll();

    return [
        'user' => $user,
        'skill_ids' => $skillIds,
        'interest_ids' => $interestIds,
        'industry_ids' => $industryIds,
        'saved_ids' => $savedIds,
        'applied_ids' => $appliedIds,
        'searches' => $searches,
    ];
}

/**
 * Score a single opportunity against user context.
 *
 * @return array{score:float,breakdown:array,reasons:array}
 */
function score_opportunity(array $opportunity, array $context): array
{
    $user = $context['user'];
    $reasons = [];

    // --- Skills ---
    $oppSkillsStmt = db()->prepare(
        'SELECT skill_id, is_required FROM opportunity_skills WHERE opportunity_id = ?'
    );
    $oppSkillsStmt->execute([(int)$opportunity['id']]);
    $oppSkills = $oppSkillsStmt->fetchAll();
    $required = [];
    $preferred = [];
    foreach ($oppSkills as $s) {
        if ((int)$s['is_required'] === 1) {
            $required[] = (int)$s['skill_id'];
        } else {
            $preferred[] = (int)$s['skill_id'];
        }
    }
    $userSkills = $context['skill_ids'];
    $reqMatch = $required ? count(array_intersect($required, $userSkills)) / count($required) : 0.7;
    $prefMatch = $preferred ? count(array_intersect($preferred, $userSkills)) / count($preferred) : 0.5;
    $skillScore = ($reqMatch * 0.75 + $prefMatch * 0.25) * 100;
    if ($reqMatch >= 0.5) {
        $reasons[] = 'Your skills match ' . round($reqMatch * 100) . '% of required skills';
    }

    // --- Education / GPA / Degree ---
    $eduScore = 70.0;
    $userGpa = isset($user['gpa']) ? (float)$user['gpa'] : null;
    $reqGpa = isset($opportunity['required_gpa']) ? (float)$opportunity['required_gpa'] : null;
    if ($reqGpa !== null && $userGpa !== null) {
        if ($userGpa >= $reqGpa) {
            $eduScore = min(100, 80 + (($userGpa - $reqGpa) * 20));
            $reasons[] = 'Your GPA meets the requirement';
        } else {
            $eduScore = max(20, 60 - (($reqGpa - $userGpa) * 40));
        }
    }
    if (!empty($opportunity['required_degree']) && !empty($user['degree'])) {
        similar_text(strtolower($opportunity['required_degree']), strtolower($user['degree']), $pct);
        if ($pct >= 50) {
            $eduScore = min(100, $eduScore + 15);
            $reasons[] = 'Your degree aligns with this role';
        }
    }
    if (!empty($opportunity['required_education_level_id']) && !empty($user['education_level_id'])) {
        if ((int)$user['education_level_id'] >= (int)$opportunity['required_education_level_id']) {
            $eduScore = min(100, $eduScore + 10);
        } else {
            $eduScore = max(30, $eduScore - 20);
        }
    }

    // --- Experience ---
    $userExp = (float)($user['experience_years'] ?? 0);
    $reqExp = (float)($opportunity['required_experience_years'] ?? 0);
    if ($reqExp <= 0) {
        $expScore = 85.0;
    } elseif ($userExp >= $reqExp) {
        $expScore = min(100, 80 + ($userExp - $reqExp) * 10);
        $reasons[] = 'You meet the experience requirement';
    } else {
        $expScore = max(25, 70 * ($userExp / max($reqExp, 0.1)));
    }

    // --- Location / remote / hybrid ---
    $locScore = 50.0;
    $userLoc = strtolower((string)($user['location'] ?? ''));
    $oppLoc = strtolower((string)($opportunity['location'] ?? ''));
    $prefs = strtolower((string)($user['preferred_locations'] ?? ''));
    $jobTypes = (string)($user['preferred_job_types'] ?? '');

    if ((int)$opportunity['is_remote'] === 1) {
        $locScore = 95.0;
        $reasons[] = 'Remote-friendly opportunity';
        if (str_contains($jobTypes, 'remote')) {
            $locScore = 100;
        }
    } elseif ($userLoc && $oppLoc && (str_contains($oppLoc, $userLoc) || str_contains($userLoc, $oppLoc))) {
        $locScore = 100;
        $reasons[] = 'Located in your area';
    } elseif ($prefs && $oppLoc && str_contains($prefs, explode(',', $oppLoc)[0])) {
        $locScore = 90;
        $reasons[] = 'Matches your preferred locations';
    } elseif ((int)$opportunity['is_hybrid'] === 1 && str_contains($jobTypes, 'hybrid')) {
        $locScore = 80;
    }

    // --- Interests & industry ---
    $oppIntStmt = db()->prepare('SELECT interest_id FROM opportunity_interests WHERE opportunity_id = ?');
    $oppIntStmt->execute([(int)$opportunity['id']]);
    $oppInterests = array_map('intval', $oppIntStmt->fetchAll(PDO::FETCH_COLUMN));
    $interestOverlap = $oppInterests
        ? count(array_intersect($oppInterests, $context['interest_ids'])) / count($oppInterests)
        : 0.4;
    $interestScore = $interestOverlap * 100;
    if ($interestOverlap >= 0.5) {
        $reasons[] = 'Aligns with your career interests';
    }
    if (!empty($opportunity['industry_id']) && in_array((int)$opportunity['industry_id'], $context['industry_ids'], true)) {
        $interestScore = min(100, $interestScore + 20);
        $reasons[] = 'Matches your preferred industry';
    }

    // Job type preference
    $jt = $opportunity['job_type'] ?? '';
    if ($jt && str_contains($jobTypes, $jt)) {
        $interestScore = min(100, $interestScore + 10);
    }

    // --- History (search / saved / similar applied) ---
    $histScore = 40.0;
    if (in_array((int)$opportunity['id'], $context['saved_ids'], true)) {
        $histScore = 100;
        $reasons[] = 'You previously saved this opportunity';
    } else {
        $title = strtolower($opportunity['title'] . ' ' . ($opportunity['description'] ?? ''));
        foreach ($context['searches'] as $search) {
            $kw = strtolower(trim((string)($search['keyword'] ?? '')));
            if ($kw !== '' && str_contains($title, $kw)) {
                $histScore = max($histScore, 85);
                $reasons[] = 'Related to your recent searches';
                break;
            }
        }
        // Similarity to applied: same company or industry
        if ($context['applied_ids']) {
            $placeholders = implode(',', array_fill(0, count($context['applied_ids']), '?'));
            $stmt = db()->prepare(
                "SELECT industry_id, company_id FROM opportunities WHERE id IN ($placeholders)"
            );
            $stmt->execute($context['applied_ids']);
            foreach ($stmt->fetchAll() as $prev) {
                if ((int)$prev['company_id'] === (int)$opportunity['company_id']) {
                    $histScore = max($histScore, 75);
                }
                if (!empty($opportunity['industry_id']) && (int)$prev['industry_id'] === (int)$opportunity['industry_id']) {
                    $histScore = max($histScore, 70);
                }
            }
        }
    }

    $score = (
        $skillScore * REC_WEIGHT_SKILLS +
        $eduScore * REC_WEIGHT_EDUCATION +
        $expScore * REC_WEIGHT_EXPERIENCE +
        $locScore * REC_WEIGHT_LOCATION +
        $interestScore * REC_WEIGHT_INTERESTS +
        $histScore * REC_WEIGHT_HISTORY
    );

    $score = round(max(0, min(100, $score)), 2);

    if (!$reasons) {
        $reasons[] = 'General profile compatibility';
    }

    return [
        'score' => $score,
        'breakdown' => [
            'skill_match' => round($skillScore, 2),
            'education_match' => round($eduScore, 2),
            'experience_match' => round($expScore, 2),
            'location_match' => round($locScore, 2),
            'interest_match' => round($interestScore, 2),
            'history_match' => round($histScore, 2),
        ],
        'reasons' => array_values(array_unique($reasons)),
    ];
}

/**
 * Estimate acceptance probability (0–100).
 */
function estimate_acceptance_probability(array $opportunity, float $candidateScore, ?array $company = null): float
{
    $applicants = max(1, (int)($opportunity['applications_count'] ?? 1));
    $positions = max(1, (int)($opportunity['positions_available'] ?? 1));
    $competition = min(1, $positions / $applicants);

    $hiringRate = 20.0;
    if ($company && $company['hiring_rate'] !== null) {
        $hiringRate = (float)$company['hiring_rate'];
    }

    // Blend: candidate strength, competition, historical hiring
    $prob = ($candidateScore * 0.45) + ($competition * 100 * 0.25) + ($hiringRate * 0.30);
    return round(max(1, min(95, $prob)), 2);
}

/**
 * Generate and persist recommendations for a user.
 */
function generate_recommendations(int $userId, int $limit = 50): array
{
    $context = get_user_recommendation_context($userId);
    $applied = $context['applied_ids'];

    $sql = "SELECT o.*, c.company_name, c.logo_path, c.hiring_rate, c.slug AS company_slug
            FROM opportunities o
            JOIN companies c ON c.id = o.company_id
            WHERE o.status = 'published'
              AND (o.application_deadline IS NULL OR o.application_deadline >= CURDATE())";
    $params = [];
    if ($applied) {
        $placeholders = implode(',', array_fill(0, count($applied), '?'));
        $sql .= " AND o.id NOT IN ($placeholders)";
        $params = $applied;
    }
    $sql .= ' ORDER BY o.created_at DESC LIMIT 200';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $opportunities = $stmt->fetchAll();

    $results = [];
    $upsert = db()->prepare(
        'INSERT INTO recommendations
            (user_id, opportunity_id, score, skill_score, education_score, experience_score,
             location_score, interest_score, history_score, reasons_json, generated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
         ON DUPLICATE KEY UPDATE
            score = VALUES(score),
            skill_score = VALUES(skill_score),
            education_score = VALUES(education_score),
            experience_score = VALUES(experience_score),
            location_score = VALUES(location_score),
            interest_score = VALUES(interest_score),
            history_score = VALUES(history_score),
            reasons_json = VALUES(reasons_json),
            generated_at = NOW()'
    );

    foreach ($opportunities as $opp) {
        $scored = score_opportunity($opp, $context);
        $upsert->execute([
            $userId,
            (int)$opp['id'],
            $scored['score'],
            $scored['breakdown']['skill_match'],
            $scored['breakdown']['education_match'],
            $scored['breakdown']['experience_match'],
            $scored['breakdown']['location_match'],
            $scored['breakdown']['interest_match'],
            $scored['breakdown']['history_match'],
            json_encode($scored['reasons']),
        ]);
        $results[] = array_merge($opp, [
            'match_score' => $scored['score'],
            'breakdown' => $scored['breakdown'],
            'reasons' => $scored['reasons'],
        ]);
    }

    usort($results, static fn($a, $b) => $b['match_score'] <=> $a['match_score']);
    return array_slice($results, 0, $limit);
}

/**
 * Get stored recommendations ordered by score.
 */
function get_recommendations(int $userId, int $limit = 20, bool $refresh = false): array
{
    if ($refresh) {
        return generate_recommendations($userId, $limit);
    }

    $stmt = db()->prepare(
        'SELECT r.*, o.*, c.company_name, c.logo_path, c.slug AS company_slug
         FROM recommendations r
         JOIN opportunities o ON o.id = r.opportunity_id
         JOIN companies c ON c.id = o.company_id
         WHERE r.user_id = ? AND o.status = \'published\'
         ORDER BY r.score DESC
         LIMIT ?'
    );
    $stmt->bindValue(1, $userId, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    if (!$rows) {
        return generate_recommendations($userId, $limit);
    }

    foreach ($rows as &$row) {
        $row['match_score'] = (float)$row['score'];
        $row['reasons'] = json_decode($row['reasons_json'] ?? '[]', true) ?: [];
        $row['breakdown'] = [
            'skill_match' => (float)$row['skill_score'],
            'education_match' => (float)$row['education_score'],
            'experience_match' => (float)$row['experience_score'],
            'location_match' => (float)$row['location_score'],
            'interest_match' => (float)$row['interest_score'],
            'history_match' => (float)$row['history_score'],
        ];
    }
    return $rows;
}

/**
 * Match details for opportunity details page.
 */
function get_opportunity_match(int $userId, array $opportunity): array
{
    $context = get_user_recommendation_context($userId);
    $scored = score_opportunity($opportunity, $context);

    $companyStmt = db()->prepare('SELECT * FROM companies WHERE id = ?');
    $companyStmt->execute([(int)$opportunity['company_id']]);
    $company = $companyStmt->fetch() ?: null;

    $acceptance = estimate_acceptance_probability($opportunity, $scored['score'], $company);
    [$label, $badge] = acceptance_label($acceptance);

    return [
        'overall' => $scored['score'],
        'breakdown' => $scored['breakdown'],
        'reasons' => $scored['reasons'],
        'acceptance_probability' => $acceptance,
        'acceptance_label' => $label,
        'acceptance_badge' => $badge,
    ];
}

/**
 * Find similar opportunities.
 */
function get_similar_opportunities(int $opportunityId, int $limit = 4): array
{
    $stmt = db()->prepare('SELECT * FROM opportunities WHERE id = ?');
    $stmt->execute([$opportunityId]);
    $opp = $stmt->fetch();
    if (!$opp) {
        return [];
    }

    $sql = "SELECT o.*, c.company_name, c.logo_path
            FROM opportunities o
            JOIN companies c ON c.id = o.company_id
            WHERE o.status = 'published' AND o.id <> ?
              AND (
                o.industry_id = ?
                OR o.company_id = ?
                OR o.location = ?
                OR o.job_type = ?
              )
            ORDER BY o.applications_count DESC, o.created_at DESC
            LIMIT ?";
    $stmt = db()->prepare($sql);
    $stmt->bindValue(1, $opportunityId, PDO::PARAM_INT);
    $stmt->bindValue(2, $opp['industry_id']);
    $stmt->bindValue(3, $opp['company_id'], PDO::PARAM_INT);
    $stmt->bindValue(4, $opp['location']);
    $stmt->bindValue(5, $opp['job_type']);
    $stmt->bindValue(6, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}
