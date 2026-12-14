<?php
function calH($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function calText($v, $max)
{
    if (!is_string($v) || strlen($v) > $max) throw new InvalidArgumentException('Invalid text or length.');
    return trim($v);
}
function calChoice($v, $a)
{
    if (!in_array($v, $a, true)) throw new InvalidArgumentException('Invalid option.');
    return $v;
}
function calNum($v, $min, $max)
{
    if (!is_int($v) || $v < $min || $v > $max) throw new InvalidArgumentException('Invalid size.');
    return $v;
}
function calColor($v)
{
    if (!is_string($v) || !preg_match('/^#[0-9a-f]{6}$/iD', $v)) throw new InvalidArgumentException('Invalid color.');
    return $v;
}
function calDefaults()
{
    $fields = [];
    foreach (['tamil_date' => 'தமிழ் தேதி', 'tithi' => 'திதி', 'nakshatra' => 'நட்சத்திரம்', 'nalla_neram' => 'நல்ல நேரம்', 'rahu' => 'ராகு காலம்', 'yamagandam' => 'எமகண்டம்', 'kuligai' => 'குளிகை', 'sunrise' => 'சூரிய உதயம்', 'sunset' => 'சூரிய அஸ்தமனம்', 'festival' => 'விசேஷம்', 'rasi_palan' => 'ராசி பலன்'] as $k => $l) $fields[] = ['key' => $k, 'label' => $l, 'span' => 1, 'size' => 15, 'bg' => '#fff7df', 'color' => '#541d20', 'align' => 'left', 'visible' => true];
    return ['name' => 'Daily Tamil Calendar', 'location' => 'Coimbatore', 'latitude'=>11.0168, 'longitude'=>76.9558, 'language' => 'ta', 'hint' => '', 'provider' => '', 'base_url' => '', 'model' => '', 'system_prompt' => 'Format verified Panchangam facts supplied in input. Return null for any unavailable fact. Never estimate or invent timings.', 'design' => ['bg' => '#fff9e8', 'gradient' => '#f5dca0', 'color' => '#8c2027', 'border' => '#d6ae62', 'radius' => 14, 'padding' => 14, 'gap' => 8, 'columns' => 3, 'dateSize' => 62, 'font' => 'system', 'effect' => 'paper', 'dateStyle' => 'rainbow'], 'fields' => $fields];
}
function calValidate($c)
{
    if (!is_array($c)) throw new InvalidArgumentException('Invalid configuration.');
    $o = [];
    foreach (['name' => 200, 'location' => 200, 'hint' => 150, 'provider' => 50, 'base_url' => 2048, 'model' => 200, 'system_prompt' => 24000] as $k => $m) $o[$k] = calText($c[$k] ?? null, $m);
    if (!$o['name'] || !$o['location']) throw new InvalidArgumentException('Name and location required.');
    foreach (['latitude'=>[8,14,11.0168],'longitude'=>[76,81,76.9558]] as $k=>[$min,$max,$default]) { $v=$c[$k]??$default; if (!is_numeric($v)||!is_finite((float)$v)||$v<$min||$v>$max) throw new InvalidArgumentException('Enter valid Tamil Nadu coordinates.'); $o[$k]=(float)$v; }
    $o['use_ai'] = ($c['use_ai'] ?? false) === true;
    $o['language'] = calChoice($c['language'] ?? null, ['ta', 'en', 'ml', 'te', 'kn', 'hi']);
    $d = $c['design'] ?? [];
    foreach (['bg', 'gradient', 'color', 'border'] as $k) $o['design'][$k] = calColor($d[$k] ?? null);
    foreach (['radius' => [0, 40], 'padding' => [4, 40], 'gap' => [0, 24], 'columns' => [1, 4], 'dateSize' => [24, 100]] as $k => [$a, $b]) $o['design'][$k] = calNum($d[$k] ?? null, $a, $b);
    foreach (['font' => ['system', 'serif', 'sans'], 'effect' => ['flat', 'paper', '3d'], 'dateStyle' => ['solid', 'rainbow']] as $k => $a) $o['design'][$k] = calChoice($d[$k] ?? null, $a);
    $o['design']['layout']=calChoice($d['layout']??'traditional',['traditional','grid','poster','print']);
    $fs = $c['fields'] ?? null;
    if (!is_array($fs) || count($fs) > 60 || !count($fs)) throw new InvalidArgumentException('Use 1–60 fields.');
    $seen = [];
    foreach ($fs as $f) {
        $k = calText($f['key'] ?? null, 60);
        if (!preg_match('/^[a-z][a-z0-9_]*$/D', $k) || isset($seen[$k]) || in_array($k, ['constructor', 'prototype'], true)) throw new InvalidArgumentException('Field keys must be unique lowercase identifiers.');
        $seen[$k] = true;
        $o['fields'][] = ['key' => $k, 'label' => calText($f['label'] ?? null, 200), 'span' => calNum($f['span'] ?? null, 1, 4), 'size' => calNum($f['size'] ?? null, 10, 48), 'bg' => calColor($f['bg'] ?? null), 'color' => calColor($f['color'] ?? null), 'align' => calChoice($f['align'] ?? null, ['left', 'center', 'right']), 'visible' => ($f['visible'] ?? false) === true];
    }
    return $o;
}
function calLoad($db)
{
    $r = $db->query('SELECT config_json,api_key_encrypted FROM calendar_builder WHERE id=1')->fetch(PDO::FETCH_ASSOC);
    return $r ?: ['config_json' => json_encode(calDefaults()), 'api_key_encrypted' => ''];
}
function calDataKey(array $c): string {
    return hash('sha256', json_encode([$c['location'],$c['language'],sprintf('%.6F',$c['latitude']),sprintf('%.6F',$c['longitude'])], JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
}
function calDataLoad(PDO $db, array $c, string $date): ?array {
    $q=$db->prepare('SELECT result_json FROM calendar_data WHERE calendar_date=? AND context_key=?');
    $q->execute([$date,calDataKey($c)]);
    $v=$q->fetchColumn();
    return $v===false ? null : json_decode($v,true,32,JSON_THROW_ON_ERROR);
}
function calDataSave(PDO $db, array $c, array $run): void {
    $q=$db->prepare('INSERT INTO calendar_data(calendar_date,context_key,location,language,latitude,longitude,result_json) VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE result_json=VALUES(result_json),updated_at=CURRENT_TIMESTAMP');
    $q->execute([$run['date'],calDataKey($c),$c['location'],$c['language'],$c['latitude'],$c['longitude'],json_encode($run,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
}
function calRunGemini($c, $key, $date, $facts) {
    if (!function_exists('curl_init')) throw new InvalidArgumentException('Enable PHP cURL.');
    if (strtolower($c['provider']) !== 'gemini' || $c['base_url'] !== 'https://generativelanguage.googleapis.com/v1beta') throw new InvalidArgumentException('Run currently supports Gemini only.');
    if (!preg_match('/^(?:models\/)?[A-Za-z0-9._-]+$/D', $c['model'])) throw new InvalidArgumentException('Invalid Gemini model.');
    $model = preg_replace('~^models/~', '', $c['model']);
    $fields = array_filter(array_column($c['fields'], 'label', 'key'),fn($k)=>$k==='daily_quote'||in_array($k,['rasi_mesham','rasi_rishabam','rasi_mithunam','rasi_kadagam','rasi_simmam','rasi_kanni','rasi_thulam','rasi_viruchigam','rasi_dhanusu','rasi_magaram','rasi_kumbam','rasi_meenam'],true),ARRAY_FILTER_USE_KEY);
    $fields['daily_quote'] = $fields['daily_quote'] ?? 'Daily thought';
    $payload = ['systemInstruction'=>['parts'=>[['text'=>$c['system_prompt']."\nReturn one JSON object with the requested keys and string or null values. Do not invent factual Panchangam timings; use null if unknown. No HTML. Generate daily_quote as a fresh original short motivational sentence (4–8 words) in the requested language for the selected date. Do not reuse the local fallback sentence or previous quote. Use the supplied variation seed and theme. Follow the supplied randomly selected theme. Themes include happiness, overcoming sadness, resilience, courage, effort, success, failure and recovery, love, peace, gratitude, friendship, hope, wisdom and everyday life. Write natural Tamil when language is ta. Comfort without promising outcomes. Avoid repetitive metaphors and repeated wording. Always return a nonempty daily_quote when requested; it is creative content, not a factual Panchangam field. Each rasi value must be a single short word."]]], 'contents'=>[['parts'=>[['text'=>json_encode(['date'=>$date,'location'=>$c['location'],'language'=>$c['language'],'timezone'=>'Asia/Kolkata','fields'=>$fields,'calculated_context'=>$facts,'variation_seed'=>bin2hex(random_bytes(8)), 'quote_theme'=>['kindness','peace','gratitude','joy','wisdom','relationships','hope','nature','honesty','patience','resilience after sadness','courage','effort','learning from failure','self confidence','friendship','acceptance','happiness','new beginnings','success'][random_int(0,19)]], JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]]]], 'generationConfig'=>['responseMimeType'=>'application/json','maxOutputTokens'=>8192]];
    for ($attempt=0;$attempt<3;$attempt++) {
    $ch = curl_init($c['base_url'].'/models/'.rawurlencode($model).':generateContent');
    $body = '';
    curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($payload,JSON_THROW_ON_ERROR),CURLOPT_HTTPHEADER=>['Content-Type: application/json','x-goog-api-key: '.$key],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>18,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>function($ch,$chunk) use (&$body){if(strlen($body)+strlen($chunk)>500000)return 0;$body.=$chunk;return strlen($chunk);}]);
    $ok=curl_exec($ch); $code=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
    if ($ok && $code===200) break;
    if (!in_array($code,[502,503,504],true) || $attempt===2) break;
    sleep(2 ** ($attempt+1));
    }
    if (!$ok || $code!==200) throw new InvalidArgumentException('Gemini request failed (HTTP '.$code.'). Check key, model, quota and connectivity.');
    $response=json_decode($body,true,32,JSON_THROW_ON_ERROR);
    $text=''; foreach($response['candidates'][0]['content']['parts']??[] as $part) if(empty($part['thought'])) $text.=$part['text']??'';
    $values=json_decode($text,true,32,JSON_THROW_ON_ERROR);
    if(!is_array($values) || !array_intersect_key($values,$fields)) throw new InvalidArgumentException('Gemini did not return the requested fields.');
    $out=[]; foreach($fields as $k=>$label){$v=$values[$k]??null; $out[$k]=is_string($v)?calText($v,4000):null; if($k!=='daily_quote' && (!is_string($v)||!preg_match('/^[\p{L}\p{M}]{1,30}$/uD',trim($v)))) unset($out[$k]);}
    return $out;
}


// Browser observations are range-checked, not independently authenticated.
function calFacts(array $c,string $date,$raw): array {
    if (!is_array($raw)||($raw['date']??null)!==$date) throw new InvalidArgumentException('Missing astronomy observations. Reload and run again.');
    foreach(['latitude','longitude','sun','moon','sunrise','sunset','month','day'] as $k) {
        if (!isset($raw[$k])||!(is_int($raw[$k])||is_float($raw[$k]))||!is_finite((float)$raw[$k])) throw new InvalidArgumentException('Invalid astronomy observation: '.$k);
    }
    $tz=new DateTimeZone('Asia/Kolkata'); $dt=new DateTimeImmutable($date,$tz); $start=$dt->getTimestamp();
    $a=$raw['sunrise']; $b=$raw['sunset'];
    if(abs($raw['latitude']-$c['latitude'])>0.000001||abs($raw['longitude']-$c['longitude'])>0.000001||$raw['sun']<0||$raw['sun']>=360||$raw['moon']<0||$raw['moon']>=360||$a<$start+4*3600||$a>$start+9*3600||$b<$start+16*3600||$b>$start+20*3600||$b-$a<10*3600||$b-$a>15*3600||!is_int($raw['month'])||$raw['month']<0||$raw['month']>11||!is_int($raw['day'])||$raw['day']<1||$raw['day']>33) throw new InvalidArgumentException('Astronomy observations outside expected range.');
    $norm=fn($v)=>fmod($v+360,360); $diff=$norm($raw['moon']-$raw['sun']); $k=(int)floor($diff/6);
    $fmt=fn($t)=>(new DateTimeImmutable('@'.(int)(round($t/60)*60)))->setTimezone($tz)->format('h:i A');
    $w=(int)$dt->format('N')-1; $seg=($b-$a)/8;
    $range=fn($i)=>$fmt($a+$seg*$i).' – '.$fmt($a+$seg*($i+1));
    $x=['tithi'=>(int)floor($diff/12),'nakshatra'=>(int)floor($raw['moon']/(360/27)),'yoga'=>(int)floor($norm($raw['moon']+$raw['sun'])/(360/27)),'karana'=>$k===0?0:($k>=57?8+$k-57:1+($k-1)%7),'month'=>$raw['month'],'day'=>$raw['day'],'sunrise'=>$fmt($a),'sunset'=>$fmt($b),'rahu'=>$range([1,6,4,5,3,2,7][$w]),'yamagandam'=>$range([3,2,1,0,6,5,4][$w]),'kuligai'=>$range([5,4,3,2,1,0,6][$w])];
    $ta=$c['language']==='ta'; if (!$ta && $c['language']!=='en') throw new InvalidArgumentException('Calculated calendar currently supports Tamil and English.');
    $pick=function($t,$e,$i)use($ta){return explode('|',$ta?$t:$e)[$i];};
    $t=$x['tithi']; $n=$t%15;
    $v=['english_date'=>(new DateTimeImmutable($date))->format('d-m-Y, l'),'paksha'=>$ta?($t<15?'வளர்பிறை':'தேய்பிறை'):($t<15?'Shukla':'Krishna'), 'tithi'=>$n===14?($ta?($t<15?'பௌர்ணமி':'அமாவாசை'):($t<15?'Purnima':'Amavasya')):$pick('பிரதமை|துவிதியை|திருதியை|சதுர்த்தி|பஞ்சமி|சஷ்டி|சப்தமி|அஷ்டமி|நவமி|தசமி|ஏகாதசி|துவாதசி|திரயோதசி|சதுர்த்தசி','Pratipada|Dvitiya|Tritiya|Chaturthi|Panchami|Shashthi|Saptami|Ashtami|Navami|Dashami|Ekadashi|Dvadashi|Trayodashi|Chaturdashi',$n),
    'nakshatra'=>$pick('அசுவினி|பரணி|கார்த்திகை|ரோகிணி|மிருகசீரிடம்|திருவாதிரை|புனர்பூசம்|பூசம்|ஆயில்யம்|மகம்|பூரம்|உத்திரம்|அஸ்தம்|சித்திரை|சுவாதி|விசாகம்|அனுஷம்|கேட்டை|மூலம்|பூராடம்|உத்திராடம்|திருவோணம்|அவிட்டம்|சதயம்|பூரட்டாதி|உத்திரட்டாதி|ரேவதி','Ashwini|Bharani|Krittika|Rohini|Mrigashira|Ardra|Punarvasu|Pushya|Ashlesha|Magha|Purva Phalguni|Uttara Phalguni|Hasta|Chitra|Swati|Vishakha|Anuradha|Jyeshtha|Mula|Purva Ashadha|Uttara Ashadha|Shravana|Dhanishta|Shatabhisha|Purva Bhadrapada|Uttara Bhadrapada|Revati',$x['nakshatra']),
    'yoga'=>$pick('விஷ்கம்பம்|பிரீதி|ஆயுஷ்மான்|சௌபாக்கியம்|சோபனம்|அதிகண்டம்|சுகர்மம்|திருதி|சூலம்|கண்டம்|விருத்தி|துருவம்|வியாகாதம்|ஹர்ஷணம்|வஜ்ரம்|சித்தி|வியதீபாதம்|வரியான்|பரிகம்|சிவம்|சித்தம்|சாத்தியம்|சுபம்|சுப்பிரம்|பிரம்மம்|இந்திரம்|வைதிருதி','Vishkambha|Priti|Ayushman|Saubhagya|Shobhana|Atiganda|Sukarma|Dhriti|Shula|Ganda|Vriddhi|Dhruva|Vyaghata|Harshana|Vajra|Siddhi|Vyatipata|Variyana|Parigha|Shiva|Siddha|Sadhya|Shubha|Shukla|Brahma|Indra|Vaidhriti',$x['yoga']),
    'karana'=>$pick('கிம்ஸ்துக்னம்|பவம்|பாலவம்|கௌலவம்|தைதுலம்|கரசை|வணிசை|பத்திரை|சகுனி|சதுஷ்பாதம்|நாகவம்','Kimstughna|Bava|Balava|Kaulava|Taitila|Gara|Vanija|Vishti|Shakuni|Chatushpada|Naga',$x['karana']),
    'tamil_date'=>$pick('சித்திரை|வைகாசி|ஆனி|ஆடி|ஆவணி|புரட்டாசி|ஐப்பசி|கார்த்திகை|மார்கழி|தை|மாசி|பங்குனி','Chithirai|Vaikasi|Aani|Aadi|Aavani|Purattasi|Aippasi|Karthigai|Margazhi|Thai|Maasi|Panguni',$x['month']).' '.$x['day']];
    foreach(['sunrise','sunset','rahu','yamagandam','kuligai'] as $k)$v[$k]=$ta?str_replace(['AM','PM'],['மு.ப','பி.ப'],$x[$k]):$x[$k];
    $weekTa=explode('|','திங்கட்கிழமை|செவ்வாய்க்கிழமை|புதன்கிழமை|வியாழக்கிழமை|வெள்ளிக்கிழமை|சனிக்கிழமை|ஞாயிற்றுக்கிழமை');
    if($ta)$v['english_date']=$dt->format('d-m-Y').', '.$weekTa[$w];
    $v['soolam']=$pick('கிழக்கு|வடக்கு|வடக்கு|தெற்கு|மேற்கு|கிழக்கு|மேற்கு','East|North|North|South|West|East|West',$w);
    $v['pariharam']=$pick('தயிர்|பால்|பால்|தைலம்|வெல்லம்|தயிர்|வெல்லம்','Curd|Milk|Milk|Oil|Jaggery|Curd|Jaggery',$w);
    $sign=(int)floor($raw['moon']/30); $ch=($sign+5)%12;
    $signsTa='மேஷம்|ரிஷபம்|மிதுனம்|கடகம்|சிம்மம்|கன்னி|துலாம்|விருச்சிகம்|தனுசு|மகரம்|கும்பம்|மீனம்';
    $signsEn='Aries|Taurus|Gemini|Cancer|Leo|Virgo|Libra|Scorpio|Sagittarius|Capricorn|Aquarius|Pisces';
    $v['chandrashtama']=$pick($signsTa,$signsEn,$ch);
    foreach(['tithi','nakshatra','yoga','karana','moon_sign'] as $k){
        $end=$raw['transitions'][$k]??null;
        if(!is_numeric($end)||!is_finite((float)$end)||$end<=$a||$end>$a+3*86400)continue;
        $endDt=(new DateTimeImmutable('@'.(int)(round($end/60)*60)))->setTimezone($tz);
        $label=$endDt->format('d-m H:i'); $target=$k==='moon_sign'?'chandrashtama':$k;
        $v[$target].=' · '.$label.($ta?' வரை':' until');
        if($k==='moon_sign')$v[$target].=' / '.$pick($signsTa,$signsEn,($ch+1)%12);
    }
    // 2026 solar year is Parabhava, index 39 in the traditional 60-year cycle.
    $year=(int)$dt->format('Y'); if($x['month']>=9)$year--;
    $cycle=(($year-1987)%60+60)%60;
    $years=explode('|','பிரபவ|விபவ|சுக்ல|பிரமோதூத|பிரசோற்பத்தி|ஆங்கீரச|ஸ்ரீமுக|பவ|யுவ|தாது|ஈஸ்வர|வெகுதான்ய|பிரமாதி|விக்கிரம|விஷு|சித்திரபானு|சுபானு|தாரண|பார்த்திப|விய|சர்வஜித்|சர்வதாரி|விரோதி|விக்ருதி|கர|நந்தன|விஜய|ஜய|மன்மத|துன்முகி|ஹேவிளம்பி|விளம்பி|விகாரி|சார்வரி|பிலவ|சுபகிருது|சோபகிருது|குரோதி|விசுவாவசு|பராபவ|பிலவங்க|கீலக|சௌமிய|சாதாரண|விரோதிகிருது|பரிதாபி|பிரமாதீச|ஆனந்த|ராக்ஷச|நள|பிங்கள|காளயுக்தி|சித்தார்த்தி|ரௌத்திரி|துன்மதி|துந்துபி|ருத்ரோத்காரி|ரக்தாட்சி|குரோதன|அட்சய');
    if($ta)$v['tamil_year']=$years[$cycle].' வருடம்';
    if(class_exists('IntlDateFormatter')){
        $h=new IntlDateFormatter($ta?'ta_IN@calendar=islamic-civil':'en_IN@calendar=islamic-civil',IntlDateFormatter::NONE,IntlDateFormatter::NONE,'Asia/Kolkata',IntlDateFormatter::TRADITIONAL,'d MMMM y');
        $v['hijri_date']=$h->format($dt->setTime(12,0)).($ta?' (கணித முறை)':' (civil calculation)');
    }
    if(empty($v['hijri_date'])) $v['hijri_date']=calCivilHijri($dt,$ta);
    $events=[]; if($x['month']===0 && $x['day']===1)$events[]=$ta?'தமிழ் புத்தாண்டு':'Tamil New Year'; if($x['month']===9 && $x['day']===1)$events[]=$ta?'தைப்பொங்கல்':'Thai Pongal'; if($dt->format('m-d')==='12-25')$events[]=$ta?'கிறிஸ்துமஸ்':'Christmas'; if($dt->format('m-d')==='01-01')$events[]=$ta?'ஆங்கில புத்தாண்டு':'New Year'; if($t===14||$t===29)$events[]=$ta?($t===14?'பௌர்ணமி (உதய திதி)':'அமாவாசை (உதய திதி)'):($t===14?'Purnima (sunrise tithi)':'Amavasya (sunrise tithi)');
    // Reference-listed dates, not a personalized wedding muhurtham.
    $reference = ['muhurtham'=>['2026-12-04','2026-12-06','2026-12-10','2026-12-13','2026-12-14']]; // Existing December 2026 reference only.
    if(in_array($date,$reference['muhurtham'],true)) {
        $v['muhurtham']=$ta?'சுப முகூர்த்த நாள்':'Suba Muhurtham day';
        $events[]=$v['muhurtham'];
    } else $v['muhurtham']=$ta?'பட்டியலில் உறுதி இல்லை':'Not confirmed in reference list';
    if($events)$v['festival']=implode(' · ',$events);
    $v=array_replace($v,calGoodTimes($w,$a,$b,$raw['next_sunrise']??null,$ta,$fmt));
    return $v;
}

function calFreeGuidance(array $c,string $date):array {
    $ta=$c['language']==='ta';
    $lines=$ta?['திட்டமிட்டு செயல்படுங்கள்.','பொறுமையுடன் முடிவெடுங்கள்.','உறவுகளுடன் அன்பாகப் பேசுங்கள்.','செலவுகளை கவனமாக நிர்வகியுங்கள்.','ஓய்வுக்கும் நேரம் ஒதுக்குங்கள்.','புதிய திறன்களைக் கற்றுக்கொள்ளுங்கள்.','முக்கிய பணிகளுக்கு முன்னுரிமை கொடுங்கள்.','உடல்நலத்தில் அக்கறை காட்டுங்கள்.','சிந்தித்து முடிவெடுங்கள்.','சிறிய முயற்சிகளைத் தொடர்ந்து செய்யுங்கள்.','பிறரின் கருத்துகளைக் கேளுங்கள்.','நேரத்தை பயனுள்ளதாகப் பயன்படுத்துங்கள்.']:['Plan your tasks.','Make decisions patiently.','Communicate kindly.','Manage spending carefully.','Allow time for rest.','Learn a new skill.','Prioritize important work.','Care for your health.','Think before deciding.','Keep making small efforts.','Listen to others.','Use your time wisely.'];
    $keys=['mesham','rishabam','mithunam','kadagam','simmam','kanni','thulam','viruchigam','dhanusu','magaram','kumbam','meenam'];
    $out=['daily_quote'=>$ta?'தொடர்ந்த முயற்சி முன்னேற்றத்திற்கு வழிவகுக்கும்.':'Consistent effort supports progress.'];
    $offset=(int)(new DateTimeImmutable($date))->format('z');
    foreach($keys as $i=>$k)$out['rasi_'.$k]=($ta?['முயற்சி','பொறுமை','அன்பு','சிக்கனம்','ஓய்வு','கற்றல்','கவனம்','நலம்','சிந்தனை','ஊக்கம்','புரிதல்','திட்டம்']:['Effort','Patience','Kindness','Thrift','Rest','Learning','Focus','Wellness','Reflection','Motivation','Understanding','Planning'])[($offset+$i)%12];
    return $out;
}

function calCivilHijri(DateTimeImmutable $dt,bool $ta):string {
    $days=(int)(new DateTimeImmutable('0622-07-19',new DateTimeZone('Asia/Kolkata')))->diff($dt)->format('%r%a');
    $year=(int)floor((30*$days+10646)/10631);
    $remaining=$days-354*($year-1)-(int)floor((3+11*$year)/30);
    $month=1; while($month<12){$len=$month%2?30:29;if($remaining<$len)break;$remaining-=$len;$month++;}
    $names=explode('|',$ta?'முஹர்ரம்|ஸஃபர்|ரபீஉல் அவ்வல்|ரபீஉல் ஆகிர்|ஜமாதுல் அவ்வல்|ஜமாதுல் ஆகிர்|ரஜப்|ஷஅபான்|ரமலான்|ஷவ்வால்|துல்கஃதா|துல்ஹஜ்':'Muharram|Safar|Rabi I|Rabi II|Jumada I|Jumada II|Rajab|Shaban|Ramadan|Shawwal|Dhul Qadah|Dhul Hijjah');
    return ($remaining+1).' '.$names[$month-1].' '.$year.($ta?' (கணித முறை)':' (civil)');
}

// Gowri weekday sequence: A Amirtham, V Visham, R Rogam, L Labam,
// D Dhanam, S Sugam, X Soram, U Uthi. Monday first.
function calGoodTimes(int $w,float $a,float $b,$next,bool $ta,callable $fmt):array {
    $day=['AVRLDSXU','RLDSXUVA','LDSXVUAR','DSXUAVRL','SXUVARLD','XUVARLDS','UARLDSXV'];
    $night=['SXUAVRLD','XUVARLDS','UARLDSXV','AVRLDSXU','RLDSXUVA','LDSXUVAR','DSXVUARL'];
    $names=$ta?['A'=>'அமிர்தம்','L'=>'லாபம்','D'=>'தனம்','S'=>'சுகம்','U'=>'உத்தி']:['A'=>'Amirtham','L'=>'Labam','D'=>'Dhanam','S'=>'Sugam','U'=>'Uthi'];
    // Use the same zero-based exclusions as calFacts.
    $bad=[[1,6,4,5,3,2,7][$w],[3,2,1,0,6,5,4][$w],[5,4,3,2,1,0,6][$w]];
    $tz=new DateTimeZone('Asia/Kolkata');
    $clock=fn($t)=>(new DateTimeImmutable('@'.(int)(round($t/60)*60)))->setTimezone($tz)->format('g.i');
    $range=fn($s,$e)=>$clock($s).' – '.$clock($e);
    $morning=$evening=$gm=$ge=null;
    $noon=($a+$b)/2; $seg=($b-$a)/8;
    foreach(str_split($day[$w]) as $i=>$k){
        if(!isset($names[$k]))continue;
        $s=$a+$i*$seg; $e=$a+($i+1)*$seg;
        if($e<=$noon){if($gm===null)$gm=$range($s,$e);if(!in_array($i,$bad,true)&&$morning===null)$morning=$range($s,$e);}
        else {if(!in_array($i,$bad,true))$evening=$range($s,$e);}
    }
    if(is_numeric($next)&&is_finite((float)$next)&&$next-$b>=10*3600&&$next-$b<=15*3600){
        $seg=($next-$b)/8;
        foreach(str_split($night[$w]) as $i=>$k){if($i>=3)break;if(isset($names[$k])){$ge=$range($b+$i*$seg,$b+($i+1)*$seg);break;}}
    }
    $lines=function($m,$e)use($ta){return ($ta?'காலை: ':'Morning: ').($m??'—')."\n".($ta?'மாலை: ':'Evening: ').($e??'—');};
    return ['nalla_neram'=>$lines($morning,$evening),'gowri_nalla_neram'=>$lines($gm,$ge)];
}
