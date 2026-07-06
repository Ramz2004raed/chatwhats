<?php
/**
 * Yatta Municipality – WhatsApp Cloud API Webhook
 *
 * This file contains clean placeholder functions ready to be wired to
 * the WhatsApp Cloud API.  No API keys are required now; the system
 * operates fully without them.
 *
 * TO CONNECT WHATSAPP LATER:
 *   1. Set whatsapp_enabled = 1 in settings table
 *   2. Save your API token in settings: whatsapp_token
 *   3. Save your Phone Number ID: whatsapp_phone_id
 *   4. Register this URL as your Meta webhook endpoint
 *   5. Fill in the send logic inside sendWhatsAppMessage()
 *
 * Webhook URL: http://your-domain/yatta-municipality/api/webhook.php
 */

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/api/classify.php';

header('Content-Type: application/json; charset=utf-8');

// ── Webhook Verification (Meta GET challenge) ─────────────────────────────────

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    verifyWebhook();
}

// ── Incoming Message Handler ──────────────────────────────────────────────────

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawBody = file_get_contents('php://input');

    // Only process when WhatsApp integration is enabled
    if (get_setting('whatsapp_enabled', '0') !== '1') {
        http_response_code(200);
        echo json_encode(['status' => 'disabled']);
        exit;
    }

    // Verify Meta signature (X-Hub-Signature-256)
    if (!verifySignature($rawBody)) {
        http_response_code(403);
        echo json_encode(['error' => 'Invalid signature']);
        exit;
    }

    $payload = json_decode($rawBody, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON payload']);
        exit;
    }

    receiveMessage($payload);

    http_response_code(200);
    echo json_encode(['status' => 'ok']);
}

// ─────────────────────────────────────────────────────────────────────────────
// Core Webhook Functions
// ─────────────────────────────────────────────────────────────────────────────

/**
 * verifySignature($body)
 *
 * Validates the X-Hub-Signature-256 header sent by Meta.
 * Returns true when WhatsApp token is not yet set (dev mode).
 */
function verifySignature(string $body): bool
{
    $token = get_setting('whatsapp_token', '');
    if (empty($token)) {
        // No token configured — allow during initial setup only
        error_log('WhatsApp: signature check skipped (no token configured)');
        return true;
    }

    $header = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';
    if (empty($header)) return false;

    $expected = 'sha256=' . hash_hmac('sha256', $body, $token);
    return hash_equals($expected, $header);
}

/**
 * verifyWebhook()
 *
 * Handles Meta's hub.challenge verification step.
 * Meta sends query params with dots: hub.mode, hub.verify_token, hub.challenge
 * PHP converts dots to underscores, so $_GET keys use underscores.
 */
function verifyWebhook(): void
{
    // Meta sends hub.mode etc.; PHP converts dots→underscores in $_GET
    $mode      = $_GET['hub_mode']          ?? '';
    $token     = $_GET['hub_verify_token']  ?? '';
    $challenge = $_GET['hub_challenge']     ?? '';

    $storedToken = get_setting('whatsapp_verify_token', '');

    if ($mode === 'subscribe' && $token === $storedToken) {
        http_response_code(200);
        echo $challenge;
        exit;
    }

    http_response_code(403);
    echo json_encode(['error' => 'Verification failed']);
    exit;
}

/**
 * receiveMessage($payload)
 *
 * Parses an incoming WhatsApp Cloud API webhook payload and creates a complaint.
 *
 * @param array $payload  Decoded JSON from Meta
 */
function receiveMessage(array $payload): void
{
    // --- REPLACE THIS BLOCK when connecting WhatsApp ---
    // Extract message from payload (WhatsApp Cloud API structure)
    try {
        $entry   = $payload['entry'][0]   ?? null;
        $changes = $entry['changes'][0]   ?? null;
        $value   = $changes['value']      ?? null;
        $msg     = $value['messages'][0]  ?? null;

        if (!$msg || $msg['type'] !== 'text') {
            // Only handle text messages for now
            return;
        }

        $from = preg_replace('/\D/', '', $msg['from']); // strip non-digits
        $text = $msg['text']['body'] ?? '';
        $name = $value['contacts'][0]['profile']['name'] ?? 'مواطن';

        if (empty($text)) return;

        // Auto-classify the complaint
        $classification = classifyComplaint($text);

        // Check if a complaint from this number already exists today
        $exists = Database::count(
            "SELECT COUNT(*) FROM complaints
              WHERE phone = ? AND DATE(created_at) = CURDATE()
              LIMIT 1",
            [$from]
        );

        if ($exists > 0) {
            // Could send a "we've received your complaint" message here
            sendWhatsAppMessage($from,
                "شكراً {$name}، لقد استلمنا شكواك مسبقاً اليوم. سيتم التواصل معك قريباً."
            );
            return;
        }

        $complaintNumber = generate_complaint_number();

        Database::insert(
            "INSERT INTO complaints
               (complaint_number, citizen_name, phone, whatsapp_number,
                complaint_text, category_id, priority, status, source)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'new', 'whatsapp')",
            [
                $complaintNumber, $name, $from, $from,
                $text,
                $classification['category_id'] ?: null,
                $classification['priority'],
            ]
        );

        log_activity('complaint_received_whatsapp',
            "شكوى جديدة من واتساب: {$complaintNumber}", 'complaint');

        // Acknowledge receipt
        sendWhatsAppMessage($from,
            "مرحباً {$name}،\nشكراً لتواصلك مع بلدية يطا.\n" .
            "تم استلام شكواك برقم: {$complaintNumber}\n" .
            "سيتم متابعتها في أقرب وقت ممكن."
        );

    } catch (Exception $e) {
        error_log('WhatsApp webhook error: ' . $e->getMessage());
    }
    // --- END BLOCK ---
}

/**
 * sendWhatsAppMessage($to, $message)
 *
 * Sends a WhatsApp text message via the Cloud API.
 * Currently a stub – fill in the HTTP call when ready.
 *
 * @param string $to      Recipient phone number (international format, digits only)
 * @param string $message Message body text
 */
function sendWhatsAppMessage(string $to, string $message): bool
{
    $enabled = get_setting('whatsapp_enabled', '0');
    if ($enabled !== '1') {
        // WhatsApp not enabled – log and return
        error_log("WhatsApp STUB sendMessage to {$to}: {$message}");
        return false;
    }

    // --- REPLACE THIS BLOCK with real API call ---
    $token   = get_setting('whatsapp_token',    '');
    $phoneId = get_setting('whatsapp_phone_id', '');

    if (empty($token) || empty($phoneId)) {
        error_log('WhatsApp credentials not configured');
        return false;
    }

    $url  = "https://graph.facebook.com/v18.0/{$phoneId}/messages";
    $body = json_encode([
        'messaging_product' => 'whatsapp',
        'to'                => $to,
        'type'              => 'text',
        'text'              => ['body' => $message],
    ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            "Authorization: Bearer {$token}",
        ],
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        error_log("WhatsApp API error {$httpCode}: {$response}");
        return false;
    }
    // --- END BLOCK ---

    return true;
}
