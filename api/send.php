<?php
/**
 * Yatta Municipality – WhatsApp Send API Endpoint
 *
 * Internal HTTP endpoint to send a WhatsApp message from the admin panel.
 * Only accessible to authenticated admin users.
 *
 * POST /api/send.php
 * Body (JSON): { "to": "0599...", "message": "...", "complaint_id": 5 }
 */

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/api/webhook.php'; // shares sendWhatsAppMessage()

header('Content-Type: application/json; charset=utf-8');

// Must be logged-in
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

$body        = json_decode(file_get_contents('php://input'), true);
$to          = preg_replace('/\D/', '', $body['to']       ?? '');
$message     = trim($body['message']     ?? '');
$complaintId = (int) ($body['complaint_id'] ?? 0);

if (empty($to) || empty($message)) {
    http_response_code(400);
    echo json_encode(['error' => 'to and message are required']);
    exit;
}

$sent = sendWhatsAppMessage($to, $message);

if ($sent && $complaintId > 0) {
    // Record reply in DB
    Database::execute(
        "INSERT INTO replies (complaint_id, admin_id, message, sent_via) VALUES (?, ?, ?, 'whatsapp')",
        [$complaintId, auth_user()['id'], $message]
    );
    log_activity('whatsapp_sent', "رسالة واتساب أُرسلت للشكوى #{$complaintId}", 'complaint', $complaintId);
}

echo json_encode([
    'success' => $sent,
    'message' => $sent ? 'تم الإرسال بنجاح' : 'واتساب غير مفعّل أو حدث خطأ',
]);
