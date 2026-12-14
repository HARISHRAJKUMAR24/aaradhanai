
<?php

require_once __DIR__ . '/astro-domains.php';
require_once __DIR__ . '/addon-tools.php';

// ==========================================
// COMPACT INTERCONNECT STYLES
// ==========================================

function aaCompactInterconnectStyles(): void
{
    static $done = false;

    if ($done) {
        return;
    }

    $done = true;

    astroDomainStyles();
    addonToolStyles();

    echo <<<'CSS'
<style>

/* ==========================================
   RELATED SERVICES CONTAINER
========================================== */

.aa-related-compact {
    box-sizing: border-box;
    width: min(1012px, calc(100% - 32px));
    margin: 16px auto 24px;
    padding: 0;
    min-height: 0;
    height: auto;
}

.aa-related-compact h2 {
    font-size: clamp(18px, 2.4vw, 23px);
    line-height: 1.35;
    margin: 0 0 10px;

    color: var(--aa-heading, #42230f);

    font-family: var(--aa-heading-font, inherit);
    font-weight: var(--aa-heading-weight, 700);
}

.aa-related-compact p {
    margin: 0 0 12px;
    overflow-wrap: anywhere;
    color: var(--aa-paragraph, #42230f);
    font-family: var(--aa-paragraph-font, inherit);
    font-weight: var(--aa-paragraph-weight, 400);
}

.aa-related-compact .aa-related-group {
    width: 100%;
    min-width: 0;
}

.aa-related-compact
.aa-related-group + .aa-related-group {
    margin-top: 18px;
}

/* ==========================================
   RELATED TOOLS

   Main layout is inherited from addonToolStyles.
========================================== */

.aa-related-compact .aa-related-links {
    display: flex;
    flex-direction: row;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-start;
    gap: 7px;
}

/* ==========================================
   RELATED ASTRO DOMAIN CARDS
========================================== */

.aa-related-compact .aa-related-predictions {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
    justify-content: start;
}

.aa-related-compact
.aa-related-predictions
.aa-astro-card {
    min-width: 0;
    width: 100%;
    max-width: none;
    margin: 0;
}

.aa-related-compact a:focus-visible {
    outline: 2px solid var(--aa-primary, #50151f);
    outline-offset: 2px;
}

/* ==========================================
   MOBILE RESPONSIVE
========================================== */

@media (max-width: 600px) {

    .aa-related-compact {
        width: calc(100% - 24px);
        margin: 14px auto 20px;
    }

    .aa-related-compact .aa-related-predictions {
        grid-template-columns: minmax(0, 1fr);
        gap: 10px;
    }

    .aa-related-compact .aa-related-links {
        gap: 5px;
    }

    .aa-related-compact h2 {
        margin-bottom: 9px;
    }

}

/* ==========================================
   HIDE RELATED SERVICES IN PRINT
========================================== */

@media print {

    .aa-related-compact {
        display: none !important;
    }

}

</style>
CSS;
}

// ==========================================
// GET SELECTED ITEMS
// ==========================================

function aaCompactSelected(
    array $rows,
    $ids,
    int $exclude
): array {

    if (!is_array($ids)) {
        return [];
    }

    $map = [];

    foreach ($rows as $row) {

        $map[(int) $row['id']] = $row;
    }

    $out = [];

    foreach (array_slice($ids, 0, 100) as $id) {

        if (is_string($id) && ctype_digit($id)) {

            $id = (int) $id;
        }

        if (
            !is_int($id)
            || $id <= 0
            || $id === $exclude
            || !isset($map[$id])
        ) {
            continue;
        }

        $out[$id] = $map[$id];
    }

    return array_values($out);
}

// ==========================================
// RENDER COMPACT INTERCONNECT
// ==========================================

function aaCompactInterconnect(
    array $config,
    int $domainId = 0,
    int $toolId = 0
): void {

    try {

        $domains = aaCompactSelected(
            getAstroDomains('available'),
            $config['domain_ids'] ?? [],
            $domainId
        );

        $tools = aaCompactSelected(
            getAddonTools(),
            $config['tool_ids'] ?? [],
            $toolId
        );

        if (!$domains && !$tools) {
            return;
        }

        $heading = trim(
            is_string($config['heading'] ?? null)
                ? $config['heading']
                : ''
        );

        $sub = trim(
            is_string($config['subheading'] ?? null)
                ? $config['subheading']
                : ''
        );

        $firstGroup = true;

        echo '<section
            class="aa-related-compact noprint"
            aria-label="Related astrology services">';

        $groups = [

            [
                $domains,
                'Explore More Predictions',
                false
            ],

            [
                $tools,
                'Explore More Astrology Tools',
                true
            ]

        ];

        foreach ($groups as [$rows, $title, $isTool]) {

            if (!$rows) {
                continue;
            }

            if ($firstGroup && $heading !== '') {

                $title = $heading;
            }

            echo '<div class="aa-related-group">';

            echo '<h2>' . atH($title) . '</h2>';

            if ($firstGroup && $sub !== '') {

                echo '<p>' . atH($sub) . '</p>';
            }

            $firstGroup = false;

            // ==============================
            // COMPACT ADDON TOOL LINKS
            // ==============================

            if ($isTool) {

                echo '<div class="at-list aa-related-links">';

                foreach ($rows as $row) {

                    echo atCompactToolLink($row, true);
                }

                echo '</div>';
            } else {

                // ==========================
                // ASTRO DOMAIN CARDS
                // ==========================

                echo '<div class="
                    aa-astro-grid
                    aa-related-predictions
                ">';

                foreach ($rows as $row) {

                    echo getAstroDomainHtml($row);
                }

                echo '</div>';
            }

            echo '</div>';
        }

        echo '</section>';
    } catch (Throwable $e) {

        error_log(
            'Related services unavailable: '
                . get_class($e)
        );
    }
}

// ==========================================
// ASTRO DOMAIN INTERCONNECT
// ==========================================

function aaCompactDomainInterconnect(int $id): void
{
    global $db;

    try {

        $q = $db->prepare("
            SELECT config_json
            FROM astro_domain_interconnect
            WHERE domain_id = ?
        ");

        $q->execute([$id]);

        $config = json_decode(
            (string) $q->fetchColumn(),
            true
        );

        if (is_array($config)) {

            aaCompactInterconnect($config, $id);
        }
    } catch (Throwable $e) {

        error_log(
            'Domain interconnect unavailable: '
                . get_class($e)
        );
    }
}
