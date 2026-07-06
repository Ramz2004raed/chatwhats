<?php
/**
 * Yatta Municipality – Keyword-Based Classifier
 *
 * This module classifies complaint text into categories using keyword matching.
 * It is intentionally designed to be replaceable with an AI backend:
 * - swap classifyText() to call OpenAI/Gemini API
 * - swap detectPriority() to use AI severity scoring
 *
 * Usage (internal):
 *   require_once ROOT_PATH . '/api/classify.php';
 *   $result = classifyComplaint($text);
 *   // Returns: ['category_id' => int, 'priority' => string, 'confidence' => float]
 */

// ── Keyword → Category Map ────────────────────────────────────────────────────
// Keys are MySQL category IDs (match seed data in database.sql)

const CATEGORY_KEYWORDS = [
    1 => [ // طرق وأرصفة
        'حفرة', 'حفر', 'طريق', 'شارع', 'رصيف', 'إسفلت', 'تلف', 'كسر',
        'مطب', 'تشقق', 'رصف', 'حادثة', 'سقوط',
    ],
    2 => [ // مياه وصرف صحي
        'ماء', 'مياه', 'انقطاع', 'تسرب', 'شبكة المياه', 'أنبوب', 'صرف صحي',
        'مجاري', 'طفح', 'بالوعة', 'ضغط المياه',
    ],
    3 => [ // كهرباء
        'كهرباء', 'انقطاع كهرباء', 'تيار', 'فصل', 'كابل', 'عمود كهرباء',
        'محول', 'كهربائي', 'بدون كهرباء', 'انقطع التيار',
    ],
    4 => [ // إضاءة
        'إضاءة', 'إنارة', 'مصباح', 'عمود إنارة', 'ظلام', 'ليل', 'ضوء الشارع',
        'لمبة', 'نور', 'تعطل الإضاءة',
    ],
    5 => [ // نظافة وصحة
        'نظافة', 'نفايات', 'قمامة', 'زبالة', 'حاوية', 'تراكم', 'مكب',
        'روائح', 'صحة', 'حشرات', 'فئران', 'تنظيف', 'جمع النفايات',
    ],
    6 => [ // إنشاءات
        'بناء', 'مخالفة', 'حفر غير مرخص', 'ترخيص', 'عمارة', 'بناء مخالف',
        'مخالف', 'هدم', 'إنشاء', 'تعدي',
    ],
    7 => [ // بيئة
        'تلوث', 'بيئة', 'دخان', 'حرق', 'مصنع', 'روائح كريهة', 'مياه ملوثة',
        'بيئي', 'تلوث هواء',
    ],
    8 => [ // طوارئ
        'طارئ', 'طوارئ', 'خطر', 'حريق', 'إصابة', 'حادث', 'ضحية',
        'إسعاف', 'فوري', 'عاجل جداً', 'خطير',
    ],
];

// ── Priority Keywords ─────────────────────────────────────────────────────────

const PRIORITY_KEYWORDS = [
    'urgent' => ['طارئ', 'طوارئ', 'خطر', 'فوري', 'عاجل جداً', 'حريق', 'حادث', 'ضحية', 'خطير'],
    'high'   => ['عاجل', 'سريع', 'ضرورة', 'أسبوع', 'خمسة أيام', 'مستعجل', 'لا يتحمل'],
    'low'    => ['ملاحظة', 'اقتراح', 'تحسين', 'بسيط', 'صغير', 'طفيف'],
];

// ── Main Classification Function ──────────────────────────────────────────────

/**
 * Classify complaint text.
 *
 * @return array{category_id:int, priority:string, confidence:float}
 */
function classifyComplaint(string $text): array
{
    $categoryId = classifyText($text);
    $priority   = detectPriority($text);

    // confidence: ratio of matched keywords to total in winning category
    $confidence = $categoryId > 0
        ? calculateConfidence($text, CATEGORY_KEYWORDS[$categoryId])
        : 0.0;

    return [
        'category_id' => $categoryId,
        'priority'    => $priority,
        'confidence'  => $confidence,
    ];
}

/**
 * Determine the best-matching category ID (returns 9 = "أخرى" as fallback).
 */
function classifyText(string $text): int
{
    $text   = mb_strtolower($text, 'UTF-8');
    $scores = [];

    foreach (CATEGORY_KEYWORDS as $catId => $keywords) {
        $score = 0;
        foreach ($keywords as $kw) {
            if (mb_strpos($text, mb_strtolower($kw, 'UTF-8'), 0, 'UTF-8') !== false) {
                $score++;
            }
        }
        if ($score > 0) {
            $scores[$catId] = $score;
        }
    }

    if (empty($scores)) {
        return 9; // أخرى
    }

    arsort($scores);
    return (int) array_key_first($scores);
}

/**
 * Detect complaint priority from text.
 */
function detectPriority(string $text): string
{
    $text = mb_strtolower($text, 'UTF-8');
    foreach (PRIORITY_KEYWORDS as $level => $keywords) {
        foreach ($keywords as $kw) {
            if (mb_strpos($text, mb_strtolower($kw, 'UTF-8'), 0, 'UTF-8') !== false) {
                return $level;
            }
        }
    }
    return 'medium';
}

/**
 * Calculate keyword match confidence (0.0 – 1.0).
 */
function calculateConfidence(string $text, array $keywords): float
{
    $text    = mb_strtolower($text, 'UTF-8');
    $matched = 0;
    foreach ($keywords as $kw) {
        if (mb_strpos($text, mb_strtolower($kw, 'UTF-8'), 0, 'UTF-8') !== false) {
            $matched++;
        }
    }
    return round($matched / max(1, count($keywords)), 2);
}

// ── JSON API Endpoint (when called directly via HTTP) ─────────────────────────

if (basename(__FILE__) === basename($_SERVER['PHP_SELF'])) {
    header('Content-Type: application/json; charset=utf-8');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Method Not Allowed']);
        exit;
    }

    $body = json_decode(file_get_contents('php://input'), true);
    $text = trim($body['text'] ?? '');

    if (empty($text)) {
        http_response_code(400);
        echo json_encode(['error' => 'text field is required']);
        exit;
    }

    echo json_encode(classifyComplaint($text));
}
