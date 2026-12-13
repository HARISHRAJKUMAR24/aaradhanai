<?php

function customerTermsSource(): array
{
    return [

        'title' => 'Terms & Conditions',

        'duration' => 'Customer Time Duration',

        'start' => 'Activated on',

        'expiry' => 'Valid until',

        'day' => 'Day',
        'days' => 'Days',

        'month' => 'Month',
        'months' => 'Months',

        'year' => 'Year',
        'years' => 'Years',

        'pending' =>
        'Your access period begins when your plan is activated.',

        'notice' =>
        'Please download and save your report before the validity period ends.',

        'expired' =>
        'Your report access period has expired.',

        'download' =>
        'Download PDF Now',

        'disclaimer' =>
        'Traditional astrological interpretations are intended for guidance only.'
    ];
}

function customerPlanDuration(
    array $domain,
    ?array $report = null
): array {

    $timezone = new DateTimeZone('Asia/Kolkata');

    $count = max(0, (int) ($domain['customer_duration'] ?? 0));
    $unit = strtolower(trim(
        (string) ($domain['customer_duration_unit'] ?? '')
    ));

    $months = 0;
    $days = 0;

    switch ($unit) {

        case 'days':
            $days = $count;
            break;

        case 'months':
            $months = $count;
            break;

        case 'years':
            $months = $count * 12;
            break;

        case 'unlimited':
            break;

        default:
            $months = max(
                0,
                (int) ($domain['duration_months'] ?? 0)
            );

            $days = max(
                0,
                (int) ($domain['duration_days'] ?? 0)
            );
    }

    $unlimited = $months <= 0 && $days <= 0;

    $result = [
        'unlimited' => $unlimited,
        'count' => $count,
        'unit' => $unit,
        'months' => $months,
        'days' => $days,
        'start_date' => null,
        'expiry_date' => null,
        'expired' => false
    ];

    if ($unlimited || !$report) {
        return $result;
    }

    $status = $report['payment_status'] ?? '';

    $start = match ($status) {

        'paid' => $report['paid_at'] ?? null,

        'free' => $report['created_at'] ?? null,

        default => null
    };

    if (!$start) {
        return $result;
    }

    $startDate = new DateTimeImmutable($start, $timezone);
    $expiry = $startDate;

    $expiry = $startDate;

    // Calendar month calculation without date overflow.
    if ($months > 0) {

        $originalDay = (int) $expiry->format('j');

        $expiry = $expiry
            ->modify('first day of this month')
            ->modify('+' . $months . ' months');

        $lastDay = (int) $expiry->format('t');

        $expiry = $expiry->setDate(
            (int) $expiry->format('Y'),
            (int) $expiry->format('m'),
            min($originalDay, $lastDay)
        );
    }

    if ($days > 0) {

        $expiry = $expiry->modify(
            '+' . $days . ' days'
        );
    }

    $result['start_date'] =
        $startDate->format('d-m-Y h:i A');

    $result['expiry_date'] =
        $expiry->format('d-m-Y h:i A');

    $result['expiry_timestamp'] = $expiry->getTimestamp();
    $result['expired'] =
        new DateTimeImmutable('now', $timezone) >= $expiry;

    return $result;
}


/**
 * Customer Terms & Conditions
 * Supports English, Tamil and Malayalam.
 */
function customerPlanTerms(
    array $duration,
    string $language = 'en'
): void {

    // Unlimited duration: hide the entire section.
    if (!empty($duration['unlimited'])) {
        return;
    }

    $language = strtolower(trim($language));
    $t = array_fill_keys(array_keys(customerTermsSource()), '');
    $escape = static function ($value): string {

        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    };

    $count = (int) ($duration['count'] ?? 0);

    $unit = (string) ($duration['unit'] ?? '');

    $months = (int) ($duration['months'] ?? 0);

    $days = (int) ($duration['days'] ?? 0);

    $parts = [];

    if (
        $count > 0 &&
        in_array($unit, ['days', 'months', 'years'], true)
    ) {

        $key = $count === 1
            ? rtrim($unit, 's')
            : $unit;

        $parts[] = $count . ' ' . $t[$key];
    } else {

        if ($months > 0) {

            $parts[] = $months . ' ' .
                $t[$months === 1 ? 'month' : 'months'];
        }

        if ($days > 0) {

            $parts[] = $days . ' ' .
                $t[$days === 1 ? 'day' : 'days'];
        }
    }

    $durationText = implode(' + ', $parts);

    $start = $duration['start_date'] ?? null;

    $expiry = $duration['expiry_date'] ?? null;

    $expired = !empty($duration['expired']);

?>

    <style>
        .aa-customer-terms {
            box-sizing: border-box;
            width: 100%;
            max-width: 960px;
            margin: 32px auto;
            padding: 24px;
            border: 1px solid var(--aa-border, #ddd);
            border-radius: 18px;
            background: var(--aa-surface, #fff);
            color: var(--aa-paragraph, #333);
            font-family: var(--aa-paragraph-font, inherit);
        }

        .aa-customer-terms[hidden] {
            display: none !important;
        }

        .aa-customer-terms h2 {
            margin: 0 0 20px;
            font-size: 21px;
            color: var(--aa-heading, #50151f);
            font-family: var(--aa-heading-font, inherit);
        }

        .aa-terms-duration {
            padding: 16px;
            border-radius: 12px;
            background: var(--aa-background, #faf5ed);
        }

        .aa-terms-label {
            display: block;
            font-size: 13px;
            opacity: .8;
            margin-bottom: 7px;
        }

        .aa-terms-value {
            font-size: 21px;
            font-weight: 600;
            color: var(--aa-heading, #50151f);
        }

        .aa-terms-dates {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            margin: 18px 0;
        }

        .aa-terms-date {
            padding: 14px;
            border: 1px solid var(--aa-border, #ddd);
            border-radius: 12px;
            overflow-wrap: anywhere;
        }

        .aa-terms-notice {
            font-size: 14px;
            line-height: 1.8;
            margin: 18px 0;
        }

        .aa-terms-expired {
            color: #b42318 !important;
            font-weight: 600;
        }

        .aa-terms-download {
            box-sizing: border-box;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            width: 100%;
            min-height: 52px;
            padding: 12px 20px;
            border: 1px solid var(--aa-button-border, transparent);
            border-radius: 12px;
            background: var(--aa-button-bg, #50151f);
            color: var(--aa-button-text, #fff);
            font: inherit;
            font-weight: 600;
            cursor: pointer;
            transition: transform .2s, opacity .2s;
        }

        .aa-terms-download[hidden] {
            display: none !important;
        }

        .aa-terms-download:hover {
            transform: translateY(-2px);
            opacity: .92;
        }

        .aa-terms-download:active {
            transform: scale(.98);
        }

        .aa-terms-download svg {
            flex-shrink: 0;
            animation: aaDownloadMove 1.8s ease-in-out infinite;
        }

        @keyframes aaDownloadMove {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(3px);
            }
        }

        .aa-terms-disclaimer {
            margin: 16px 0 0;
            font-size: 12px;
            opacity: .75;
            text-align: center;
            line-height: 1.7;
        }

        @media (max-width: 600px) {

            .aa-customer-terms {
                padding: 16px;
                margin: 24px auto;
            }

            .aa-terms-dates {
                grid-template-columns: 1fr;
            }
        }

        @media (prefers-reduced-motion: reduce) {

            .aa-terms-download,
            .aa-terms-download svg {
                animation: none;
                transition: none;
            }
        }

        @media print {

            .aa-terms-download {
                display: none !important;
            }

            .aa-customer-terms {
                break-inside: avoid;
                box-shadow: none;
            }
        }
    </style>


    <section class="aa-customer-terms"
        id="aaCustomerTerms" hidden
        lang="<?= $escape($language) ?>"
        data-language="<?= $escape($language) ?>">

        <h2 data-terms="title">
            <?= $escape($t['title']) ?>
        </h2>


        <div class="aa-terms-duration">

            <span class="aa-terms-label"
                data-terms="duration">

                <?= $escape($t['duration']) ?>

            </span>

            <strong class="aa-terms-value"
                id="aaTermsDuration">

                <?= $escape($durationText) ?>

            </strong>

        </div>


        <?php if ($start && $expiry): ?>

            <div class="aa-terms-dates">

                <div class="aa-terms-date">

                    <span class="aa-terms-label"
                        data-terms="start">

                        <?= $escape($t['start']) ?>

                    </span>

                    <strong>
                        <?= $escape($start) ?>
                    </strong>

                </div>


                <div class="aa-terms-date">

                    <span class="aa-terms-label"
                        data-terms="expiry">

                        <?= $escape($t['expiry']) ?>

                    </span>

                    <strong>
                        <?= $escape($expiry) ?>
                    </strong>

                </div>

            </div>

        <?php endif; ?>


        <?php if ($expired): ?>

            <p class="aa-terms-notice aa-terms-expired"
                data-terms="expired">

                <?= $escape($t['expired']) ?>

            </p>


        <?php elseif ($start && $expiry): ?>

            <p class="aa-terms-notice"
                data-terms="notice">

                <?= $escape($t['notice']) ?>

            </p>


            <button type="button"
                class="aa-terms-download noprint"
                id="aaTermsDownload"
                hidden>

                <svg width="22"
                    height="22"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true">

                    <path d="M12 3v12" />
                    <path d="m7 10 5 5 5-5" />
                    <path d="M4 16v4h16v-4" />

                </svg>

                <span data-terms="download">

                    <?= $escape($t['download']) ?>

                </span>

            </button>


        <?php else: ?>

            <p class="aa-terms-notice"
                data-terms="pending">

                <?= $escape($t['pending']) ?>

            </p>

        <?php endif; ?>


        <p class="aa-terms-disclaimer"
            data-terms="disclaimer">

            <?= $escape($t['disclaimer']) ?>

        </p>

    </section>


    <script>
        (() => {

            'use strict';

            const duration = <?= json_encode([
                                    'count' => $count,
                                    'unit' => $unit,
                                    'months' => $months,
                                    'days' => $days
                                ], JSON_HEX_TAG |
                                    JSON_HEX_AMP |
                                    JSON_HEX_APOS |
                                    JSON_HEX_QUOT) ?>;


            /**
             * Normalize customer language.
             */
            function getDurationText(t) {

                const parts = [];

                if (
                    duration.count > 0 && ['days', 'months', 'years'].includes(duration.unit)
                ) {

                    const key = duration.count === 1 ?
                        duration.unit.slice(0, -1) :
                        duration.unit;

                    parts.push(
                        duration.count + ' ' + t[key]
                    );

                } else {

                    if (duration.months > 0) {

                        parts.push(
                            duration.months + ' ' +
                            t[duration.months === 1 ?
                                'month' :
                                'months']
                        );
                    }

                    if (duration.days > 0) {

                        parts.push(
                            duration.days + ' ' +
                            t[duration.days === 1 ?
                                'day' :
                                'days']
                        );
                    }
                }

                return parts.join(' + ');
            }


            /**
             * Update Terms & Conditions language.
             */
            function updateTerms(language, t) {
                const section = document.getElementById('aaCustomerTerms');
                section.lang = language;
                section.dir = ['ur', 'sd', 'ks'].includes(language) ? 'auto' : 'ltr';
                section.querySelectorAll('[data-terms]').forEach(el => {
                    el.textContent = t[el.dataset.terms];
                });
                document.getElementById('aaTermsDuration').textContent = getDurationText(t);
                section.hidden = false;
            }

            function initDownload() {

                const download = document.getElementById(
                    'aaTermsDownload'
                );

                const original = document.getElementById(
                    'printReport'
                );

                if (!download || !original) return;

                const sync = () => {

                    download.hidden =
                        original.hidden ||
                        original.disabled ||
                        getComputedStyle(original).display === 'none';
                };

                new MutationObserver(sync).observe(
                    original, {
                        attributes: true,
                        attributeFilter: [
                            'hidden',
                            'disabled',
                            'style',
                            'class'
                        ]
                    }
                );

                download.addEventListener('click', () => {

                    sync();

                    if (!download.hidden) {
                        original.click();
                    }
                });

                sync();
            }


            /**
             * Automatically follow selected report language.
             */
            function initLanguage() {
                const section = document.getElementById('aaCustomerTerms');
                const boot = JSON.parse(document.getElementById('astroConfig').textContent);
                const url = new URL(boot.endpoint, location.href);
                url.pathname = url.pathname.replace(/prediction\.php$/, 'customer-terms.php');
                let last = '',
                    serial = 0,
                    retryAt = 0,
                    failures = 0;
                const cache = new Map();
                async function sync() {
                    const language = boot.reportMode ? section.dataset.language : document.getElementById('lang')?.value;
                    if (!language) {
                        section.hidden = true;
                        last = '';
                        ++serial;
                        return;
                    }
                    if (language === last) return;
                    if (Date.now() < retryAt) return;
                    last = language;
                    const id = ++serial;
                    section.hidden = true;
                    try {
                        let t = cache.get(language);
                        if (!t) {
                            const res = await fetch(url, {
                                method: 'POST',
                                credentials: 'same-origin',
                                headers: {
                                    'Content-Type': 'application/json'
                                },
                                body: JSON.stringify({
                                    csrf: boot.csrf,
                                    language
                                })
                            });
                            const data = await res.json();
                            if (!res.ok || !data.success) throw Error('Translation unavailable');
                            t = data.terms;
                            cache.set(language, t);
                        }
                        if (id !== serial) return;
                        failures = 0;
                        retryAt = 0;
                        updateTerms(language, t);
                    } catch (e) {
                        if (id !== serial) return;
                        last = '';
                        failures++;
                        retryAt = Date.now() + Math.min(300000, 15000 * failures);
                        console.warn('Terms translation unavailable; retry scheduled.');
                    }
                }
                document.getElementById('lang')?.addEventListener('change', sync);
                setInterval(sync, 500);
                sync();
            }

            function init() {

                initDownload();

                initLanguage();
            }


            if (document.readyState === 'loading') {

                document.addEventListener(
                    'DOMContentLoaded',
                    init, {
                        once: true
                    }
                );

            } else {

                init();
            }

        })();
    </script>

<?php
}
