<?php

declare(strict_types=1);

require_once __DIR__ . '/config/autoload.php';
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/config/customer-auth.php';
require_once __DIR__ . '/config/website-theme.php';
require_once __DIR__ . '/config/report-payment.php';

header('Cache-Control: no-store, private');

$base = rtrim(SITE_URL, '/');
$accountUrl = $base . '/account';

$customer = caUser($db);

if (!$customer) {
    header('Location: ' . $base . '/', true, 302);
    exit;
}

rpPrepareOwner($db, $customer);

$customerId = (int) $customer['id'];
$ownerHash = rpOwner($customer);


// ==========================================
// CSRF PROTECTION
// ==========================================

if (empty($_SESSION['aa_account_csrf'])) {
    $_SESSION['aa_account_csrf'] =
        bin2hex(random_bytes(32));
}

$csrf = $_SESSION['aa_account_csrf'];


// ==========================================
// HELPER FUNCTIONS
// ==========================================

function acEscape($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function acMoney($paise): string
{
    $symbol = (string) getSiteSetting(
        'currency_symbol',
        '₹'
    );

    return $symbol . number_format(
        (int) $paise / 100,
        2
    );
}

function acDate($value): string
{
    if (!$value) {
        return '—';
    }

    try {
        return (new DateTimeImmutable(
            (string) $value,
            new DateTimeZone('Asia/Kolkata')
        ))->format('d M Y, h:i A');

    } catch (Throwable $e) {
        return '—';
    }
}

function acLanguage($code): string
{
    $code = (string) $code;

    if (class_exists('Locale')) {
        $name = Locale::getDisplayLanguage(
            $code,
            'en'
        );

        if ($name) {
            return ucfirst($name);
        }
    }

    return strtoupper($code);
}

function acAvailable(array $report): bool
{
    return
        !empty($report['domain_slug']) &&
        (int) ($report['domain_status'] ?? 0) === 1 &&
        empty($report['domain_trash']) &&
        ($report['domain_publish'] ?? '') === 'published';
}

function acIcon(string $name): void
{
    $icons = [

        'user' =>
            '<circle cx="12" cy="8" r="4"/>
             <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',

        'report' =>
            '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
             <path d="M14 2v6h6M8 13h8M8 17h8"/>',

        'bag' =>
            '<path d="M4 7h16l1 15H3z"/>
             <path d="M8 9V5a4 4 0 0 1 8 0v4"/>',

        'wallet' =>
            '<rect x="3" y="5" width="18" height="15" rx="3"/>
             <path d="M21 10h-6a3 3 0 0 0 0 6h6"/>',

        'arrow' =>
            '<path d="M4 12h15m-6-6 6 6-6 6"/>',

        'calendar' =>
            '<rect x="3" y="5" width="18" height="16" rx="2"/>
             <path d="M7 2v6M17 2v6M3 11h18"/>',

        'globe' =>
            '<circle cx="12" cy="12" r="9"/>
             <ellipse cx="12" cy="12" rx="4" ry="9"/>
             <path d="M3 12h18"/>',

        'check' =>
            '<path d="m5 12 4 4L19 6"/>',

        'edit' =>
            '<path d="m15 5 4 4M4 20l4-1L20 7l-4-4L4 15z"/>',

        'lock' =>
            '<rect x="5" y="10" width="14" height="11" rx="2"/>
             <path d="M8 10V6a4 4 0 0 1 8 0v4"/>',

        'home' =>
            '<path d="m3 10 9-8 9 8v11H3z"/>
             <path d="M9 21v-8h6v8"/>'
    ];

    echo '<svg viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.7"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true">';

    echo $icons[$name] ?? $icons['report'];

    echo '</svg>';
}


// ==========================================
// HANDLE SECURE POST ACTIONS
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';
    $token = $_POST['csrf'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($csrf, $token)
    ) {
        $_SESSION['aa_account_flash'] = [
            'type' => 'error',
            'message' => 'Your security session expired. Please try again.'
        ];
        $_SESSION['aa_account_tab'] = $action === 'update_profile' ? 2 : 0;
        header('Location: ' . $accountUrl, true, 303);
        exit;
    }

    try {

        // UPDATE PROFILE

        if ($action === 'update_profile') {

            $name = $_POST['name'] ?? '';

            if (!is_string($name)) {
                throw new InvalidArgumentException(
                    'Invalid name.'
                );
            }

            $name = trim($name);

            if (
                $name === '' ||
                !preg_match('/^.{1,100}$/us', $name) ||
                preg_match('/[\p{Cc}\p{Cf}<>]/u', $name)
            ) {
                throw new InvalidArgumentException(
                    'Enter a valid name.'
                );
            }

            $stmt = $db->prepare("
                UPDATE customers
                SET name = ?
                WHERE id = ?
                  AND status = 1
            ");

            $stmt->execute([
                $name,
                $customerId
            ]);

            $_SESSION['aa_account_flash'] = [
                'type' => 'success',
                'message' => 'Profile updated successfully.'
            ];

            // Keep selected tab in PHP session.
            // No tab parameter in URL.

            $_SESSION['aa_account_tab'] = 2;

            header(
                'Location: ' . $accountUrl,
                true,
                303
            );

            exit;
        }


        // OPEN EXISTING REPORT

        if ($action === 'open_report') {

            $reportId = filter_var(
                $_POST['report_id'] ?? null,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1
                    ]
                ]
            );

            if (!$reportId) {
                throw new RuntimeException(
                    'Report unavailable.'
                );
            }

            $stmt = $db->prepare("
                SELECT
                    r.id,
                    r.astro_domain_id,
                    d.slug AS domain_slug,
                    d.status AS domain_status,
                    d.trash_status AS domain_trash,
                    d.publish_status AS domain_publish

                FROM customer_astro_reports r

                LEFT JOIN astro_domains d
                    ON d.id = r.astro_domain_id

                WHERE r.id = ?
                  AND r.customer_id = ?
                  AND r.owner_hash = ?

                LIMIT 1
            ");

            $stmt->execute([
                $reportId,
                $customerId,
                $ownerHash
            ]);

            $selected = $stmt->fetch(
                PDO::FETCH_ASSOC
            );

            if (
                !$selected ||
                !acAvailable($selected)
            ) {
                throw new RuntimeException(
                    'Report unavailable.'
                );
            }

            $domain = customerFindAstroDomain(
                $db,
                $selected['domain_slug']
            );

            if (
                !$domain ||
                !empty($domain['trash_status'])
            ) {
                throw new RuntimeException(
                    'Service unavailable.'
                );
            }

            $report = rpFind(
                $db,
                $customer,
                (int) $reportId,
                (int) $domain['id']
            );

            if (
                !$report ||
                (int) $report['id'] !== (int) $reportId
            ) {
                throw new RuntimeException(
                    'Report access denied.'
                );
            }

            rpRemember(
                $domain,
                (int) $report['id']
            );

            header(
                'Location: ' . $base .
                '/report/' .
                rawurlencode($domain['slug']),
                true,
                303
            );

            exit;
        }

        throw new InvalidArgumentException(
            'Invalid action.'
        );

    } catch (Throwable $e) {

        error_log(
            'Customer account error: ' .
            get_class($e)
        );

        $_SESSION['aa_account_flash'] = [
            'type' => 'error',
            'message' => $action === 'update_profile'
                ? 'Unable to update your profile. Please check your name.'
                : 'Unable to open this report. Please try again.'
        ];

        $_SESSION['aa_account_tab'] =
            $action === 'update_profile' ? 2 : 0;

        header(
            'Location: ' . $accountUrl,
            true,
            303
        );

        exit;
    }
}


// ==========================================
// CUSTOMER PROFILE
// ==========================================

$stmt = $db->prepare("
    SELECT
        name,
        mobile,
        email,
        created_at

    FROM customers

    WHERE id = ?
      AND status = 1

    LIMIT 1
");

$stmt->execute([$customerId]);

$profile = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profile) {
    header('Location: ' . $base . '/', true, 302);
    exit;
}

$customerName = trim(
    (string) ($profile['name'] ?? '')
) ?: 'Customer';


// ==========================================
// LOAD CUSTOMER REPORTS
// ==========================================

$stmt = $db->prepare("
    SELECT
        r.id,
        r.astro_domain_id,
        r.language_code,
        r.amount_paise,
        r.payment_status,
        r.subscription_status,
        r.created_at,
        r.paid_at,

        d.name AS domain_name,
        d.slug AS domain_slug,
        d.status AS domain_status,
        d.trash_status AS domain_trash,
        d.publish_status AS domain_publish

    FROM customer_astro_reports r

    LEFT JOIN astro_domains d
        ON d.id = r.astro_domain_id

    WHERE r.customer_id = ?
      AND r.owner_hash = ?

    ORDER BY r.id DESC
");

$stmt->execute([
    $customerId,
    $ownerHash
]);

$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// CUSTOMER STATISTICS
// ==========================================

$totalReports = count($reports);
$totalPurchased = 0;
$totalSpent = 0;
$purchaseHistory = [];

foreach ($reports as $report) {

    if (in_array(
        $report['payment_status'],
        ['paid', 'free'],
        true
    )) {
        $purchaseHistory[] = $report;
    }

    if ($report['payment_status'] === 'paid') {

        $totalPurchased++;

        $totalSpent +=
            (int) $report['amount_paise'];
    }
}

$flash = $_SESSION['aa_account_flash'] ?? null;

$initialTab = max(
    0,
    min(
        2,
        (int) ($_SESSION['aa_account_tab'] ?? 0)
    )
);

unset(
    $_SESSION['aa_account_flash'],
    $_SESSION['aa_account_tab']
);

$siteName = websiteName();

?>
<!doctype html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <meta name="robots" content="noindex,nofollow">

    <title>
        My Account | <?= acEscape($siteName) ?>
    </title>

    <link rel="icon"
          href="<?= acEscape(customerFavicon()) ?>">

    <link rel="stylesheet"
          href="<?= acEscape($base) ?>/assets/css/style.css">

    <?php websiteThemeStyles(); ?>

    <style>

        /* =====================================
           DATABASE THEME
        ===================================== */

        body {
            margin: 0;
            background: var(--aa-background);
            color: var(--aa-paragraph);
            font-family: var(--aa-paragraph-font);
            font-weight: var(--aa-paragraph-weight);
        }

        .aa-account,
        .aa-account * {
            box-sizing: border-box;
        }

        .aa-account {
            min-height: 75vh;
            padding: 36px 20px 65px;
            background: var(--aa-background);
            color: var(--aa-paragraph);
            font-family: var(--aa-paragraph-font);
            font-weight: var(--aa-paragraph-weight);
            line-height: 1.6;
        }

        .ac-wrap {
            width: min(1100px, 100%);
            margin: auto;
        }

        .aa-account h1,
        .aa-account h2,
        .aa-account h3,
        .aa-account p {
            margin: 0;
        }

        .aa-account h1,
        .aa-account h2 {
            color: var(--aa-heading);
            font-family: var(--aa-heading-font);
            font-weight: var(--aa-heading-weight);
        }

        .aa-account h3 {
            color: var(--aa-subheading);
            font-family: var(--aa-subheading-font);
            font-weight: var(--aa-subheading-weight);
        }

        .aa-account button,
        .aa-account input {
            font: inherit;
        }

        .aa-account svg {
            width: 21px;
            height: 21px;
            flex-shrink: 0;
        }

        .aa-account [hidden] {
            display: none !important;
        }


        /* =====================================
           PREMIUM WELCOME SECTION
        ===================================== */

        .ac-welcome {
            position: relative;
            isolation: isolate;
            overflow: hidden;
            display: flex;
            align-items: center;
            gap: 22px;
            padding: 30px;
            border: 1px solid var(--aa-border);
            border-radius: 24px;
            background: linear-gradient(
                135deg,
                var(--aa-surface),
                var(--aa-background)
            );
        }

        .ac-welcome::before,
        .ac-welcome::after {
            content: "";
            position: absolute;
            z-index: -1;
            pointer-events: none;
            border: 1px solid var(--aa-secondary);
            border-radius: 50%;
            opacity: .15;
        }

        .ac-welcome::before {
            width: 260px;
            height: 260px;
            right: -70px;
            top: -90px;
        }

        .ac-welcome::after {
            width: 210px;
            height: 210px;
            right: -45px;
            top: -65px;
        }

        .ac-avatar {
            width: 78px;
            height: 78px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            border-radius: 50%;
            color: var(--aa-primary);
            background: var(--aa-background);
            border: 1px solid var(--aa-border);
            box-shadow: 0 0 0 6px var(--aa-surface);
        }

        .ac-avatar svg {
            width: 36px;
            height: 36px;
        }

        .ac-kicker {
            display: block;
            font-size: 10px;
            letter-spacing: 2px;
            color: var(--aa-primary);
            font-family: var(--aa-subheading-font);
            font-weight: var(--aa-subheading-weight);
        }

        .ac-welcome h1 {
            font-size: clamp(26px, 4vw, 36px);
            line-height: 1.3;
            margin: 5px 0;
            overflow-wrap: anywhere;
        }

        .ac-welcome p {
            font-size: 13px;
            opacity: .8;
        }


        /* =====================================
           STATISTIC CARDS
        ===================================== */

        .ac-stats {
            display: grid;
            grid-template-columns:
                repeat(3, minmax(0, 1fr));
            gap: 15px;
            margin: 22px 0;
        }

        .ac-stat {
            display: flex;
            align-items: center;
            gap: 15px;
            min-width: 0;
            padding: 20px;
            background: var(--aa-surface);
            border: 1px solid var(--aa-border);
            border-radius: 17px;
            transition: transform .25s ease;
        }

        .ac-stat:hover {
            transform: translateY(-3px);
        }

        .ac-icon {
            width: 46px;
            height: 46px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            border-radius: 12px;
            background: var(--aa-background);
            border: 1px solid var(--aa-border);
            color: var(--aa-primary);
        }

        .ac-stat small {
            display: block;
            font-size: 12px;
            opacity: .8;
        }

        .ac-stat strong {
            display: block;
            color: var(--aa-heading);
            font-family: var(--aa-heading-font);
            font-weight: var(--aa-heading-weight);
            font-size: 27px;
            line-height: 1.3;
            margin-top: 5px;
            overflow-wrap: anywhere;
        }


        /* =====================================
           HORIZONTAL SCROLLABLE TABS
        ===================================== */

        .ac-tab-shell {
            position: sticky;
            top: 76px;
            z-index: 10;
            margin-bottom: 22px;
            background: var(--aa-surface);
            border: 1px solid var(--aa-border);
            border-radius: 15px;
            padding: 6px;
        }

        .ac-tabs {
            display: flex;
            position: relative;
            gap: 6px;
            overflow-x: auto;
            overflow-y: hidden;
            scrollbar-width: thin;
            scrollbar-color:
                var(--aa-secondary) transparent;
            scroll-behavior: smooth;
            overscroll-behavior-x: contain;
            -webkit-overflow-scrolling: touch;
        }

        .ac-tab {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            flex: 1 0 auto;
            white-space: nowrap;
            min-height: 49px;
            padding: 12px 20px;
            border: 1px solid transparent;
            border-radius: 10px;
            background: transparent;
            color: var(--aa-paragraph);
            cursor: pointer;
            font-family: var(--aa-button-font) !important;
            font-weight: var(--aa-button-weight) !important;
            font-size: 13px !important;
            transition:
                background .25s ease,
                color .25s ease,
                transform .25s ease;
        }

        .ac-tab svg {
            width: 18px;
            height: 18px;
        }

        .ac-tab:hover {
            background: var(--aa-background);
        }

        .ac-tab[aria-selected="true"] {
            background: var(--aa-button-bg);
            color: var(--aa-button-text);
            border-color: var(--aa-button-border);
            box-shadow: 0 3px 0 var(--aa-button-shadow);
        }


        /* =====================================
           TAB CONTENT
        ===================================== */

        .ac-panel {
            min-width: 0;
        }

        .ac-panel-head {
            margin-bottom: 22px;
        }

        .ac-panel-head h2 {
            font-size: clamp(22px, 3vw, 28px);
            margin-bottom: 5px;
        }

        .ac-panel-head p {
            font-size: 13px;
            opacity: .8;
        }

        .ac-panel.ac-slide-right {
            animation: acSlideRight .32s ease both;
        }

        .ac-panel.ac-slide-left {
            animation: acSlideLeft .32s ease both;
        }

        @keyframes acSlideRight {
            from {
                opacity: 0;
                transform: translateX(22px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes acSlideLeft {
            from {
                opacity: 0;
                transform: translateX(-22px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }


        /* =====================================
           REPORT CARDS
        ===================================== */

        .ac-report-grid {
            display: grid;
            grid-template-columns:
                repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .ac-report {
            display: flex;
            flex-direction: column;
            min-width: 0;
            padding: 22px;
            gap: 18px;
            border: 1px solid var(--aa-border);
            border-radius: 19px;
            background: var(--aa-surface);
            transition:
                transform .25s ease,
                border-color .25s ease;
        }

        .ac-report:hover {
            transform: translateY(-3px);
            border-color: var(--aa-secondary);
        }

        .ac-report-top {
            display: flex;
            align-items: center;
            gap: 13px;
        }

        .ac-report-title {
            min-width: 0;
            flex: 1;
        }

        .ac-report h3 {
            font-size: 17px;
            line-height: 1.45;
            overflow-wrap: anywhere;
        }

        .ac-report-meta {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            margin-top: 6px !important;
            opacity: .8;
        }

        .ac-report-meta svg {
            width: 14px;
            height: 14px;
        }

        .ac-status {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            width: fit-content;
            border: 1px solid var(--aa-border);
            background: var(--aa-background);
            color: var(--aa-primary);
            padding: 5px 11px;
            border-radius: 30px;
            font-size: 11px;
        }

        .ac-status svg {
            width: 13px;
            height: 13px;
        }

        .ac-report-info {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 15px;
            border-top: 1px solid var(--aa-border);
            padding-top: 16px;
        }

        .ac-report-info small {
            display: block;
            font-size: 11px;
            opacity: .75;
            margin-bottom: 5px;
        }

        .ac-report-info strong {
            display: block;
            color: var(--aa-subheading);
            font-size: 14px;
            overflow-wrap: anywhere;
        }

        .ac-report form {
            margin-top: auto;
        }


        /* =====================================
           DATABASE CONTROLLED BUTTONS
        ===================================== */

        .aa-account .ac-button {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            min-height: 45px;
            padding: 12px 18px;
            background: var(--aa-button-bg);
            color: var(--aa-button-text);
            border: 1px solid var(--aa-button-border);
            font-family: var(--aa-button-font);
            font-weight: var(--aa-button-weight);
            font-size: 13px;
            border-radius: 10px;
            box-shadow: 0 3px 0 var(--aa-button-shadow);
            text-decoration: none;
            cursor: pointer;
            transition:
                transform .2s ease,
                opacity .2s ease;
        }

        .aa-account .ac-button:hover {
            opacity: .9;
            transform: translateY(-2px);
        }

        .aa-account .ac-button:active {
            transform: translateY(3px);
            box-shadow: none;
        }

        .ac-button svg {
            width: 17px;
            height: 17px;
        }

        .aa-account .ac-button:disabled {
            opacity: .45;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }


        /* =====================================
           PURCHASE HISTORY
        ===================================== */

        .ac-history {
            display: grid;
            gap: 12px;
        }

        .ac-purchase {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 20px;
            background: var(--aa-surface);
            border: 1px solid var(--aa-border);
            border-radius: 15px;
        }

        .ac-purchase-main {
            flex: 1;
            min-width: 0;
        }

        .ac-purchase-main h3 {
            font-size: 15px;
            overflow-wrap: anywhere;
        }

        .ac-purchase-main p {
            font-size: 12px;
            opacity: .8;
            margin-top: 5px;
        }

        .ac-purchase-price {
            flex-shrink: 0;
            text-align: right;
        }

        .ac-purchase-price strong {
            display: block;
            color: var(--aa-heading);
            font-size: 18px;
            margin-bottom: 5px;
        }

        .ac-purchase .ac-button {
            width: auto;
            min-height: 36px;
            padding: 8px 12px;
            font-size: 11px;
        }


        /* =====================================
           PROFILE SETTINGS
        ===================================== */

        .ac-profile {
            padding: 28px;
            border: 1px solid var(--aa-border);
            border-radius: 20px;
            background: var(--aa-surface);
        }

        .ac-profile-grid {
            display: grid;
            grid-template-columns:
                repeat(2, minmax(0, 1fr));
            gap: 22px;
        }

        .ac-field {
            min-width: 0;
        }

        .ac-field label {
            display: block;
            color: var(--aa-subheading);
            font-family: var(--aa-subheading-font);
            font-weight: var(--aa-subheading-weight);
            font-size: 13px;
            margin-bottom: 8px;
        }

        .ac-field input {
            width: 100%;
            min-height: 48px;
            padding: 12px 14px;
            border: 1px solid var(--aa-border);
            border-radius: 10px;
            color: var(--aa-paragraph);
            background: var(--aa-surface);
            font-family: var(--aa-paragraph-font);
            font-weight: var(--aa-paragraph-weight);
            font-size: 14px;
            outline: none;
        }

        .ac-field input:focus {
            border-color: var(--aa-primary);
        }

        .ac-field input[readonly] {
            background: var(--aa-background);
            opacity: .8;
        }

        .ac-field small {
            display: block;
            font-size: 11px;
            margin-top: 7px;
            opacity: .75;
        }

        .ac-profile-actions {
            display: flex;
            justify-content: flex-end;
            border-top: 1px solid var(--aa-border);
            padding-top: 22px;
            margin-top: 24px;
        }

        .ac-profile-actions .ac-button {
            width: auto;
            min-width: 180px;
        }


        /* =====================================
           NOTIFICATIONS AND EMPTY STATES
        ===================================== */

        .aa-account .ac-popup {
            position: fixed;
            inset: 0;
            margin: auto;
            width: min(390px, calc(100% - 32px));
            max-height: calc(100% - 32px);
            padding: 30px 24px 24px;
            border: 1px solid var(--aa-border);
            border-radius: 24px;
            background: var(--aa-surface);
            color: var(--aa-paragraph);
            font-family: var(--aa-paragraph-font);
            font-weight: var(--aa-paragraph-weight);
            text-align: center;
            box-shadow: 0 24px 80px rgba(0,0,0,.22);
            z-index: 1000;
            animation: acPopupIn .32s ease both;
        }
        .ac-popup::backdrop { background: rgba(0,0,0,.48); backdrop-filter: blur(5px); }
        .ac-popup-icon {
            display: grid; place-items: center;
            width: 72px; height: 72px; margin: 0 auto 18px;
            border-radius: 50%; background: var(--aa-background);
            color: var(--aa-primary); border: 1px solid var(--aa-border);
        }
        .ac-popup-icon svg { width: 34px; height: 34px; }
        .ac-popup h2 { font-size: 25px; }
        .ac-popup p { margin: 12px 0 24px; font-size: 14px; overflow-wrap: anywhere; }
        @keyframes acPopupIn {
            from { opacity: 0; transform: translateY(12px) scale(.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .ac-empty {
            text-align: center;
            padding: 48px 20px;
            background: var(--aa-surface);
            border: 1px dashed var(--aa-border);
            border-radius: 20px;
        }

        .ac-empty .ac-icon {
            width: 65px;
            height: 65px;
            margin: 0 auto 18px;
        }

        .ac-empty h3 {
            font-size: 20px;
            margin-bottom: 8px;
        }

        .ac-empty p {
            font-size: 13px;
            opacity: .8;
        }

        .ac-empty .ac-button {
            width: fit-content;
            margin: 22px auto 0;
        }

        .ac-note {
            font-size: 12px;
            opacity: .8;
        }

        .aa-account button:focus-visible,
        .aa-account a:focus-visible {
            outline: 2px solid var(--aa-primary);
            outline-offset: 4px;
        }


        /* =====================================
           MOBILE RESPONSIVE
        ===================================== */

        @media(max-width: 760px) {

            .aa-account {
                padding: 22px 14px 40px;
            }

            .ac-tab-shell {
                top: 65px;
            }

            .ac-report-grid {
                grid-template-columns: 1fr;
            }

            .ac-stat {
                padding: 15px;
                gap: 10px;
            }

            .ac-profile {
                padding: 20px;
            }
        }

        @media(max-width: 520px) {

            .ac-welcome {
                padding: 22px 17px;
                gap: 16px;
                border-radius: 17px;
            }

            .ac-avatar {
                width: 53px;
                height: 53px;
            }

            .ac-avatar svg {
                width: 26px;
                height: 26px;
            }

            .ac-welcome h1 {
                font-size: 25px;
            }

            .ac-stats {
                gap: 8px;
                margin: 16px 0;
            }

            .ac-stat {
                flex-direction: column;
                align-items: flex-start;
                padding: 12px;
                border-radius: 12px;
            }

            .ac-stat .ac-icon {
                width: 33px;
                height: 33px;
            }

            .ac-stat .ac-icon svg {
                width: 17px;
                height: 17px;
            }

            .ac-stat small {
                font-size: 10px;
            }

            .ac-stat strong {
                font-size: 19px;
            }

            .ac-tab-shell {
                padding: 5px;
                border-radius: 12px;
            }

            .ac-tab {
                flex: 0 0 auto;
                min-height: 43px;
                padding: 10px 13px;
                font-size: 12px !important;
            }

            .ac-tab svg {
                width: 16px;
                height: 16px;
            }

            .ac-report {
                padding: 17px;
                border-radius: 15px;
            }

            .ac-purchase {
                padding: 15px;
                gap: 11px;
                flex-wrap: wrap;
            }

            .ac-purchase > .ac-icon {
                display: none;
            }

            .ac-purchase form {
                width: 100%;
            }

            .ac-purchase .ac-button {
                width: 100%;
            }

            .ac-profile-grid {
                grid-template-columns: 1fr;
                gap: 18px;
            }

            .ac-profile-actions .ac-button {
                width: 100%;
            }
        }

        @media(prefers-reduced-motion: reduce) {

            .aa-account *,
            .aa-account *::before,
            .aa-account *::after {
                animation: none !important;
                transition: none !important;
                scroll-behavior: auto !important;
            }
        }

    </style>

</head>

<body>

<?php require __DIR__ . '/includes/nav-bar.php'; ?>


<main class="aa-account" id="aaAccount">

    <div class="ac-wrap">


        <!-- CUSTOMER WELCOME -->

        <section class="ac-welcome">

            <div class="ac-avatar">
                <?php acIcon('user'); ?>
            </div>

            <div>

                <span class="ac-kicker">
                    YOUR PERSONAL SPACE
                </span>

                <h1>My Account</h1>

                <p>
                    Welcome back,
                    <?= acEscape($customerName) ?>
                </p>

            </div>

        </section>


        <!-- ACCOUNT NOTIFICATION -->
        <?php if (is_array($flash)): ?>
            <dialog class="ac-popup" id="acPopup" aria-labelledby="acPopupTitle" aria-describedby="acPopupMessage" open>
                <div class="ac-popup-icon">
                    <?php acIcon(($flash['type'] ?? '') === 'success' ? 'check' : 'lock'); ?>
                </div>
                <h2 id="acPopupTitle"><?= ($flash['type'] ?? '') === 'success' ? 'Success!' : 'Something went wrong' ?></h2>
                <p id="acPopupMessage"><?= acEscape($flash['message'] ?? '') ?></p>
                <form method="dialog"><button class="ac-button" autofocus>Continue</button></form>
            </dialog>
        <?php endif; ?>

        <!-- CUSTOMER STATISTICS -->

        <section class="ac-stats">

            <div class="ac-stat">

                <div class="ac-icon">
                    <?php acIcon('report'); ?>
                </div>

                <div>
                    <small>My Reports</small>
                    <strong><?= $totalReports ?></strong>
                </div>

            </div>


            <div class="ac-stat">

                <div class="ac-icon">
                    <?php acIcon('bag'); ?>
                </div>

                <div>
                    <small>Purchased</small>
                    <strong><?= $totalPurchased ?></strong>
                </div>

            </div>


            <div class="ac-stat">

                <div class="ac-icon">
                    <?php acIcon('wallet'); ?>
                </div>

                <div>

                    <small>Total Spent</small>

                    <strong>
                        <?= acEscape(acMoney($totalSpent)) ?>
                    </strong>

                </div>

            </div>

        </section>


        <!-- HORIZONTAL TABS -->

        <div class="ac-tab-shell">

            <div class="ac-tabs"
                 id="acTabs"
                 role="tablist"
                 aria-label="My account sections">

                <button type="button"
                        class="ac-tab"
                        id="acTab0"
                        role="tab"
                        data-tab="0"
                        aria-controls="acPanel0"
                        aria-selected="<?= $initialTab === 0 ? 'true' : 'false' ?>"
                        tabindex="<?= $initialTab === 0 ? '0' : '-1' ?>">

                    <?php acIcon('report'); ?>

                    My Reports

                </button>


                <button type="button"
                        class="ac-tab"
                        id="acTab1"
                        role="tab"
                        data-tab="1"
                        aria-controls="acPanel1"
                        aria-selected="<?= $initialTab === 1 ? 'true' : 'false' ?>"
                        tabindex="<?= $initialTab === 1 ? '0' : '-1' ?>">

                    <?php acIcon('bag'); ?>

                    Purchase History

                </button>


                <button type="button"
                        class="ac-tab"
                        id="acTab2"
                        role="tab"
                        data-tab="2"
                        aria-controls="acPanel2"
                        aria-selected="<?= $initialTab === 2 ? 'true' : 'false' ?>"
                        tabindex="<?= $initialTab === 2 ? '0' : '-1' ?>">

                    <?php acIcon('user'); ?>

                    My Profile

                </button>

            </div>

        </div>


        <!-- ==================================
             TAB 1 : MY REPORTS
        =================================== -->

        <section class="ac-panel"
                 id="acPanel0"
                 role="tabpanel"
                 aria-labelledby="acTab0"
                 <?= $initialTab !== 0 ? 'hidden' : '' ?>>

            <div class="ac-panel-head">

                <h2>Your astrology reports</h2>

                <p>
                    View your saved and purchased
                    astrology reports.
                </p>

            </div>


            <?php if (!$reports): ?>

                <div class="ac-empty">

                    <div class="ac-icon">
                        <?php acIcon('report'); ?>
                    </div>

                    <h3>No reports yet</h3>

                    <p>
                        Your personal astrology reports
                        will appear here.
                    </p>

                    <a class="ac-button"
                       href="<?= acEscape($base) ?>/#services">

                        Explore Predictions

                        <?php acIcon('arrow'); ?>

                    </a>

                </div>

            <?php else: ?>

                <div class="ac-report-grid">

                    <?php foreach ($reports as $report): ?>

                        <?php

                        $available = acAvailable($report);

                        $status =
                            (string) $report['payment_status'];

                        $unlocked = rpUnlocked($report);

                        $date = $report['paid_at']
                            ?: $report['created_at'];

                        $domainName =
                            $report['domain_name']
                            ?? 'Astrology Report';

                        ?>

                        <article class="ac-report">

                            <div class="ac-report-top">

                                <div class="ac-icon">
                                    <?php acIcon('report'); ?>
                                </div>

                                <div class="ac-report-title">

                                    <h3>
                                        <?= acEscape($domainName) ?>
                                    </h3>

                                    <p class="ac-report-meta">

                                        <?php acIcon('globe'); ?>

                                        <?= acEscape(
                                            acLanguage(
                                                $report['language_code']
                                            )
                                        ) ?>

                                    </p>

                                </div>

                            </div>


                            <span class="ac-status">

                                <?php if (!$available): ?>

                                    <?php acIcon('lock'); ?>
                                    Service Unavailable

                                <?php elseif ($status === 'paid'): ?>

                                    <?php acIcon('check'); ?>
                                    Paid

                                <?php elseif ($status === 'free'): ?>

                                    <?php acIcon('check'); ?>
                                    Free Report

                                <?php else: ?>

                                    <?php acIcon('lock'); ?>
                                    <?= acEscape(
                                        ucfirst($status ?: 'Pending')
                                    ) ?>

                                <?php endif; ?>

                            </span>


                            <div class="ac-report-info">

                                <div>

                                    <small>

                                        <?= $status === 'paid'
                                            ? 'Purchased on'
                                            : 'Created on' ?>

                                    </small>

                                    <strong>
                                        <?= acEscape(acDate($date)) ?>
                                    </strong>

                                </div>

                                <div>

                                    <small>Amount</small>

                                    <strong>

                                        <?= acEscape(
                                            acMoney(
                                                $report['amount_paise']
                                            )
                                        ) ?>

                                    </strong>

                                </div>

                            </div>


                            <?php if ($available): ?>

                                <form method="POST"
                                      action="<?= acEscape($accountUrl) ?>">

                                    <input type="hidden"
                                           name="csrf"
                                           value="<?= acEscape($csrf) ?>">

                                    <input type="hidden"
                                           name="action"
                                           value="open_report">

                                    <input type="hidden"
                                           name="report_id"
                                           value="<?= (int) $report['id'] ?>">

                                    <button type="submit"
                                            class="ac-button">

                                        <?= $unlocked
                                            ? 'Open Report'
                                            : 'Continue Report' ?>

                                        <?php acIcon('arrow'); ?>

                                    </button>

                                </form>

                            <?php else: ?>

                                <p class="ac-note">

                                    This astrology service
                                    is currently unavailable.

                                </p>

                                <button type="button"
                                        class="ac-button"
                                        disabled>

                                    Report Unavailable

                                </button>

                            <?php endif; ?>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>


        <!-- ==================================
             TAB 2 : PURCHASE HISTORY
        =================================== -->

        <section class="ac-panel"
                 id="acPanel1"
                 role="tabpanel"
                 aria-labelledby="acTab1"
                 <?= $initialTab !== 1 ? 'hidden' : '' ?>>

            <div class="ac-panel-head">

                <h2>Purchase History</h2>

                <p>
                    View your completed purchases
                    and report activations.
                </p>

            </div>


            <?php if (!$purchaseHistory): ?>

                <div class="ac-empty">

                    <div class="ac-icon">
                        <?php acIcon('bag'); ?>
                    </div>

                    <h3>No purchases yet</h3>

                    <p>
                        Your completed purchases
                        will appear here.
                    </p>

                </div>

            <?php else: ?>

                <div class="ac-history">

                    <?php foreach ($purchaseHistory as $report): ?>

                        <article class="ac-purchase">

                            <div class="ac-icon">
                                <?php acIcon('bag'); ?>
                            </div>

                            <div class="ac-purchase-main">

                                <h3>

                                    <?= acEscape(
                                        $report['domain_name']
                                        ?? 'Astrology Report'
                                    ) ?>

                                </h3>

                                <p>

                                    <?= acEscape(
                                        acLanguage(
                                            $report['language_code']
                                        )
                                    ) ?>

                                    ·

                                    <?= acEscape(
                                        acDate(
                                            $report['paid_at']
                                            ?: $report['created_at']
                                        )
                                    ) ?>

                                </p>

                            </div>


                            <div class="ac-purchase-price">

                                <strong>

                                    <?= acEscape(
                                        acMoney(
                                            $report['amount_paise']
                                        )
                                    ) ?>

                                </strong>

                                <span class="ac-status">

                                    <?php acIcon('check'); ?>

                                    <?= $report['payment_status'] === 'paid'
                                        ? 'Paid'
                                        : 'Free' ?>

                                </span>

                            </div>


                            <?php if (acAvailable($report)): ?>

                                <form method="POST"
                                      action="<?= acEscape($accountUrl) ?>">

                                    <input type="hidden"
                                           name="csrf"
                                           value="<?= acEscape($csrf) ?>">

                                    <input type="hidden"
                                           name="action"
                                           value="open_report">

                                    <input type="hidden"
                                           name="report_id"
                                           value="<?= (int) $report['id'] ?>">

                                    <button type="submit"
                                            class="ac-button">

                                        View Report

                                        <?php acIcon('arrow'); ?>

                                    </button>

                                </form>

                            <?php else: ?>

                                <span class="ac-note">
                                    Unavailable
                                </span>

                            <?php endif; ?>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>


        <!-- ==================================
             TAB 3 : CUSTOMER PROFILE
        =================================== -->

        <section class="ac-panel"
                 id="acPanel2"
                 role="tabpanel"
                 aria-labelledby="acTab2"
                 <?= $initialTab !== 2 ? 'hidden' : '' ?>>

            <div class="ac-panel-head">

                <h2>Personal Information</h2>

                <p>
                    Manage your customer account details.
                </p>

            </div>


            <form class="ac-profile"
                  method="POST"
                  action="<?= acEscape($accountUrl) ?>">

                <input type="hidden"
                       name="csrf"
                       value="<?= acEscape($csrf) ?>">

                <input type="hidden"
                       name="action"
                       value="update_profile">


                <div class="ac-profile-grid">

                    <div class="ac-field">

                        <label for="acName">
                            Full Name
                        </label>

                        <input type="text"
                               id="acName"
                               name="name"
                               maxlength="100"
                               autocomplete="name"
                               required
                               value="<?= acEscape(
                                   $profile['name'] ?? ''
                               ) ?>">

                        <small>
                            You can update your name.
                        </small>

                    </div>


                    <div class="ac-field">

                        <label for="acMobile">
                            Mobile Number
                        </label>

                        <input type="text"
                               id="acMobile"
                               readonly
                               value="<?= acEscape(
                                   $profile['mobile']
                                   ?: 'Not registered'
                               ) ?>">

                        <small>
                            Registered mobile number.
                        </small>

                    </div>


                    <div class="ac-field">

                        <label for="acEmail">
                            Email Address
                        </label>

                        <input type="text"
                               id="acEmail"
                               readonly
                               value="<?= acEscape(
                                   $profile['email']
                                   ?: 'Not registered'
                               ) ?>">

                        <small>
                            Registered email address.
                        </small>

                    </div>


                    <div class="ac-field">

                        <label for="acJoined">
                            You joined <?= acEscape($siteName) ?> on
                        </label>

                        <input type="text"
                               id="acJoined"
                               readonly
                               value="<?= acEscape(
                                   acDate(
                                       $profile['created_at']
                                   )
                               ) ?>">

                    </div>

                </div>


                <div class="ac-profile-actions">

                    <button type="submit"
                            class="ac-button">

                        <?php acIcon('check'); ?>

                        Save Changes

                    </button>

                </div>

            </form>

        </section>

    </div>

</main>


<?php require __DIR__ . '/includes/footer.php'; ?>


<script>
(function () {

    'use strict';

    const account = document.getElementById(
        'aaAccount'
    );

    if (!account) return;

    const popup = document.getElementById('acPopup');
    if (popup) {
        if (typeof popup.showModal === 'function') {
            popup.removeAttribute('open');
            popup.showModal();
        }
        popup.addEventListener('click', function (event) {
            if (event.target === popup) {
                const rect = popup.getBoundingClientRect();
                if (event.clientX < rect.left || event.clientX > rect.right ||
                    event.clientY < rect.top || event.clientY > rect.bottom) popup.close();
            }
        });
    }

    const tabBar = document.getElementById(
        'acTabs'
    );

    const tabs = Array.from(
        account.querySelectorAll('.ac-tab')
    );

    const panels = Array.from(
        account.querySelectorAll('.ac-panel')
    );

    let activeTab = <?= (int) $initialTab ?>;

    const reducedMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)'
    );


    // =====================================
    // INTERNAL TAB SWITCHING
    // No URL changes.
    // No hash.
    // No query parameters.
    // No page reload.
    // =====================================

    function showTab(index, focusTab = false) {

        index = Number(index);

        if (
            !Number.isInteger(index) ||
            index < 0 ||
            index >= tabs.length
        ) {
            return;
        }

        const direction =
            index >= activeTab
                ? 'ac-slide-right'
                : 'ac-slide-left';

        tabs.forEach(function (tab, i) {

            const selected = i === index;

            tab.setAttribute(
                'aria-selected',
                selected ? 'true' : 'false'
            );

            tab.tabIndex = selected ? 0 : -1;

        });

        panels.forEach(function (panel, i) {

            panel.hidden = i !== index;

            panel.classList.remove(
                'ac-slide-left',
                'ac-slide-right'
            );

            if (i === index) {

                void panel.offsetWidth;

                panel.classList.add(direction);
            }

        });

        activeTab = index;

        const selectedTab = tabs[index];

        // Scroll only the horizontal tab bar.
        // Do not scroll the entire page.

        const left =
            selectedTab.offsetLeft -
            (tabBar.clientWidth -
             selectedTab.offsetWidth) / 2;

        tabBar.scrollTo({
            left: Math.max(0, left),
            behavior: reducedMotion.matches
                ? 'instant'
                : 'smooth'
        });

        if (focusTab) {
            selectedTab.focus({
                preventScroll: true
            });
        }
    }


    // CLICK TABS

    tabs.forEach(function (tab) {

        tab.addEventListener(
            'click',
            function () {

                showTab(
                    Number(tab.dataset.tab)
                );

            }
        );

    });


    // KEYBOARD TAB NAVIGATION

    tabBar.addEventListener(
        'keydown',
        function (event) {

            let next = activeTab;

            if (event.key === 'ArrowRight') {

                next =
                    (activeTab + 1) % tabs.length;

            } else if (
                event.key === 'ArrowLeft'
            ) {

                next =
                    (activeTab - 1 + tabs.length)
                    % tabs.length;

            } else if (event.key === 'Home') {

                next = 0;

            } else if (event.key === 'End') {

                next = tabs.length - 1;

            } else {

                return;
            }

            event.preventDefault();

            showTab(next, true);
        }
    );


    // HORIZONTAL SWIPE SUPPORT

    let touchX = 0;
    let touchY = 0;
    let swipeAllowed = false;

    account.addEventListener(
        'touchstart',
        function (event) {

            if (
                event.touches.length !== 1 ||
                event.target.closest(
                    'input, button, a, form, .ac-tabs'
                )
            ) {
                swipeAllowed = false;
                return;
            }

            swipeAllowed = true;

            touchX = event.touches[0].clientX;
            touchY = event.touches[0].clientY;

        },
        { passive: true }
    );

    account.addEventListener(
        'touchend',
        function (event) {

            if (!swipeAllowed) return;

            swipeAllowed = false;

            const touch = event.changedTouches[0];

            const dx = touch.clientX - touchX;
            const dy = touch.clientY - touchY;

            if (
                Math.abs(dx) < 85 ||
                Math.abs(dx) < Math.abs(dy) * 1.8
            ) {
                return;
            }

            if (
                dx < 0 &&
                activeTab < tabs.length - 1
            ) {
                showTab(activeTab + 1);

            } else if (
                dx > 0 &&
                activeTab > 0
            ) {
                showTab(activeTab - 1);
            }

        },
        { passive: true }
    );

    account.addEventListener(
        'touchcancel',
        function () {
            swipeAllowed = false;
        },
        { passive: true }
    );


    // INITIAL TAB
    // After profile save, PHP restores profile tab.

    showTab(activeTab);

})();
</script>

</body>
</html>