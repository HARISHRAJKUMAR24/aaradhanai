<?php

declare(strict_types=1);

function wbTypes(): array
{
    return [
        'announcement',
        'header',
        'hero',
        'services',
        'products',
        'pooja',
        'yantra',
        'steps',
        'offers',
        'about',
        'testimonials',
        'faq',
        'contact',
        'footer',
        'custom'
    ];
}

function wbDataSources(): array
{
    return [
        'none',
        'astro_domains',
        'admin_settings'
    ];
}

function wbText($value, int $max = 150): string
{
    return is_string($value)
        ? mb_substr($value, 0, $max, 'UTF-8')
        : '';
}

function wbEsc($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function wbChoice($value, array $allowed, string $default): string
{
    return is_string($value) && in_array($value, $allowed, true)
        ? $value
        : $default;
}

function wbColor($value, string $default): string
{
    return is_string($value)
        && preg_match('/^#[a-f0-9]{6}$/iD', $value)
        ? $value
        : $default;
}

function wbNumber($value, int $min, int $max, int $default): int
{
    if (!is_numeric($value)) {
        return $default;
    }

    return max($min, min($max, (int) $value));
}

function wbJson($value): string
{
    return json_encode(
        $value,
        JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES |
            JSON_THROW_ON_ERROR
    );
}

function wbDecode(?string $value): array
{
    $result = json_decode($value ?? '{}', true);

    return is_array($result) ? $result : [];
}

function wbId($value): string
{
    if (
        !is_string($value) ||
        !preg_match(
            '/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/iD',
            $value
        )
    ) {
        throw new InvalidArgumentException('Invalid section ID.');
    }

    return strtolower($value);
}

function wbUrl($value): string
{
    $value = wbText($value, 500);

    if (
        $value === '' ||
        !preg_match('/^\/(?!\/)[a-zA-Z0-9\/_?&=.#%~-]*$/D', $value)
    ) {
        return '';
    }

    return $value;
}

function wbCleanSection(array $input): array
{
    $type = wbChoice($input['type'] ?? '', wbTypes(), '');

    if ($type === '') {
        throw new InvalidArgumentException('Invalid section type.');
    }

    $title = trim(wbText($input['title'] ?? '', 150));

    if ($title === '') {
        throw new InvalidArgumentException('Section title is required.');
    }

    $content = is_array($input['content'] ?? null)
        ? $input['content']
        : [];

    $design = is_array($input['design'] ?? null)
        ? $input['design']
        : [];

    $responsive = is_array($input['responsive'] ?? null)
        ? $input['responsive']
        : [];

    $custom = is_array($input['custom'] ?? null)
        ? $input['custom']
        : [];

    $asset = $input['asset'] ?? null;

    if ($asset === '') {
        $asset = null;
    }

    if (
        $asset !== null &&
        (
            !is_string($asset) ||
            !preg_match('/^[a-f0-9]{32}$/D', $asset)
        )
    ) {
        throw new InvalidArgumentException('Invalid image reference.');
    }

    return [
        'id' => wbId($input['id'] ?? ''),
        'version' => 1,
        'type' => $type,
        'title' => $title,
        'layout' => wbChoice(
            $input['layout'] ?? '',
            ['stack', 'split', 'cards'],
            'stack'
        ),
        'content' => [
            'heading' => wbText($content['heading'] ?? '', 250),
            'subtitle' => wbText($content['subtitle'] ?? '', 500),
            'body' => wbText($content['body'] ?? '', 10000),
            'buttonText' => wbText($content['buttonText'] ?? '', 120),
            'buttonUrl' => wbUrl($content['buttonUrl'] ?? ''),
            'menu' => ($content['menu'] ?? true) === true,
            'imageSide' => wbChoice(
                $content['imageSide'] ?? '',
                ['left', 'right'],
                'right'
            ),
            'dataSource' => wbChoice(
                $content['dataSource'] ?? '',
                wbDataSources(),
                'none'
            ),
            'itemLimit' => wbNumber(
                $content['itemLimit'] ?? null,
                1,
                24,
                6
            )
        ],
        'design' => [
            'background' => wbColor(
                $design['background'] ?? '',
                '#ffffff'
            ),
            'textColor' => wbColor(
                $design['textColor'] ?? '',
                '#292524'
            ),
            'accentColor' => wbColor(
                $design['accentColor'] ?? '',
                '#c69a48'
            ),
            'fontFamily' => wbChoice(
                $design['fontFamily'] ?? '',
                ['Arial', 'Georgia', 'Verdana', 'system-ui'],
                'Arial'
            ),
            'fontSize' => wbNumber(
                $design['fontSize'] ?? null,
                12,
                72,
                24
            ),
            'padding' => wbNumber(
                $design['padding'] ?? null,
                0,
                120,
                20
            ),
            'radius' => wbNumber(
                $design['radius'] ?? null,
                0,
                50,
                0
            ),
            'logoSize' => wbNumber(
                $design['logoSize'] ?? null,
                20,
                150,
                44
            ),
            'align' => wbChoice(
                $design['align'] ?? '',
                ['left', 'center', 'right'],
                'left'
            ),
            'animation' => wbChoice(
                $design['animation'] ?? '',
                ['none', 'fade', 'rise'],
                'none'
            )
        ],
        'responsive' => [
            'mobileFontSize' => wbNumber(
                $responsive['mobileFontSize'] ?? null,
                12,
                48,
                18
            ),
            'mobilePadding' => wbNumber(
                $responsive['mobilePadding'] ?? null,
                0,
                60,
                12
            ),
            'hideMobileButton' => ($responsive['hideMobileButton'] ?? false) === true
        ],
        'custom' => [
            'html' => wbText($custom['html'] ?? '', 30000),
            'css' => wbText($custom['css'] ?? '', 12000)
        ],
        'asset' => $asset,
        'visible' => ($input['visible'] ?? true) === true
    ];
}

function wbRowToSection(array $row): array
{
    $content = wbDecode($row['content_config']);
    $content['dataSource'] = wbChoice($content['dataSource'] ?? '', wbDataSources(), 'none');
    $content['itemLimit'] = wbNumber($content['itemLimit'] ?? null, 1, 24, 6);

    return [
        'id' => $row['id'],
        'version' => 1,
        'type' => $row['section_type'],
        'title' => $row['section_title'],
        'layout' => $row['layout_type'],
        'content' => $content,
        'design' => wbDecode($row['design_config']),
        'responsive' => wbDecode($row['responsive_config']),
        'custom' => [
            'html' => $row['custom_html'] ?? '',
            'css' => $row['custom_css'] ?? ''
        ],
        'asset' => $row['asset_id'],
        'visible' => (bool) $row['status'],
        'revision' => (int) $row['revision']
    ];
}

function wbSanitizeHtml(string $html): string
{
    if (trim($html) === '') {
        return '';
    }

    $allowedTags = [
        'div',
        'span',
        'p',
        'h1',
        'h2',
        'h3',
        'h4',
        'h5',
        'h6',
        'strong',
        'em',
        'b',
        'i',
        'ul',
        'ol',
        'li',
        'br',
        'hr',
        'blockquote',
        'small'
    ];

    $doc = new DOMDocument();
    $prev = libxml_use_internal_errors(true);
    $doc->loadHTML(
        '<?xml encoding="UTF-8"><div>' . $html . '</div>',
        LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
    );
    libxml_clear_errors();
    libxml_use_internal_errors($prev);

    $root = $doc->getElementsByTagName('div')->item(0);
    if (!$root) {
        return '';
    }

    $walk = static function (DOMNode $node) use (&$walk, $allowedTags): string {
        if ($node->nodeType === XML_TEXT_NODE) {
            return wbEsc($node->nodeValue);
        }

        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return '';
        }

        $tag = strtolower($node->nodeName);
        if (!in_array($tag, $allowedTags, true)) {
            return '';
        }

        if ($tag === 'br' || $tag === 'hr') {
            return '<' . $tag . '>';
        }

        $classAttr = '';
        if ($node instanceof DOMElement && $node->hasAttribute('class')) {
            $classes = preg_split('/\s+/', trim($node->getAttribute('class'))) ?: [];
            $safeClasses = array_filter(
                $classes,
                static fn(string $c): bool => (bool) preg_match('/^[a-zA-Z0-9:_\/-]{1,80}$/', $c)
            );
            if ($safeClasses) {
                $classAttr = ' class="' . wbEsc(implode(' ', $safeClasses)) . '"';
            }
        }

        $inner = '';
        foreach ($node->childNodes as $child) {
            $inner .= $walk($child);
        }

        return '<' . $tag . $classAttr . '>' . $inner . '</' . $tag . '>';
    };

    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $walk($child);
    }

    return $out;
}

function wbSanitizeCss(string $css, string $id): string
{
    if (!preg_match('/^[a-f0-9-]{36}$/i', $id) || trim($css) === '') {
        return '';
    }

    $allowedProps = [
        'color',
        'background',
        'background-color',
        'background-image',
        'font-size',
        'font-family',
        'font-weight',
        'line-height',
        'letter-spacing',
        'padding',
        'margin',
        'padding-top',
        'padding-bottom',
        'padding-left',
        'padding-right',
        'margin-top',
        'margin-bottom',
        'margin-left',
        'margin-right',
        'border',
        'border-color',
        'border-width',
        'border-style',
        'border-radius',
        'border-bottom',
        'border-top',
        'width',
        'height',
        'max-width',
        'min-height',
        'aspect-ratio',
        'position',
        'inset',
        'top',
        'left',
        'right',
        'bottom',
        'z-index',
        'display',
        'gap',
        'opacity',
        'overflow',
        'text-align',
        'text-transform',
        'text-shadow',
        'justify-content',
        'align-items',
        'place-items',
        'flex-direction',
        'flex-wrap',
        'grid-template-columns',
        'animation',
        'animation-direction',
        'animation-duration',
        'transform',
        'transform-style',
        'perspective',
        'box-shadow',
        'transition',
        'filter',
        'backdrop-filter'
    ];

    $cleanDecls = static function (string $block) use ($allowedProps): string {
        $parts = explode(';', $block);
        $valid = [];
        foreach ($parts as $part) {
            $part = trim($part);
            $colon = strpos($part, ':');
            if ($colon === false || $colon < 1) {
                continue;
            }
            $prop = strtolower(trim(substr($part, 0, $colon)));
            $val = trim(substr($part, $colon + 1));

            if (!in_array($prop, $allowedProps, true)) {
                continue;
            }
            if (preg_match('/url\s*\(|expression|@import|javascript:|behavior/i', $val)) {
                continue;
            }
            if (!preg_match('/^[a-zA-Z0-9 #.,%_()-]+$/', $val)) {
                continue;
            }
            $valid[] = $prop . ':' . $val;
        }
        return implode(';', $valid);
    };

    $output = '';

    // 1. Safe @keyframes
    if (preg_match_all('/@keyframes\s+([a-zA-Z][a-zA-Z0-9_-]{0,40})\s*\{((?:[^{}]|\{[^{}]*\})*)\}/i', $css, $kfMatches, PREG_SET_ORDER)) {
        foreach ($kfMatches as $kf) {
            $kfName = $kf[1];
            $kfBody = $kf[2];
            $frames = '';
            if (preg_match_all('/(from|to|\d{1,3}%)\s*\{([^{}]*)\}/i', $kfBody, $stepMatches, PREG_SET_ORDER)) {
                foreach ($stepMatches as $step) {
                    $decls = $cleanDecls($step[2]);
                    if ($decls !== '') {
                        $frames .= strtolower($step[1]) . '{' . $decls . '}';
                    }
                }
            }
            if ($frames !== '') {
                $output .= '@keyframes ' . $kfName . '{' . $frames . '}';
            }
        }
    }

    // 2. Scoped selectors
    $strippedCss = preg_replace('/@keyframes\s+[a-zA-Z][a-zA-Z0-9_-]{0,40}\s*\{(?:[^{}]|\{[^{}]*\})*\}/i', '', $css) ?? '';
    if (preg_match_all('/([^{}@]+)\{([^{}]*)\}/', $strippedCss, $rules, PREG_SET_ORDER)) {
        $scope = '#section-' . strtolower($id);
        foreach ($rules as $rule) {
            $selector = trim($rule[1]);
            if (!preg_match('/^(?:&|[a-zA-Z][a-zA-Z0-9-]*|\.[a-zA-Z][a-zA-Z0-9_-]*)(?:[ ]+(?:[a-zA-Z][a-zA-Z0-9-]*|\.[a-zA-Z][a-zA-Z0-9_-]*))*$/', $selector)) {
                continue;
            }
            $decls = $cleanDecls($rule[2]);
            if ($decls !== '') {
                $target = $selector === '&' ? '' : ' ' . preg_replace('/^&\s*/', '', $selector);
                $output .= $scope . $target . '{' . $decls . '}';
            }
        }
    }

    return $output;
}

function wbFetchLiveData(PDO $db): array
{
    $domains = [];
    try {
        $stmt = $db->query("
            SELECT id, name, slug, short_description, actual_price, is_free, main_image
            FROM astro_domains
            WHERE status = 1 AND publish_status = 'published'
            ORDER BY id DESC
            LIMIT 24
        ");
        $domains = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        $domains = [];
    }

    $settings = [];
    try {
        $stmt = $db->query("
            SELECT site_name, header_top_content, mobile_number, email_address, address, currency, logo_image
            FROM admin_settings
            WHERE id = 1
            LIMIT 1
        ");
        $settings = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        $settings = [];
    }

    return [
        'astro_domains' => $domains,
        'admin_settings' => $settings
    ];
}


// Resolve only explicitly supported public placeholders after HTML sanitization.
function wbResolvePublicTokens(string $html, array $settings, string $base): string
{
    $name = trim((string) ($settings['site_name'] ?? '')) ?: 'AARADHANAI';
    $logo = '';
    foreach (['logo_image', 'site_logo', 'logo', 'website_logo'] as $key) {
        $path = trim((string) ($settings[$key] ?? ''));
        if ($path === '') continue;
        if (preg_match('~^https?://~i', $path)) {
            if (filter_var($path, FILTER_VALIDATE_URL)) $logo = $path;
        } elseif (!preg_match('~^[a-z][a-z0-9+.-]*:|^//~i', $path) && !preg_match('/[\x00-\x20]/', $path) && !str_contains($path, chr(92))) {
            $logo = rtrim($base, '/') . '/' . ltrim($path, '/');
        }
        if ($logo !== '') break;
    }
    if ($logo === '' && function_exists('customerLogo')) {
        $candidate = customerLogo();
        if (preg_match('~^https?://~i', $candidate) && filter_var($candidate, FILTER_VALIDATE_URL)) $logo = $candidate;
    }
    $image = $logo !== '' ? '<img class="wb-dynamic-logo" src="' . wbEsc($logo) . '" alt="' . wbEsc($name) . '" decoding="async">' : wbEsc($name);
    $action = '<a class="wb-hero-action-link" href="#services">Explore predictions &rarr;</a>';
    return strtr($html, [
        '{{site_name}}' => wbEsc($name), '{{site_logo}}' => $image, '{{explore_button}}' => $action,
        '<span class="wb-site-name"></span>' => wbEsc($name),
        '<span class="wb-site-logo"></span>' => $image,
        '<span class="wb-hero-action"></span>' => $action
    ]);
}

// Fixed, locally bundled stylesheet for the exact Royal Celestial Universe markup.
// Never output arbitrary database CSS without sanitizing it.
function wbPublicSectionCss(array $sec): string
{
    $id = strtolower((string) $sec['id']);
    if (!preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/D', $id)) return '';
    if ($sec['type'] === 'custom' && str_contains((string) ($sec['custom']['html'] ?? ''), 'class="acu-hero"') && str_contains((string) ($sec['custom']['html'] ?? ''), 'class="acu-universe"')) {
        $css = <<<'WB_CELESTIAL_CSS'
#section-WBSECTION .acu-wrapper{ display:block; width:100%; max-width:100%; min-width:0; font-family:inherit; container-type:inline-size; container-name:acuhero; }#section-WBSECTION .acu-hero{ position:relative; display:flex; flex-wrap:wrap; align-items:stretch; width:100%; max-width:100%; min-width:0; overflow:hidden; isolation:isolate; box-sizing:border-box; background:radial-gradient(ellipse at 78% 45%,#713a40 0%,#481923 38%,#280c17 75%,#190811 100%); color:#50151f; font-family:inherit; }#section-WBSECTION .acu-hero *{ box-sizing:border-box; }#section-WBSECTION .acu-hero .acu-content{ position:relative; flex:1 1 430px; width:auto; min-width:0; max-width:100%; display:flex; align-items:center; justify-content:center; padding:clamp(28px,4vw,60px); padding-right:clamp(45px,6vw,90px); z-index:3; background:radial-gradient(ellipse at 85% 30%,#ead29a 0%,#d9b975 38%,#b28a42 88%); border-top-left-radius:0 !important; border-top-right-radius:15% 48% !important; border-bottom-right-radius:32% 52% !important; border-bottom-left-radius:0 !important; border-right:2px solid #f7df9f !important; border-bottom:0 !important; box-shadow:8px 0 35px #1e081522; }#section-WBSECTION .acu-content-inner{ position:relative; width:100%; max-width:530px; min-width:0; text-align:left; font-family:inherit; animation:acuReveal 1s ease both; }#section-WBSECTION .acu-brand{ font-family:inherit; font-size:clamp(15px,2vw,20px); font-weight:700; letter-spacing:4px; color:#50151f; margin:0 0 22px; overflow-wrap:anywhere; }#section-WBSECTION .acu-eyebrow{ display:flex; align-items:center; gap:10px; font-family:inherit; font-size:10px; font-weight:600; letter-spacing:1.5px; color:#65401f; line-height:1.6; margin:0 0 24px; }#section-WBSECTION .acu-line{ display:block; width:26px; height:1px; background:#805326; flex-shrink:0; }#section-WBSECTION .acu-heading{ font-family:inherit; font-size:clamp(32px,4.5vw,60px); font-weight:500; line-height:1.1; letter-spacing:-1.5px; color:#50151f; margin:0 0 24px; padding:0; }#section-WBSECTION .acu-heading span{ display:block; }#section-WBSECTION .acu-white{ color:#fff9e9; }#section-WBSECTION .acu-italic{ font-style:italic; }#section-WBSECTION .acu-description{ font-family:inherit; font-size:clamp(14px,1.4vw,17px); line-height:1.85; font-weight:400; color:#49301d; max-width:440px; margin:0 0 28px; }#section-WBSECTION .acu-action{ display:inline-flex; align-items:center; justify-content:center; min-height:52px; max-width:100%; background:linear-gradient(145deg,#79303b,#50151f 75%); border:1px solid #f5d797; border-radius:9px; color:#fff8e8; box-shadow:0 5px 0 #301019,0 12px 25px #50151f33; font-family:inherit; font-size:14px; font-weight:600; transition:transform .25s ease; }#section-WBSECTION .acu-action a,#section-WBSECTION .acu-action .wb-hero-action-link{ display:flex; align-items:center; justify-content:center; min-height:52px; padding:10px 22px; color:#fff8e8; text-decoration:none; font-family:inherit; font-weight:600; white-space:normal; text-align:center; }#section-WBSECTION .acu-action:hover{ transform:translateY(-3px); }#section-WBSECTION .acu-action:active{ transform:translateY(3px); }#section-WBSECTION .acu-features{ display:flex; flex-wrap:wrap; align-items:center; gap:12px; margin:26px 0 0; color:#65451f; font-family:inherit; font-size:10px; letter-spacing:.5px; }#section-WBSECTION .acu-features span{ padding:5px 9px; border:1px solid #80532633; border-radius:30px; }#section-WBSECTION .acu-scene{ position:relative; flex:1 1 330px; min-width:0; max-width:100%; display:flex; align-items:center; justify-content:center; padding:36px 24px; min-height:340px; overflow:hidden; isolation:isolate; }#section-WBSECTION .acu-universe{ position:relative; width:100%; max-width:440px; aspect-ratio:1; isolation:isolate; }#section-WBSECTION .acu-space{ position:absolute; inset:0; overflow:hidden; pointer-events:none; z-index:0; }#section-WBSECTION .acu-nebula{ position:absolute; inset:-12%; z-index:0; pointer-events:none; background:radial-gradient(ellipse at 48% 50%,#e9ad6540 0%,#b56c3925 22%,#9d526022 40%,transparent 68%); animation:acuNebula 9s ease-in-out infinite; }#section-WBSECTION .acu-halo{ position:absolute; inset:20%; z-index:0; border-radius:50%; pointer-events:none; background:radial-gradient(circle,#ffe7a844 0%,#e6b86622 40%,transparent 72%); box-shadow:0 0 60px #dca95733; animation:acuNebula 7s ease-in-out infinite; }#section-WBSECTION .acu-logo-float{ position:absolute; top:25%; left:25%; width:50%; aspect-ratio:1; z-index:20; isolation:isolate; opacity:1; filter:none; mix-blend-mode:normal; transform-style:flat; animation:acuLogoFloat 7s ease-in-out infinite; }#section-WBSECTION .acu-logo-frame{ position:relative; display:flex; align-items:center; justify-content:center; width:100%; height:100%; padding:4%; border:2px solid #fff0bc; border-radius:50%; background:linear-gradient(145deg,#fff4c9 0%,#e8c77f 38%,#bc9146 70%,#f5d997 100%); box-shadow:0 5px 0 #9d7131,0 8px 0 #765022,0 15px 24px #16070e66,0 0 24px #f5d79733,inset 0 0 0 2px #fff4cf88; isolation:isolate; opacity:1; filter:none; mix-blend-mode:normal; }#section-WBSECTION .acu-logo-inner{ position:relative; display:flex; align-items:center; justify-content:center; width:100%; height:100%; padding:2%; border:1px solid #fff5d4; border-radius:50%; background:#c49a4c; overflow:hidden; isolation:isolate; opacity:1; filter:none; mix-blend-mode:normal; }#section-WBSECTION .acu-logo{ position:relative; display:flex; align-items:center; justify-content:center; width:100%; height:100%; border-radius:50%; overflow:hidden; isolation:isolate; z-index:30; background:#381b12; opacity:1; filter:none; mix-blend-mode:normal; }#section-WBSECTION .acu-logo img,#section-WBSECTION .acu-logo .wb-dynamic-logo{ position:relative !important; display:block !important; width:100% !important; height:100% !important; max-width:100% !important; max-height:100% !important; object-fit:contain !important; border-radius:50% !important; margin:0 !important; padding:0 !important; opacity:1 !important; filter:none !important; backdrop-filter:none !important; mix-blend-mode:normal !important; transform:none !important; animation:none !important; box-shadow:none !important; z-index:40; }#section-WBSECTION .acu-logo::before,#section-WBSECTION .acu-logo::after,#section-WBSECTION .acu-logo-inner::before,#section-WBSECTION .acu-logo-inner::after,#section-WBSECTION .acu-logo-frame::before,#section-WBSECTION .acu-logo-frame::after{ display:none !important; content:none !important; }#section-WBSECTION .acu-saturn{ position:absolute; top:8%; right:5%; width:29%; aspect-ratio:1; z-index:3; animation:acuSaturnFloat 9s ease-in-out infinite; }#section-WBSECTION .acu-saturn-body{ position:absolute; inset:8%; border-radius:50%; background:radial-gradient(circle at 29% 22%,#fff1c5 0%,#e7c181 20%,#b98a47 45%,#79502d 70%,#30141b 95%); box-shadow:inset -8px -12px 20px #260d1c66,0 0 24px #f5d79733; }#section-WBSECTION .acu-saturn-ring{ position:absolute; top:35%; left:-30%; width:160%; height:30%; border:5px double #e7c184; border-radius:50%; transform:rotate(-28deg); box-shadow:0 0 9px #f5d79744,inset 0 0 6px #f5d79733; }#section-WBSECTION .acu-jupiter{ position:absolute; bottom:11%; left:4%; width:25%; aspect-ratio:1; z-index:3; border-radius:50%; background:radial-gradient(circle at 28% 23%,#fff1c866,transparent 40%),linear-gradient(155deg,#e4c58d 0%,#a8733d 18%,#edc78d 26%,#9a5b32 39%,#e5b77c 48%,#be8c50 58%,#6c3829 76%,#32131b 100%); box-shadow:inset -12px -15px 25px #260d1c99,0 0 28px #d6a45c33; animation:acuJupiterFloat 11s ease-in-out infinite; }#section-WBSECTION .acu-moon{ position:absolute; top:13%; left:12%; width:15%; aspect-ratio:1; z-index:3; border-radius:50%; background:radial-gradient(circle at 26% 25%,#fff1c7,#d6b178 35%,#9b7148 60%,#3d1b24 90%); box-shadow:inset -5px -6px 12px #35131e55,0 0 16px #e8bc6544; animation:acuMoonFloat 8s ease-in-out infinite; }#section-WBSECTION .acu-small-planet{ position:absolute; bottom:13%; right:13%; width:11%; aspect-ratio:1; z-index:3; border-radius:50%; background:radial-gradient(circle at 27% 22%,#ffdda1,#b57642 40%,#6c332c 70%,#35131e); box-shadow:0 0 18px #f5d79722; animation:acuMoonFloat 10s ease-in-out infinite; }#section-WBSECTION .acu-light{ position:absolute; z-index:2; width:4px; height:4px; border-radius:50%; background:#fff7dd; box-shadow:0 0 8px 2px #f5d79788,0 0 20px #f5d797; animation:acuTwinkle 5s ease-in-out infinite; }#section-WBSECTION .acu-light-one{ top:25%; left:3%; }#section-WBSECTION .acu-light-two{ bottom:26%; right:2%; animation-delay:1.5s; }#section-WBSECTION .acu-light-three{ top:3%; left:48%; animation-delay:3s; }#section-WBSECTION .acu-shadow{ position:absolute; bottom:3%; left:28%; width:44%; height:18px; z-index:1; border-radius:50%; background:#10050b88; filter:blur(16px); animation:acuShadow 7s ease-in-out infinite; }#section-WBSECTION .acu-star{ position:absolute; width:2px; height:2px; border-radius:50%; background:#fff3d1; box-shadow:0 0 7px #f5d797; animation:acuTwinkle 4s ease-in-out infinite; }#section-WBSECTION .acu-s1{ top:7%; left:15%; animation-delay:.5s; }#section-WBSECTION .acu-s2{ top:14%; left:88%; animation-delay:1.2s; }#section-WBSECTION .acu-s3{ top:24%; left:42%; animation-delay:2s; }#section-WBSECTION .acu-s4{ top:39%; left:95%; animation-delay:2.8s; }#section-WBSECTION .acu-s5{ top:58%; left:11%; animation-delay:1s; }#section-WBSECTION .acu-s6{ top:78%; left:91%; animation-delay:3s; }#section-WBSECTION .acu-s7{ top:91%; left:23%; animation-delay:.8s; }#section-WBSECTION .acu-s8{ top:64%; left:83%; animation-delay:2.5s; }#section-WBSECTION .acu-s9{ top:4%; left:96%; animation-delay:1.8s; }#section-WBSECTION .acu-s10{ top:88%; left:57%; animation-delay:3.5s; }#section-WBSECTION .acu-s11{ top:47%; left:36%; animation-delay:.3s; }#section-WBSECTION .acu-s12{ top:95%; left:96%; animation-delay:2.2s; }#section-WBSECTION .acu-shoot{ position:absolute; width:95px; height:1px; border-radius:50%; background:linear-gradient(90deg,transparent,#f5d79755,#fff5d3); box-shadow:0 0 5px #f5d79755; opacity:0; animation:acuShooting 9s linear infinite; }#section-WBSECTION .acu-shoot-one{ top:8%; left:12%; }#section-WBSECTION .acu-shoot-two{ top:32%; left:36%; width:70px; animation-delay:3s; }#section-WBSECTION .acu-shoot-three{ top:54%; left:15%; width:55px; animation-delay:6s; }@keyframes acuReveal { from { opacity:0; transform:translateY(16px); } to { opacity:1; transform:translateY(0); } }@keyframes acuLogoFloat { 0%,100% { transform:translateY(0); } 50% { transform:translateY(-12px); } }@keyframes acuSaturnFloat { 0%,100% { transform:translateY(0) rotate(-5deg); } 50% { transform:translateY(-12px) rotate(5deg); } }@keyframes acuJupiterFloat { 0%,100% { transform:translate(0,0); } 50% { transform:translate(8px,-10px); } }@keyframes acuMoonFloat { 0%,100% { transform:translateY(0); } 50% { transform:translateY(-9px); } }@keyframes acuNebula { 0%,100% { opacity:.6; transform:scale(.96); } 50% { opacity:1; transform:scale(1.05); } }@keyframes acuTwinkle { 0%,100% { opacity:.2; transform:scale(.8); } 50% { opacity:.95; transform:scale(1.25); } }@keyframes acuShooting { 0%,70% { opacity:0; transform:translate(0,0) rotate(35deg); } 73% { opacity:.9; } 83% { opacity:0; transform:translate(180px,126px) rotate(35deg); } 100% { opacity:0; transform:translate(180px,126px) rotate(35deg); } }@keyframes acuShadow { 0%,100% { opacity:.65; transform:scale(1); } 50% { opacity:.35; transform:scale(.8); } }#section-WBSECTION .acu-hero{ position:relative !important; overflow:hidden !important; background:radial-gradient(ellipse at 78% 45%,#713a40 0%,#481923 38%,#280c17 75%,#190811 100%) !important; }#section-WBSECTION .acu-hero .acu-content{ position:relative !important; background:transparent !important; border:0 !important; border-radius:0 !important; box-shadow:none !important; overflow:visible !important; isolation:isolate; z-index:3; }#section-WBSECTION .acu-hero .acu-content::before{ content:""; position:absolute; top:-35%; bottom:-35%; left:-65%; right:0; border-radius:50%; background:radial-gradient(ellipse at 80% 35%,#ead29a 0%,#d9b975 38%,#b28a42 88%); border:2px solid #f7df9f; z-index:-1; pointer-events:none; }#section-WBSECTION .acu-hero .acu-scene{ background:transparent !important; }#section-WBSECTION .acu-content-inner{ position:relative; z-index:2; }#section-WBSECTION .acu-hero{display:grid!important;grid-template-columns:minmax(0,56%) minmax(0,44%);align-items:stretch;min-height:520px}#section-WBSECTION .acu-hero .acu-content{width:100%;padding:clamp(28px,4vw,60px);padding-right:clamp(50px,7vw,100px)}#section-WBSECTION .acu-hero .acu-content::before{top:-40%;bottom:-40%;left:-85%;right:-5%;border-radius:50%;border:2px solid #f7df9f}#section-WBSECTION .acu-hero .acu-scene{width:100%;min-width:0}#section-WBSECTION .acu-logo img{opacity:1!important;filter:none!important;mix-blend-mode:normal!important}#section-WBSECTION .acu-action a{color:#fff8e8!important;text-decoration:none!important}@container acuhero (max-width:759px){#section-WBSECTION .acu-hero{display:grid!important;grid-template-columns:minmax(0,1fr);min-height:0}#section-WBSECTION .acu-hero .acu-content{width:100%;padding:32px 20px 55px!important}#section-WBSECTION .acu-hero .acu-content::before{top:-100%;bottom:0;left:-30%;right:-30%;border-radius:50%}#section-WBSECTION .acu-content-inner{text-align:center}#section-WBSECTION .acu-brand{font-size:16px;margin-bottom:16px}#section-WBSECTION .acu-eyebrow{justify-content:center;font-size:9px;margin-bottom:18px}#section-WBSECTION .acu-heading{font-size:clamp(30px,8cqw,44px);line-height:1.12;margin-bottom:18px}#section-WBSECTION .acu-description{font-size:14px;line-height:1.75;margin:0 auto 22px}#section-WBSECTION .acu-features{justify-content:center;gap:8px;margin-top:22px}#section-WBSECTION .acu-hero .acu-scene{width:100%;min-height:0;padding:24px 18px 28px}#section-WBSECTION .acu-universe{width:90%;max-width:340px}#section-WBSECTION .acu-saturn-ring{border-width:3px}}@media(max-width:759px){#section-WBSECTION .acu-hero{display:grid!important;grid-template-columns:minmax(0,1fr);min-height:0}#section-WBSECTION .acu-hero .acu-content{width:100%;padding:32px 20px 55px!important}#section-WBSECTION .acu-hero .acu-content::before{top:-100%;bottom:0;left:-30%;right:-30%;border-radius:50%}#section-WBSECTION .acu-content-inner{text-align:center}#section-WBSECTION .acu-brand{font-size:16px;margin-bottom:16px}#section-WBSECTION .acu-eyebrow{justify-content:center;font-size:9px;margin-bottom:18px}#section-WBSECTION .acu-heading{font-size:clamp(30px,8cqw,44px);line-height:1.12;margin-bottom:18px}#section-WBSECTION .acu-description{font-size:14px;line-height:1.75;margin:0 auto 22px}#section-WBSECTION .acu-features{justify-content:center;gap:8px;margin-top:22px}#section-WBSECTION .acu-hero .acu-scene{width:100%;min-height:0;padding:24px 18px 28px}#section-WBSECTION .acu-universe{width:90%;max-width:340px}#section-WBSECTION .acu-saturn-ring{border-width:3px}}@media(prefers-reduced-motion:reduce){#section-WBSECTION .acu-content-inner,#section-WBSECTION .acu-logo-float,#section-WBSECTION .acu-saturn,#section-WBSECTION .acu-jupiter,#section-WBSECTION .acu-moon,#section-WBSECTION .acu-small-planet,#section-WBSECTION .acu-nebula,#section-WBSECTION .acu-halo,#section-WBSECTION .acu-star,#section-WBSECTION .acu-light,#section-WBSECTION .acu-shadow{animation:none}#section-WBSECTION .acu-shoot{display:none}#section-WBSECTION .acu-action{transition:none}}
#section-WBSECTION .acu-hero .acu-content::before{left:-100%;right:-4%;top:-45%;bottom:-45%;border-radius:50%}
@media(max-width:759px){#section-WBSECTION .acu-hero .acu-content{background:radial-gradient(ellipse at 80% 35%,#ead29a,#d9b975 38%,#b28a42 88%)!important;border-radius:0 0 50% 50% / 0 0 8% 8%!important;border-bottom:2px solid #f7df9f!important}#section-WBSECTION .acu-hero .acu-content::before{display:none}}
@container acuhero (max-width:759px){#section-WBSECTION .acu-hero .acu-content{background:radial-gradient(ellipse at 80% 35%,#ead29a,#d9b975 38%,#b28a42 88%)!important;border-radius:0 0 50% 50% / 0 0 8% 8%!important;border-bottom:2px solid #f7df9f!important}#section-WBSECTION .acu-hero .acu-content::before{display:none}}

WB_CELESTIAL_CSS;
        return str_replace('WBSECTION', $id, $css);
    }
    return wbSanitizeCss((string) ($sec['custom']['css'] ?? ''), $id);
}

function wbRenderPublicWebsite(PDO $db, string $assetBaseUrl = ''): array
{
    $base = rtrim($assetBaseUrl, '/');
    $live = wbFetchLiveData($db);

    $stmt = $db->query("
        SELECT s.*, a.file_name AS asset_path
        FROM website_sections s
        LEFT JOIN website_assets a ON a.id = s.asset_id
        WHERE s.status = 1
        ORDER BY s.sort_order ASC, s.created_at ASC, s.id ASC
    ");

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $htmlParts = [];
    $cssParts = [];

    foreach ($rows as $row) {
        $sec = wbRowToSection($row);
        $c = $sec['content'];
        $d = $sec['design'];
        $r = $sec['responsive'];

        $bg = wbColor($d['background'] ?? '', '#ffffff');
        $fg = wbColor($d['textColor'] ?? '', '#292524');
        $accent = wbColor($d['accentColor'] ?? '', '#c69a48');
        $font = wbChoice($d['fontFamily'] ?? '', ['Arial', 'Georgia', 'Verdana', 'system-ui'], 'Arial');
        $align = wbChoice($d['align'] ?? '', ['left', 'center', 'right'], 'left');
        $anim = wbChoice($d['animation'] ?? '', ['none', 'fade', 'rise'], 'none');
        $size = wbNumber($d['fontSize'] ?? null, 12, 72, 24);
        $pad = wbNumber($d['padding'] ?? null, 0, 120, 20);
        $radius = wbNumber($d['radius'] ?? null, 0, 50, 0);
        $logo = wbNumber($d['logoSize'] ?? null, 20, 150, 44);
        $mSize = wbNumber($r['mobileFontSize'] ?? null, 12, 48, 18);
        $mPad = wbNumber($r['mobilePadding'] ?? null, 0, 60, 12);

        $imgSrc = !empty($row['asset_path'])
            ? ($base !== '' ? $base . '/' . ltrim($row['asset_path'], '/') : '/' . ltrim($row['asset_path'], '/'))
            : '';

        if ($imgSrc === '' && $sec['type'] === 'header' && !empty($live['admin_settings']['logo_image'])) {
            $logoPath = ltrim((string) $live['admin_settings']['logo_image'], '/');
            $imgSrc = $base !== '' ? $base . '/' . $logoPath : '/' . $logoPath;
        }

        $imageHtml = $imgSrc !== ''
            ? '<img class="section-image" src="' . wbEsc($imgSrc) . '" alt="' . wbEsc($sec['title']) . '" loading="lazy">'
            : '';

        $btnUrl = wbUrl($c['buttonUrl'] ?? '');
        $btnText = (string) ($c['buttonText'] ?? '');
        $actionHtml = $btnText !== ''
            ? '<a href="' . wbEsc($btnUrl !== '' ? $btnUrl : '#') . '" class="action' . (!empty($r['hideMobileButton']) ? ' hide-mobile' : '') . '">' . wbEsc($btnText) . '</a>'
            : '';

        $dataSource = wbChoice($c['dataSource'] ?? '', wbDataSources(), 'none');
        $itemLimit = wbNumber($c['itemLimit'] ?? null, 1, 24, 6);

        $bodyHtml = '';
        if ($dataSource === 'astro_domains') {
            $items = array_slice($live['astro_domains'], 0, $itemLimit);
            $cards = [];
            $curr = wbEsc($live['admin_settings']['currency'] ?? '₹');
            foreach ($items as $dom) {
                $domImg = !empty($dom['main_image'])
                    ? ($base !== '' ? $base . '/' . ltrim((string) $dom['main_image'], '/') : '/' . ltrim((string) $dom['main_image'], '/'))
                    : '';
                $priceLabel = !empty($dom['is_free'])
                    ? 'Free'
                    : $curr . number_format((float) ($dom['actual_price'] ?? 0), 0);
                $cards[] = '<article class="wb-db-card">'
                    . ($domImg !== '' ? '<img src="' . wbEsc($domImg) . '" alt="' . wbEsc($dom['name']) . '" loading="lazy">' : '')
                    . '<h3>' . wbEsc($dom['name']) . '</h3>'
                    . (!empty($dom['short_description']) ? '<p>' . wbEsc($dom['short_description']) . '</p>' : '')
                    . '<div class="wb-db-meta"><span>' . $priceLabel . '</span>'
                    . '<a href="/domain/' . wbEsc($dom['slug']) . '">Explore &rarr;</a></div>'
                    . '</article>';
            }
            $bodyHtml = '<div class="card-grid wb-db-grid">' . implode('', $cards) . '</div>';
        } elseif ($dataSource === 'admin_settings' && !empty($live['admin_settings'])) {
            $st = $live['admin_settings'];
            $lines = array_filter([
                !empty($st['header_top_content']) ? '<p>' . wbEsc($st['header_top_content']) . '</p>' : '',
                !empty($st['mobile_number']) ? '<p><strong>Phone:</strong> ' . wbEsc($st['mobile_number']) . '</p>' : '',
                !empty($st['email_address']) ? '<p><strong>Email:</strong> ' . wbEsc($st['email_address']) . '</p>' : '',
                !empty($st['address']) ? '<p><strong>Address:</strong> ' . wbEsc($st['address']) . '</p>' : '',
            ]);
            $bodyHtml = '<div class="' . ($sec['layout'] === 'cards' ? 'card-grid' : '') . '">' . implode('', $lines) . '</div>';
        } else {
            $lines = array_filter(explode("\n", (string) ($c['body'] ?? '')), static fn(string $v): bool => trim($v) !== '');
            $paras = array_map(static fn(string $v): string => '<p>' . wbEsc($v) . '</p>', $lines);
            $bodyHtml = '<div class="' . ($sec['layout'] === 'cards' ? 'card-grid' : '') . '">' . implode('', $paras) . '</div>';
        }

        $headingVal = (string) ($c['heading'] ?? '');
        if ($headingVal === '' && $dataSource === 'admin_settings' && !empty($live['admin_settings']['site_name'])) {
            $headingVal = (string) $live['admin_settings']['site_name'];
        }

        $customSafe = wbResolvePublicTokens(wbSanitizeHtml((string) ($sec['custom']['html'] ?? '')), $live['admin_settings'], $base);

        if ($sec['type'] === 'header') {
            $inner = '<div class="site-header"><div class="brand">' . $imageHtml
                . '<div><div class="heading">' . wbEsc($headingVal) . '</div><small>' . wbEsc($c['subtitle'] ?? '') . '</small></div></div>'
                . '<div class="header-actions">' . $actionHtml
                . (!empty($c['menu']) ? '<details><summary aria-label="Open menu">&#9776;</summary><div class="menu-content">' . $customSafe . '</div></details>' : '')
                . '</div></div>';
        } elseif ($sec['type'] === 'custom') {
            $inner = $imageHtml . $customSafe . $bodyHtml;
        } else {
            $copy = '<div class="section-copy">'
                . (!empty($c['subtitle']) ? '<small>' . wbEsc($c['subtitle']) . '</small>' : '')
                . ($headingVal !== '' ? '<h2 class="heading">' . wbEsc($headingVal) . '</h2>' : '')
                . $bodyHtml
                . $customSafe
                . $actionHtml
                . '</div>';

            $split = $sec['layout'] === 'split';
            $imageFirst = !$split || ($c['imageSide'] ?? 'right') === 'left';
            $inner = '<div class="section-layout ' . wbEsc($sec['layout']) . '">'
                . ($imageFirst ? $imageHtml . $copy : $copy . $imageHtml)
                . '</div>';
        }

        $htmlParts[] = '<section id="section-' . wbEsc($sec['id']) . '" class="' . wbEsc($anim) . '" '
            . 'style="--bg:' . $bg . ';--fg:' . $fg . ';--accent:' . $accent . ';--size:' . $size . 'px;--mobile-size:' . $mSize . 'px;--pad:' . $pad . 'px;--mobile-pad:' . $mPad . 'px;--logo-size:' . $logo . 'px;--radius:' . $radius . 'px;font-family:' . $font . ';text-align:' . $align . ';">'
            . $inner
            . '</section>';

        $cssSafe = wbPublicSectionCss($sec);
        if ($cssSafe !== '') {
            $cssParts[] = $cssSafe;
        }
    }

    return [
        'html' => implode("\n", $htmlParts),
        'css' => implode("\n", $cssParts)
    ];
}
