<?php
function atH($v):string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function getAddonTools():array{global $db;static $rows=null;return $rows ??= $db->query("SELECT id,name,slug,short_description,main_image,icon_type,icon_value,is_free,actual_price FROM addon_tools WHERE status=1 AND is_free=1 AND (publish_status='published' OR (publish_status='scheduled' AND publish_from<=NOW() AND publish_to>NOW())) ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);}
function atIcon(array $t):string{$v=(string)($t['icon_value']??'');switch($t['icon_type']??'none'){case 'bootstrap':if(preg_match('/^bi-[a-z0-9-]+$/D',$v))return '<i aria-hidden="true" class="bi '.atH($v).'"></i>';break;case 'unicode':if(preg_match('/^[a-fA-F0-9]{4}$/D',$v)&&hexdec($v)>=0xe000&&hexdec($v)<=0xf8ff)return '<i class="bi" aria-hidden="true">&#x'.$v.';</i>';break;case 'svg':if(strlen($v)<=65535)return '<img class="at-icon" alt="" src="data:image/svg+xml;base64,'.base64_encode($v).'">';break;case 'url':if(filter_var($v,FILTER_VALIDATE_URL)&&parse_url($v,PHP_URL_SCHEME)==='https'&&preg_match('/\.svg$/i',parse_url($v,PHP_URL_PATH)??''))return '<img class="at-icon" alt="" referrerpolicy="no-referrer" src="'.atH($v).'">';}return '';}
function atLink(array $t):string{return rtrim(SITE_URL,'/').'/adds-on/'.rawurlencode($t['slug']);}
function atImage(array $t):string {
    $path = $t['main_image'] ?? '';
    if (!is_string($path) || !preg_match('~^[a-zA-Z0-9_./-]+$~D',$path) || str_contains($path,'..') || !preg_match('~\.(?:png|jpe?g|webp|gif)$~iD',$path)) return '';
    return '<img class="at-tool-image" loading="lazy" decoding="async" alt="" src="'.atH(rtrim(ADMIN_URL,'/').'/'.ltrim($path,'/')).'">';
}
function getAddonToolHtml(array $t):string {
    $image=atImage($t); $icon=atIcon($t);
    $media=$image ?: $icon;
    $price=(int)($t['is_free']??0)===1?'Free':'₹'.rtrim(rtrim(number_format((float)($t['actual_price']??0),2,'.',','),'0'),'.');
    return '<a class="at-card utm_tracking" data-utm-action="addon_card_click" href="'.atH(atLink($t)).'">'.($media?'<div class="at-media'.($image?' has-image':'').'">'.$media.'</div>':'').'<div class="at-body"><div class="at-title-row"><strong>'.atH($t['name']).'</strong><small class="at-price">'.atH($price).'</small></div><span>'.atH($t['short_description']??'').'</span><div class="at-cta"><span>Explore Tool</span><span aria-hidden="true">→</span></div></div></a>';
}
function getAddonToolsList(array $tools):string {
    $out='<div class="at-list">';foreach($tools as $t)$out.='<a class="utm_tracking" data-utm-action="addon_list_click" href="'.atH(atLink($t)).'">'.(atIcon($t) ?: '<span class="at-fallback" aria-hidden="true">✧</span>').'<span>'.atH($t['name']).'</span></a>';return $out.'</div>';
}
function addonToolStyles():void{static $done=false;if($done)return;$done=true;echo '<style>
.at-directory-section{padding:24px 0;margin:0;min-height:0;height:auto}.at-directory-section h2{margin:0 0 14px;font-size:clamp(20px,2.5vw,26px);color:var(--aa-heading,inherit)}.at-grid,.at-list{display:grid;gap:18px;grid-template-columns:repeat(4,minmax(0,1fr))}.at-list{grid-template-columns:repeat(5,minmax(0,1fr));gap:12px 24px}.at-card,.at-list a{color:inherit;text-decoration:none;min-width:0;overflow-wrap:anywhere}.at-card{display:flex;flex-direction:column;border:1px solid var(--aa-border,#decba6);background:var(--aa-surface,#fffdf8);color:var(--aa-paragraph,#54290f);border-radius:18px;overflow:hidden;transition:transform .35s,box-shadow .35s}.at-media{margin:12px 12px 0;display:grid;place-items:center;min-height:80px;border-radius:12px;overflow:hidden;background:var(--aa-background,#faf6ed);color:var(--aa-primary,#50151f);font-size:48px}.at-media.has-image{aspect-ratio:16/9}.at-media .at-tool-image{width:100%;height:100%;object-fit:contain;transition:transform .5s}.at-media .at-icon{width:52px;height:52px;object-fit:contain}.at-body{padding:16px;display:flex;flex-direction:column;gap:12px;flex:1}.at-title-row{display:flex;align-items:flex-start;justify-content:space-between;gap:8px;color:var(--aa-heading,#351808)}.at-price{flex:none;background:var(--aa-secondary,#e9b65c);color:var(--aa-heading,#351808);border-radius:999px;padding:4px 9px;font-weight:700}.at-cta{margin-top:auto;background:var(--aa-primary,#50151f);color:var(--aa-button-text,#fff);padding:12px;text-align:center;border-radius:10px;font-weight:600}.at-list a{display:flex;align-items:center;gap:8px}.at-list .at-icon,.at-list .at-tool-image{width:24px;height:24px;object-fit:contain;flex:none}.at-list a:hover{text-decoration:underline}@media(hover:hover) and (prefers-reduced-motion:no-preference){.at-card:hover{transform:perspective(900px) translateY(-4px) rotateX(1deg);box-shadow:0 12px 28px #0002}.at-card:hover .at-tool-image{transform:scale(1.04)}}@media(max-width:1000px){.at-grid,.at-list{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:760px){.at-grid{grid-template-columns:minmax(0,1fr)}.at-list{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(prefers-reduced-motion:reduce){.at-card,.at-tool-image{transition:none!important;transform:none!important}}
.at-directory-section{padding:18px 0 8px}.at-directory-section:last-child{padding-bottom:0}.at-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.at-card .at-cta{display:flex;align-items:center;justify-content:space-between;gap:10px;min-height:52px;padding:12px 14px;border:1px solid var(--aa-button-border,#651f2c);border-radius:11px;background:var(--aa-button-bg,linear-gradient(135deg,#651f2c,#351018));color:var(--aa-button-text,#f8e6bc);font-family:var(--aa-button-font,inherit);font-weight:var(--aa-button-weight,700);font-size:13px;box-shadow:0 3px 0 var(--aa-button-shadow,#240b11);text-align:left}.at-list{grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:8px}.at-list a{padding:8px 10px;border:1px solid var(--aa-border,#decba6);border-radius:10px;background:var(--aa-surface,#fffdf8);min-height:44px}.at-list .at-fallback,.at-list .bi{display:grid;place-items:center;width:24px;height:24px;flex:none;color:var(--aa-primary,#50151f)}.at-list a:focus-visible,.at-card:focus-visible{outline:2px solid var(--aa-primary,#50151f);outline-offset:3px}.at-related{width:min(900px,calc(100% - 32px));margin:0 auto 20px}.at-related h2{font-size:22px;margin:0 0 12px}.at-list .at-tool-image{border-radius:4px}@media(max-width:760px){.at-grid{grid-template-columns:1fr}.at-list{grid-template-columns:1fr}}
.at-list{display:flex;flex-wrap:wrap;align-items:center;justify-content:flex-start;gap:8px}.at-list a{display:inline-flex;width:fit-content;max-width:100%;flex:0 1 auto;box-sizing:border-box;margin:0}.at-list a span{min-width:0;overflow-wrap:anywhere}
.at-grid{grid-template-columns:repeat(auto-fill,minmax(min(100%,220px),1fr));gap:12px;align-items:stretch}
.at-card{max-width:300px;width:100%;border-radius:14px;box-sizing:border-box}
.at-media{margin:8px 8px 0;min-height:48px;font-size:28px;border-radius:9px}
.at-media.has-image{aspect-ratio:16/9;max-height:120px}
.at-media .at-tool-image{object-fit:contain}
.at-media .at-icon{width:32px;height:32px}
.at-body{padding:11px;gap:8px;font-size:13px;line-height:1.5}
.at-title-row strong{font-size:14px;line-height:1.4}
.at-price{font-size:11px;padding:3px 7px}
.at-card .at-cta{min-height:40px;padding:8px 10px;font-size:12px;border-radius:8px}
.at-list .at-icon{width:20px;height:20px}
.at-list a{font-size:13px;min-height:38px;padding:6px 10px}
@media(min-width:1100px){.at-grid{grid-template-columns:repeat(4,minmax(0,1fr))}}
@media(min-width:480px) and (max-width:1099px){.at-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:479px){.at-grid{grid-template-columns:minmax(0,1fr)}}
</style>'; }
function renderRelatedAddonTools(string $exclude = ""):void {
    $tools = array_values(array_filter(getAddonTools(), static fn(array $t):bool => $t['slug'] !== $exclude));
    if (!$tools) return;
    echo '<section class="at-related" aria-label="More astrology tools"><h2>Explore More Astrology Tools</h2>'.getAddonToolsList($tools).'</section>';
}

