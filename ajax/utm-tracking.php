
<?php

ini_set('display_errors', '0');
ini_set('log_errors', '1');

ob_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

// ==========================================
// SETTINGS
// ==========================================

const UTM_MAX_ACTIVITIES = 1000;
const UTM_MAX_REQUEST = 8192;

// ==========================================
// JSON RESPONSE
// ==========================================

function utmResponse(
    int $status,
    bool $success,
    string $message,
    array $extra = []
): void {

    if (ob_get_level() > 0) {
        ob_clean();
    }

    http_response_code($status);

    echo json_encode(
        array_merge([
            'success' => $success,
            'message' => $message
        ], $extra),
        JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES |
            JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

// ==========================================
// CLEAN TEXT
// ==========================================

function utmText($value, int $max = 190): string
{
    if (!is_scalar($value)) {
        return '';
    }

    $value = trim((string)$value);

    $value = preg_replace(
        '/[\x00-\x1F\x7F]/u',
        '',
        $value
    ) ?? '';

    return mb_substr($value, 0, $max, 'UTF-8');
}

// ==========================================
// CLEAN URL PATH
// ==========================================

function utmPath($value): string
{
    $value = utmText($value, 500);

    if (
        $value === '' ||
        $value[0] !== '/' ||
        substr($value, 0, 2) === '//'
    ) {
        return '';
    }

    return utmText(
        parse_url($value, PHP_URL_PATH) ?: '',
        500
    );
}

// ==========================================
// JSON ENCODE
// ==========================================

function utmJson(array $data): string
{
    return json_encode(
        $data,
        JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES |
            JSON_INVALID_UTF8_SUBSTITUTE |
            JSON_THROW_ON_ERROR
    );
}

// ==========================================
// VALIDATE SAME ORIGIN
// ==========================================

function utmOriginValid(): bool
{
    $site = parse_url(SITE_URL);

    if (
        !is_array($site) ||
        empty($site['scheme']) ||
        empty($site['host'])
    ) {
        return false;
    }

    $scheme = strtolower($site['scheme']);

    $expected = $scheme . '://' .
        strtolower($site['host']);

    if (isset($site['port'])) {

        $port = (int)$site['port'];

        if (
            !($scheme === 'http' && $port === 80) &&
            !($scheme === 'https' && $port === 443)
        ) {
            $expected .= ':' . $port;
        }
    }

    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

    return $origin !== '' &&
        hash_equals($expected, $origin);
}

// ==========================================
// RELEASE DATABASE LOCK
// ==========================================

function utmReleaseLock(PDO $db, string $lock): void
{
    $stmt = $db->prepare(
        'SELECT RELEASE_LOCK(?)'
    );

    $stmt->execute([$lock]);
}

// ==========================================
// MAIN TRACKING PROCESS
// ==========================================

$lockName = '';
$lockAcquired = false;

try {

    // ======================================
    // POST REQUEST ONLY
    // ======================================

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {

        header('Allow: POST');

        utmResponse(
            405,
            false,
            'POST request required'
        );
    }

    // ======================================
    // EXISTING PROJECT CONFIGURATION
    // ======================================

    require_once __DIR__ . '/../config/autoload.php';

    require_once __DIR__ . '/../config/report-payment.php';

    if (!defined('SITE_URL')) {

        utmResponse(
            500,
            false,
            'Site configuration unavailable'
        );
    }

    if (!isset($db) || !($db instanceof PDO)) {

        utmResponse(
            500,
            false,
            'Database connection unavailable'
        );
    }

    if (!function_exists('caUser')) {

        utmResponse(
            500,
            false,
            'Customer authentication unavailable'
        );
    }

    $db->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    // ======================================
    // SECURITY VALIDATION
    // ======================================

    if (!utmOriginValid()) {

        utmResponse(
            403,
            false,
            'Invalid request origin'
        );
    }

    $contentType = strtolower(trim(
        explode(
            ';',
            $_SERVER['CONTENT_TYPE'] ?? ''
        )[0]
    ));

    if ($contentType !== 'application/json') {

        utmResponse(
            415,
            false,
            'JSON content type required'
        );
    }

    // ======================================
    // READ JSON REQUEST
    // ======================================

    $raw = file_get_contents(
        'php://input',
        false,
        null,
        0,
        UTM_MAX_REQUEST + 1
    );

    if ($raw === false || $raw === '') {

        utmResponse(
            400,
            false,
            'Empty request'
        );
    }

    if (strlen($raw) > UTM_MAX_REQUEST) {

        utmResponse(
            413,
            false,
            'Request too large'
        );
    }

    try {

        $x = json_decode(
            $raw,
            true,
            16,
            JSON_THROW_ON_ERROR
        );
    } catch (JsonException $e) {

        utmResponse(
            400,
            false,
            'Invalid JSON request'
        );
    }

    if (!is_array($x)) {

        utmResponse(
            400,
            false,
            'Invalid request'
        );
    }

    // ======================================
    // VISITOR ID AND EVENT
    // ======================================

    $visitor = utmText(
        $x['visitor_id'] ?? '',
        64
    );

    $event = utmText(
        $x['event_name'] ?? '',
        80
    );

    if (!preg_match('/^[a-f0-9]{32}$/D', $visitor)) {

        utmResponse(
            400,
            false,
            'Invalid visitor ID'
        );
    }

    if (!preg_match('/^[a-z0-9_]{1,80}$/D', $event)) {

        utmResponse(
            400,
            false,
            'Invalid event name'
        );
    }

    // No automatic page-view records.

    if ($event === 'page_view') {

        utmResponse(
            200,
            true,
            'Page view ignored',
            ['saved' => false]
        );
    }

    // ======================================
    // EXISTING CUSTOMER SESSION
    // ======================================

    if (session_status() !== PHP_SESSION_ACTIVE) {

        utmResponse(
            503,
            false,
            'Customer session unavailable'
        );
    }

    // ======================================
    // RATE LIMIT
    // ======================================

    $now = time();

    $rate = $_SESSION['aa_utm_rate'] ?? [];

    if (
        !is_array($rate) ||
        !isset($rate['time'], $rate['count']) ||
        $now - (int)$rate['time'] >= 60
    ) {

        $rate = [
            'time' => $now,
            'count' => 0
        ];
    }

    $rate['count'] = (int)$rate['count'] + 1;

    $_SESSION['aa_utm_rate'] = $rate;

    if ($rate['count'] > 60) {

        header('Retry-After: 60');

        utmResponse(
            429,
            false,
            'Too many tracking requests'
        );
    }

    // ======================================
    // AUTHENTICATED CUSTOMER
    // ======================================

    $customer = caUser($db);

    $customerId = null;
    $customerName = null;
    $mobile = null;
    $email = null;

    if (
        is_array($customer) &&
        !empty($customer['id'])
    ) {

        $stmt = $db->prepare(

            "SELECT id, name, mobile, email
             FROM customers
             WHERE id = ?
             AND status = 1
             LIMIT 1"
        );

        $stmt->execute([
            (int)$customer['id']
        ]);

        $account = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($account) {

            $customerId = (int)$account['id'];

            $customerName = utmText(
                $account['name'] ?? ''
            );

            $mobile = utmText(
                $account['mobile'] ?? '',
                30
            );

            $accountEmail = utmText($account['email'] ?? '', 254);
            $email = filter_var($accountEmail, FILTER_VALIDATE_EMAIL) ? $accountEmail : null;

            // Get submitted report name
            // when customer name is empty.

            if ($customerName === '') {

                $stmt = $db->prepare(

                    "SELECT JSON_UNQUOTE(
                        JSON_EXTRACT(input_json, '$.name')
                     )
                     FROM customer_astro_reports
                     WHERE customer_id = ?
                     AND JSON_TYPE(
                        JSON_EXTRACT(input_json, '$.name')
                     ) = 'STRING'
                     AND TRIM(JSON_UNQUOTE(
                        JSON_EXTRACT(input_json, '$.name')
                     )) <> ''
                     ORDER BY id DESC
                     LIMIT 1"
                );

                $stmt->execute([$customerId]);

                $customerName = utmText(
                    $stmt->fetchColumn() ?: ''
                );
            }
        }
    }

    if ($event === 'login_identity_sync' && $customerId === null) {
        utmResponse(401, false, 'Customer login required');
    }

    // Release session lock.

    session_write_close();

    // ======================================
    // UTM CAMPAIGN
    // ======================================

    $inputUtm = is_array($x['utm'] ?? null)
        ? $x['utm']
        : [];

    $utm = [];

    $utmKeys = [
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content'
    ];

    foreach ($utmKeys as $key) {

        $value = utmText(
            $inputUtm[$key] ?? ''
        );

        if ($value !== '') {

            $utm[$key] = $value;
        }
    }

    // ======================================
    // CLICK DETAILS
    // ======================================

    $inputData = is_array($x['event_data'] ?? null)
        ? $x['event_data']
        : [];

    // Capture latest submitted guest mobile.

    $submittedMobile = null;

    if (
        $customerId === null &&
        $event === 'mobile_login_click'
    ) {
        $number = utmText(
            $inputData['submitted_mobile'] ?? '',
            30
        );

        if (preg_match('/^\+[1-9][0-9]{4,14}$/D', $number)) {
            $submittedMobile = $number;
            $mobile = $number;
        }
    }

    $details = [];

    $allowedKeys = [

        'domain',
        'page_name',
        'button_text',
        'element_id',
        'element_type',
        'report_id',
        'delivery_time',
        'language',
        'status',
        'section',
        'amount'
    ];

    foreach ($allowedKeys as $key) {

        $value = utmText(
            $inputData[$key] ?? ''
        );

        if ($value !== '') {

            $details[$key] = $value;
        }
    }

    // ======================================
    // GET ACTUAL ASTRO DOMAIN
    // ======================================

    $slug = $details['domain'] ?? '';

    $domainId = null;
    $domainName = '';
    $addonId = null;
    $isAddon = strpos($event, 'addon_') === 0 && ($details['section'] ?? '') === 'addon_tools';

    if (
        $slug !== '' &&
        preg_match('/^[a-z0-9_-]{1,190}$/iD', $slug)
    ) {

        $stmt = $db->prepare(

            $isAddon ? "SELECT id, slug, name FROM addon_tools WHERE slug = ? LIMIT 1" : "SELECT id, slug, name FROM astro_domains WHERE slug = ? LIMIT 1"
        );

        $stmt->execute([$slug]);

        $domain = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($domain) {

            if ($isAddon) $addonId = (int)$domain['id'];
            else $domainId = (int)$domain['id'];

            $domainName = utmText(
                $domain['name']
            );

            $slug = utmText(
                $domain['slug']
            );
        }
    } else {

        $slug = '';
    }

    // ======================================
    // BUILD SINGLE CLICK JSON
    // ======================================

    $activityTime = date('Y-m-d H:i:s');

    $activity = [

        'event' => $event,

        'button' => utmText(
            $x['button_name'] ?? ''
        ),

        'page_name' => $details['page_name'] ?? '',

        'page_url' => utmPath(
            $x['page_url'] ?? ''
        ),

        'target_url' => utmPath(
            $x['target_url'] ?? ''
        ),

        'domain_id' => $domainId,
        'addon_tool_id' => $addonId,
        'module' => $isAddon ? 'addon_tools' : 'astro_domains',

        'domain' => $slug,

        'domain_name' => $domainName,

        'status' => $details['status'] ?? 'clicked',

        'section' => $details['section'] ?? '',

        'time' => $activityTime
    ];

    // Additional details only when available.

    $extraKeys = [
        'button_text',
        'element_id',
        'element_type',
        'report_id',
        'delivery_time',
        'language',
        'amount'
    ];

    foreach ($extraKeys as $key) {

        if (isset($details[$key])) {

            $activity[$key] = $details[$key];
        }
    }

    if (!empty($utm)) {

        $activity['utm'] = $utm;
    }

    // Remove empty values.

    $activity = array_filter(

        $activity,

        static function ($value) {

            return $value !== '' &&
                $value !== null;
        }
    );

    // ======================================
    // DATABASE LOCK
    // ======================================

    // One shared tracking lock protects
    // guest-to-customer merging and inserts.

    $databaseName = (string)$db
        ->query('SELECT DATABASE()')
        ->fetchColumn();

    $lockName = 'aa_utm_' . substr(

        hash(
            'sha256',
            $databaseName . ':tracking:v3'
        ),

        0,
        48
    );

    $stmt = $db->prepare(
        'SELECT GET_LOCK(?, 5)'
    );

    $stmt->execute([$lockName]);

    $lockAcquired =
        (int)$stmt->fetchColumn() === 1;

    if (!$lockAcquired) {

        utmResponse(
            503,
            false,
            'Tracking temporarily busy'
        );
    }

    $db->beginTransaction();

    // ======================================
    // FIND EXISTING TRACKING RECORDS
    // ======================================

    if ($customerId !== null) {

        // Check whether this browser is
        // associated with another customer.

        $stmt = $db->prepare(

            "SELECT id
             FROM customer_utm_tracking
             WHERE visitor_id = ?
             AND customer_id IS NOT NULL
             AND customer_id <> ?
             LIMIT 1"
        );

        $stmt->execute([
            $visitor,
            $customerId
        ]);

        $sharedBrowser = (bool)$stmt->fetchColumn();

        if (!$sharedBrowser) {

            // Same customer OR matching guest.
            // Never merge another customer.

            $stmt = $db->prepare(

                "SELECT *
                 FROM customer_utm_tracking

                 WHERE customer_id = ?

                 OR (
                    visitor_id = ?
                    AND customer_id IS NULL
                 )

                 ORDER BY id ASC

                 FOR UPDATE"
            );

            $stmt->execute([
                $customerId,
                $visitor
            ]);
        } else {

            // Shared browser:
            // Only use authenticated history.

            $stmt = $db->prepare(

                "SELECT *
                 FROM customer_utm_tracking
                 WHERE customer_id = ?
                 ORDER BY id ASC
                 FOR UPDATE"
            );

            $stmt->execute([$customerId]);
        }
    } else {

        // Anonymous visitor must never update
        // an authenticated customer's history.

        $stmt = $db->prepare(

            "SELECT *
             FROM customer_utm_tracking
             WHERE visitor_id = ?
             AND customer_id IS NULL
             ORDER BY id ASC
             FOR UPDATE"
        );

        $stmt->execute([$visitor]);
    }

    $rows = $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );

    // Preserve existing guest mobile number.

    if ($customerId === null && $submittedMobile === null) {

        foreach (array_reverse($rows) as $row) {

            if (!empty($row['mobile'])) {

                $mobile = utmText($row['mobile'], 30);

                break;
            }
        }
    }

    // ======================================
    // KEEP FIRST RECORD
    // ======================================

    $recordId = null;

    $duplicateIds = [];

    $activities = [];

    $totalActivities = 0;

    $firstActivity = $activityTime;

    // Prefer an existing authenticated row
    // when the customer already has one.

    if ($customerId !== null) {

        foreach ($rows as $row) {

            if (
                $row['customer_id'] !== null &&
                (int)$row['customer_id'] === $customerId
            ) {

                $recordId = (int)$row['id'];

                break;
            }
        }
    }

    if ($recordId === null && !empty($rows)) {

        $recordId = (int)$rows[0]['id'];
    }

    // ======================================
    // MERGE EXISTING JSON HISTORIES
    // ======================================

    foreach ($rows as $row) {

        $rowId = (int)$row['id'];

        if ($rowId !== $recordId) {

            $duplicateIds[] = $rowId;
        }

        $oldData = json_decode(
            $row['event_data'] ?? '{}',
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (!is_array($oldData)) {

            throw new RuntimeException(
                'Invalid stored tracking history'
            );
        }

        $oldActivities =
            $oldData['activities'] ?? [];

        if (!is_array($oldActivities)) {

            throw new RuntimeException(
                'Invalid stored activities'
            );
        }

        foreach ($oldActivities as $item) {

            if (!is_array($item)) {

                throw new RuntimeException(
                    'Invalid stored activity'
                );
            }

            // Normalize old URL field names.

            if (isset($item['page'])) {

                $item['page_url'] =
                    $item['page_url'] ?? $item['page'];

                unset($item['page']);
            }

            if (isset($item['target'])) {

                $item['target_url'] =
                    $item['target_url'] ?? $item['target'];

                unset($item['target']);
            }

            // Flatten older details object.

            if (
                isset($item['details']) &&
                is_array($item['details'])
            ) {

                foreach ($item['details'] as $key => $value) {

                    if (
                        !array_key_exists($key, $item) ||
                        $item[$key] === ''
                    ) {

                        $item[$key] = $value;
                    }
                }

                unset($item['details']);
            }

            // Remove empty legacy UTM values.

            if (
                isset($item['utm']) &&
                is_array($item['utm'])
            ) {

                $item['utm'] = array_filter(

                    $item['utm'],

                    static function ($value) {

                        return $value !== '' &&
                            $value !== null;
                    }
                );

                if (empty($item['utm'])) {

                    unset($item['utm']);
                }
            }

            $activities[] = $item;
        }

        $totalActivities += max(

            count($oldActivities),

            (int)($oldData['total_activities'] ?? 0)
        );

        $oldFirst = $oldData['first_activity']
            ?? $row['created_at'];

        if (
            is_string($oldFirst) &&
            $oldFirst !== '' &&
            $oldFirst < $firstActivity
        ) {

            $firstActivity = $oldFirst;
        }
    }

    // ======================================
    // APPEND CURRENT ACTIVITY
    // ======================================

    $activities[] = $activity;

    $totalActivities++;

    usort(

        $activities,

        static function ($a, $b) {

            return strcmp(

                (string)($a['time'] ?? ''),

                (string)($b['time'] ?? '')
            );
        }
    );

    // ======================================
    // LIMIT JSON GROWTH
    // ======================================

    if (count($activities) > UTM_MAX_ACTIVITIES) {

        $activities = array_slice(

            $activities,

            -UTM_MAX_ACTIVITIES
        );
    }

    // ======================================
    // FINAL CUSTOMER JSON
    // ======================================

    $finalData = [
        'version' => 3,
        'timezone' => date_default_timezone_get(),
        'total_activities' => $totalActivities,
        'first_activity' => $firstActivity,
        'last_activity' => $activityTime,
        'activities' => $activities
    ];

    $eventJson = utmJson($finalData);

    // ======================================
    // UPDATE EXISTING ROW
    // ======================================

    if ($recordId !== null) {

        $stmt = $db->prepare(

            "UPDATE customer_utm_tracking

             SET

                visitor_id = ?,

                customer_id = ?,

                customer_name = ?,

                mobile = ?,

                email = ?,

                event_data = ?,

                created_at = ?,

                updated_at = ?

             WHERE id = ?"
        );

        $stmt->execute([

            $visitor,

            $customerId,

            $customerName ?: null,

            $mobile ?: null,

            $email ?: null,

            $eventJson,

            $firstActivity,

            $activityTime,

            $recordId
        ]);

        $action = 'updated';
    } else {

        // ==================================
        // NEW VISITOR / CUSTOMER
        // ==================================

        $stmt = $db->prepare(

            "INSERT INTO customer_utm_tracking (

                visitor_id,

                customer_id,

                customer_name,

                mobile,

                email,

                event_data,

                created_at,

                updated_at

             ) VALUES (

                ?, ?, ?, ?, ?, ?, ?, ?

             )"
        );

        $stmt->execute([

            $visitor,

            $customerId,

            $customerName ?: null,

            $mobile ?: null,

            $email ?: null,

            $eventJson,

            $firstActivity,

            $activityTime
        ]);

        $recordId = (int)$db->lastInsertId();

        $action = 'inserted';
    }

    // ======================================
    // DELETE MERGED DUPLICATE ROWS
    // ======================================

    // Delete only after history has been
    // transferred into the retained row.

    if (!empty($duplicateIds)) {

        $placeholders = implode(

            ',',

            array_fill(
                0,
                count($duplicateIds),
                '?'
            )
        );

        $stmt = $db->prepare(

            "DELETE FROM customer_utm_tracking

             WHERE id IN ($placeholders)"
        );

        $stmt->execute($duplicateIds);
    }

    // ======================================
    // COMMIT DATABASE
    // ======================================

    $db->commit();

    try {

        utmReleaseLock(
            $db,
            $lockName
        );
    } catch (Throwable $ignored) {

        error_log(
            '[UTM Tracking] Lock release failed'
        );
    }

    $lockAcquired = false;

    // ======================================
    // SUCCESS RESPONSE
    // ======================================

    utmResponse(

        200,

        true,

        $action === 'inserted'

            ? 'Tracking record created'

            : 'Tracking history updated',

        [

            'action' => $action,

            'total_activities' => $totalActivities,

            'retained_activities' => count($activities),

            'merged_rows' => count($duplicateIds)
        ]
    );
} catch (Throwable $e) {

    // ======================================
    // ROLLBACK AND RELEASE LOCK
    // ======================================

    if (
        isset($db) &&
        $db instanceof PDO
    ) {

        if ($db->inTransaction()) {

            $db->rollBack();
        }

        if (
            $lockAcquired &&
            $lockName !== ''
        ) {

            try {

                utmReleaseLock(
                    $db,
                    $lockName
                );
            } catch (Throwable $ignored) {
            }
        }
    }

    if (session_status() === PHP_SESSION_ACTIVE) {

        session_write_close();
    }

    error_log(

        '[UTM Tracking] ' .

            get_class($e) .

            ' | Line: ' .

            $e->getLine() .

            ' | Code: ' .

            $e->getCode()
    );

    utmResponse(

        500,

        false,

        'Tracking service failed'
    );
}
