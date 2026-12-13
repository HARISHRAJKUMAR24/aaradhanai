<?php
require_once __DIR__ . '/astro-domains.php';
require_once __DIR__ . '/addon-tools.php';

function aaCompactInterconnectStyles(): void {
    astroDomainStyles();
    echo '<style>
    .aa-related-compact{box-sizing:border-box;width:min(1012px,calc(100% - 32px));margin:16px auto 24px;padding:0;min-height:0}
    .aa-related-compact h2{font-size:clamp(19px,2.4vw,23px);line-height:1.3;margin:0 0 10px;color:var(--aa-heading,#42230f)}
    .aa-related-compact p{margin:0 0 12px;overflow-wrap:anywhere}
    .aa-related-compact .aa-related-group+.aa-related-group{margin-top:18px}
    .aa-related-compact .aa-related-links{display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:flex-start}
    .aa-related-compact .aa-related-links a{display:inline-flex;flex:0 1 auto;width:auto;max-width:100%;min-width:0;box-sizing:border-box;align-items:center;gap:9px;padding:9px 13px;min-height:44px;border:1px solid var(--aa-border,#decba6);border-radius:10px;background:var(--aa-surface,#fffdf8);color:var(--aa-paragraph,#42230f);text-decoration:none;font-size:14px;line-height:1.45}
    .aa-related-compact .aa-related-links a span:nth-child(2){min-width:0;overflow-wrap:anywhere}
    .aa-related-compact .aa-related-links a span:first-child,.aa-related-compact .aa-related-links a span:last-child{flex:none;color:var(--aa-primary,#50151f)}
    .aa-related-compact .aa-related-links a:hover{border-color:var(--aa-primary,#50151f)}
    .aa-related-compact a:focus-visible{outline:2px solid var(--aa-primary,#50151f);outline-offset:2px}
    .aa-related-compact .aa-related-predictions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;justify-content:start}
    .aa-related-compact .aa-related-predictions .aa-astro-card{min-width:0;width:100%;max-width:none;margin:0}
    @media(max-width:600px){.aa-related-compact .aa-related-predictions{grid-template-columns:minmax(0,1fr)}}
    .aa-related-compact .aa-related-links .at-icon{width:20px;height:20px;object-fit:contain;flex:none}
    .aa-related-compact .aa-related-links .bi{flex:none;color:var(--aa-primary,#50151f)}
    @media print{.aa-related-compact{display:none!important}}
    </style>';
}
function aaCompactSelected(array $rows, $ids, int $exclude): array {
    if (!is_array($ids)) return [];
    $map=[]; foreach ($rows as $row) $map[(int)$row['id']]=$row;
    $out=[]; foreach (array_slice($ids,0,100) as $id) {
        if (is_string($id) && ctype_digit($id)) $id=(int)$id;
        if (!is_int($id) || $id<=0 || $id===$exclude || !isset($map[$id])) continue;
        $out[$id]=$map[$id];
    }
    return array_values($out);
}
function aaCompactInterconnect(array $config, int $domainId=0, int $toolId=0): void {
    try {
        $domains=aaCompactSelected(getAstroDomains('available'),$config['domain_ids']??[], $domainId);
        $tools=aaCompactSelected(getAddonTools(),$config['tool_ids']??[], $toolId);
        if (!$domains && !$tools) return;
        echo '<section class="aa-related-compact noprint" aria-label="Related astrology services">';
        $heading=trim(is_string($config['heading']??null)?$config['heading']:'');
        $sub=trim(is_string($config['subheading']??null)?$config['subheading']:'');
        $firstGroup = true;
        foreach ([[$domains,'Explore More Predictions',false],[$tools,'Explore More Astrology Tools',true]] as [$rows,$title,$isTool]) {
            if (!$rows) continue;
            if ($firstGroup && $heading !== '') $title = $heading;
            echo '<div class="aa-related-group"><h2>'.atH($title).'</h2>';
            if ($firstGroup && $sub !== '') echo '<p>'.atH($sub).'</p>';
            $firstGroup = false;
            echo '<div class="'.($isTool?'aa-related-links':'aa-astro-grid aa-related-predictions').'">';
            foreach ($rows as $row) {
                if (!$isTool) { echo getAstroDomainHtml($row); continue; }
                $url=atLink($row);
                echo '<a class="utm_tracking" data-utm-action="'.($isTool?'addon_list_click':'astro_card_click').'" href="'.atH($url).'">'.(atIcon($row) ?: '<span aria-hidden="true">✧</span>').'<span>'.atH($row['name']).'</span><span aria-hidden="true">→</span></a>';
            }
            echo '</div></div>';
        }
        echo '</section>';
    } catch (Throwable $e) { error_log('Related services unavailable: '.get_class($e)); }
}
function aaCompactDomainInterconnect(int $id): void {
    global $db;
    try {
        $q=$db->prepare('SELECT config_json FROM astro_domain_interconnect WHERE domain_id=?');
        $q->execute([$id]);
        $config=json_decode((string)$q->fetchColumn(),true);
        if (is_array($config)) aaCompactInterconnect($config,$id);
    } catch (Throwable $e) { error_log('Domain interconnect unavailable: '.get_class($e)); }
}
