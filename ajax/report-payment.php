<?php

declare(strict_types=1);

// ==========================================
// PRODUCTION CONFIGURATION
// ==========================================

ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');

error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

// ==========================================
// TEMPORARY PAYMENT DIAGNOSTIC
// Set false after resolving the issue.
// ==========================================

$paymentDebug = true;

$stage = 'bootstrap';
$action = '';
$authenticated = false;

try {

    // ======================================
    // LOAD CONFIGURATION
    // ======================================

    $stage = 'load_autoload';

    require_once __DIR__ . '/../config/autoload.php';

    $stage = 'load_report_payment';

    require_once __DIR__ . '/../config/report-payment.php';

    $stage = 'load_checkout_offers';

    require_once __DIR__ . '/../config/checkout-offers.php';

    // ======================================
    // REQUEST VALIDATION
    // ======================================

    $stage = 'request_method';

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {

        http_response_code(405);

        throw new InvalidArgumentException(
            'POST required.'
        );
    }

    $stage = 'read_request';

    $raw = file_get_contents(
        'php://input',
        false,
        null,
        0,
        65537
    );

    if ($raw === false) {

        throw new RuntimeException(
            'Unable to read request.'
        );
    }

    if (strlen($raw) > 65536) {

        throw new InvalidArgumentException(
            'Request too large.'
        );
    }

    $stage = 'decode_json';

    $x = json_decode(
        $raw,
        true,
        32,
        JSON_THROW_ON_ERROR
    );

    if (!is_array($x)) {

        throw new InvalidArgumentException(
            'Invalid request body.'
        );
    }

    $action = is_string($x['action'] ?? null)
        ? $x['action']
        : '';

    // ======================================
    // CSRF SECURITY
    // ======================================

    $stage = 'csrf_validation';

    if (
        !is_string($x['csrf'] ?? null) ||
        !is_string(
            $_SESSION['astro_customer_csrf'] ?? null
        ) ||
        !hash_equals(
            $_SESSION['astro_customer_csrf'],
            $x['csrf']
        )
    ) {

        http_response_code(403);

        echo json_encode([

            'success' => false,

            'message' =>
                'Security token expired. Reload the page and try again.'

        ]);

        exit;
    }

    // ======================================
    // CUSTOMER AUTHENTICATION
    // ======================================

    $stage = 'customer_authentication';

    $c = caUser($db);

    if (!$c) {

        http_response_code(401);

        echo json_encode([

            'success' => false,

            'message' => 'Please log in again.'

        ]);

        exit;
    }

    $authenticated = true;

    // ======================================
    // ASTRO DOMAIN VALIDATION
    // ======================================

    $stage = 'domain_lookup';

    $slug = is_string($x['slug'] ?? null)
        ? $x['slug']
        : '';

    $d = customerFindAstroDomain(
        $db,
        $slug
    );

    if (
        !$d ||
        (int)($d['status'] ?? 0) !== 1 ||
        ($d['publish_status'] ?? '') !== 'published' ||
        !empty($d['trash_status'])
    ) {

        throw new InvalidArgumentException(
            'Service unavailable.'
        );
    }

    // ======================================
    // CUSTOMER REPORT OWNERSHIP
    // ======================================

    $stage = 'prepare_report_owner';

    rpPrepareOwner($db, $c);

    // ======================================
    // REPORT SUMMARY
    // ======================================

    $summary = static function (array $r): array {

        $amount = (int)$r['amount_paise'];

        return [

            'id' => (int)$r['id'],

            'language' => $r['language_code'],

            'amount' => $amount,

            'amount_paise' => $amount,

            'amount_rupees' => number_format(
                $amount / 100,
                2,
                '.',
                ''
            ),

            'unlocked' => rpUnlocked($r)

        ];
    };

    // ======================================
    // LOOKUP EXISTING REPORT
    // ======================================

    if ($action === 'lookup') {

        $stage = 'lookup_validate_dob';

        $dob = $x['dob'] ?? '';

        $stage = 'lookup_existing_report';

        $r = rpValidDob($dob)
            ? rpByDob($db, $c, $d, $dob)
            : null;

        if ($r) {

            $stage = 'lookup_remember_report';

            rpRemember(
                $d,
                (int)$r['id']
            );
        }

        echo json_encode([

            'success' => true,

            'id' => $r
                ? (int)$r['id']
                : null,

            'language' => $r
                ? $r['language_code']
                : null

        ]);

        exit;
    }

    // ======================================
    // RESTORE EXISTING REPORT
    // ======================================

    if ($action === 'restore') {

        $stage = 'restore_owner_validation';

        $owner = rpOwner($c);

        $stage = 'restore_database_query';

        $q = $db->prepare("

            SELECT *

            FROM customer_astro_reports

            WHERE id = ?

              AND customer_id = ?

              AND astro_domain_id = ?

              AND owner_hash = ?

        ");

        $q->execute([

            (int)($x['id'] ?? 0),

            $c['id'],

            $d['id'],

            $owner

        ]);

        $r = $q->fetch(PDO::FETCH_ASSOC);

        $stage = 'restore_report_response';

        echo json_encode([

            'success' => true,

            'report' => $r

                ? $summary($r) + [

                    'input' => json_decode(
                        $r['input_json'],
                        true,
                        32,
                        JSON_THROW_ON_ERROR
                    ),

                    'ai_error_status' => (int)(
                        $r['ai_error_status'] ?? 0
                    ),

                    'retry_after' => max(
                        0,
                        (int)(
                            !empty($r['ai_retry_after'])

                            ? strtotime(
                                $r['ai_retry_after'] . ' UTC'
                            ) - time()

                            : 0
                        )
                    )

                ]

                : null

        ], JSON_THROW_ON_ERROR);

        exit;
    }

    // ======================================
    // CREATE CUSTOMER REPORT
    // ======================================

    if ($action === 'create') {

        // Validate submitted form data.

        $stage = 'create_validate_input';

        $json = rpInput(

            $d,

            $x['input'] ?? null,

            $x['language'] ?? null

        );

        // Calculate report price.

        $stage = 'create_calculate_price';

        $free = (int)$d['is_free'] === 1;

        $amount = $free

            ? 0

            : (int)round(
                (float)$d['actual_price'] * 100
            );

        if (!$free && $amount < 100) {

            throw new RuntimeException(
                'Invalid configured price.'
            );
        }

        // Validate report owner.

        $stage = 'create_validate_owner';

        $owner = rpOwner($c);

        // Prevent duplicate report creation.

        $stage = 'create_acquire_lock';

        $lock = hash(

            'sha256',

            'report:' .
            $c['id'] . ':' .
            $d['id']

        );

        $l = $db->prepare(
            'SELECT GET_LOCK(?, 10)'
        );

        $l->execute([$lock]);

        if ((int)$l->fetchColumn() !== 1) {

            throw new RuntimeException(
                'Report busy.'
            );
        }

        try {

            // ==============================
            // EXTRACT DATE OF BIRTH
            // ==============================

            $stage = 'create_extract_dob';

            $dob = rpDob(

                $d,

                json_decode(
                    $json,
                    true,
                    32,
                    JSON_THROW_ON_ERROR
                )

            );

            // ==============================
            // FIND EXISTING REPORT
            // ==============================

            $stage = 'create_find_existing_report';

            $old = rpByDob(
                $db,
                $c,
                $d,
                $dob
            );

            if ($old) {

                $stage = 'create_reuse_existing_report';

                $id = (int)$old['id'];

                $prefLang = $old['language_code'];

                $out = $summary($old) + [

                    'existing' => true

                ];

            } else {

                // ==========================
                // INSERT NEW REPORT
                // ==========================

                $stage = 'create_insert_report';

                $prefLang = $x['language'];

                $s = $db->prepare("

                    INSERT INTO customer_astro_reports (

                        customer_id,

                        astro_domain_id,

                        owner_hash,

                        input_json,

                        language_code,

                        amount_paise,

                        subscription_status,

                        payment_status

                    )

                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)

                ");

                $s->execute([

                    $c['id'],

                    $d['id'],

                    $owner,

                    $json,

                    $prefLang,

                    $amount,

                    (int)$free,

                    $free ? 'free' : 'pending'

                ]);

                $id = (int)$db->lastInsertId();

                $out = [

                    'id' => $id,

                    'unlocked' => $free,

                    'amount' => $amount,

                    'amount_paise' => $amount,

                    'amount_rupees' => number_format(

                        $amount / 100,

                        2,

                        '.',

                        ''

                    )

                ];
            }

            // ==============================
            // REMEMBER REPORT
            // ==============================

            $stage = 'create_remember_report';

            rpRemember(
                $d,
                $id
            );

            // ==============================
            // SAVE CUSTOMER PREFERENCES
            // ==============================

            $stage = 'create_save_preferences';

            try {

                rpPrefSave(

                    $db,

                    $c,

                    $d,

                    $dob,

                    $prefLang

                );

            } catch (Throwable $e) {

                error_log(

                    'Report preference save failed: ' .

                    get_class($e) .

                    ' | Code: ' .

                    $e->getCode()

                );
            }

        } finally {

            // Release lock without hiding
            // the original report error.

            try {

                $release = $db->prepare(
                    'SELECT RELEASE_LOCK(?)'
                );

                $release->execute([$lock]);

            } catch (Throwable $lockError) {

                error_log(
                    'Report lock release failed: ' .
                    get_class($lockError)
                );
            }
        }

        $stage = 'create_success_response';

        echo json_encode(

            ['success' => true] + $out,

            JSON_THROW_ON_ERROR

        );

        exit;
    }

    // ======================================
    // CHECKOUT QUOTE
    // RAZORPAY ORDER
    // PAYMENT VERIFICATION
    // ======================================

    if (
        in_array(
            $action,
            ['quote', 'order', 'verify'],
            true
        )
    ) {

        $stage = 'checkout_' . $action;

        $result = coAction(

            $db,

            $c,

            $d,

            $x,

            $action

        );

        $stage = 'checkout_' . $action . '_response';

        echo json_encode(

            ['success' => true] + $result,

            JSON_THROW_ON_ERROR

        );

        exit;
    }

    // ======================================
    // UNSUPPORTED ACTION
    // ======================================

    $stage = 'unsupported_action';

    throw new InvalidArgumentException(
        'Unsupported payment action. Reload the page.'
    );

} catch (Throwable $e) {

    // ======================================
    // SAFE ERROR DIAGNOSTIC
    // ======================================

    $safeAction = in_array(

        $action,

        [
            'lookup',
            'restore',
            'create',
            'quote',
            'order',
            'verify'
        ],

        true

    ) ? $action : 'unknown';

    $errorId = bin2hex(random_bytes(8));

    $validation =

        $e instanceof InvalidArgumentException ||

        $e instanceof JsonException;

    $diagnostic = [

        'error_id' => $errorId,

        'stage' => $stage,

        'action' => $safeAction,

        'type' => get_class($e),

        'code' => (string)$e->getCode(),

        'file' => basename($e->getFile()),

        'line' => $e->getLine()

    ];

    // ======================================
    // MYSQL ERROR INFORMATION
    // ======================================

    if ($e instanceof PDOException) {

        $diagnostic['sqlstate'] =
            $e->errorInfo[0] ?? null;

        $diagnostic['mysql_error'] =
            $e->errorInfo[1] ?? null;
    }

    // ======================================
    // SERVER ERROR LOG
    // ======================================

    error_log(

        'AARADHANAI PAYMENT ERROR: ' .

        json_encode(

            $diagnostic,

            JSON_INVALID_UTF8_SUBSTITUTE

        )

    );

    // ======================================
    // HTTP RESPONSE STATUS
    // ======================================

    if (http_response_code() < 400) {

        http_response_code(

            $validation ? 400 : 500

        );
    }

    // ======================================
    // CUSTOMER ERROR MESSAGE
    // ======================================

    if ($e instanceof InvalidArgumentException) {

        $message = $e->getMessage();

    } elseif ($e instanceof JsonException) {

        $message =
            'Invalid JSON request or saved data.';

    } else {

        $message =
            'Report service unavailable. Please try again.';
    }

    $response = [

        'success' => false,

        'message' => $message,

        'error_id' => $errorId

    ];

    // ======================================
    // TEMPORARY BROWSER DIAGNOSTIC
    // Authenticated customers only.
    // ======================================

    if ($paymentDebug && $authenticated) {

        $response['diagnostic'] = $diagnostic;
    }

    header(
        'Content-Type: application/json; charset=utf-8'
    );

    echo json_encode(

        $response,

        JSON_INVALID_UTF8_SUBSTITUTE

    );

    exit;
}