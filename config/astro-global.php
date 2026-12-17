<?php
/*
 * AARADHANAI: multi-person report support.
 * The browser ephemeris is approximate, not independently verified.
 * This module performs only deterministic traditional rule arithmetic.
 */
function aaGlobalProfiles(array $d): array {
    $groups=[];
    foreach (json_decode($d['form_config'] ?? '[]',true) ?: [] as $f) {
        if (!is_array($f) || !empty($f['disabled'])) continue;
        if (!preg_match('/^([a-z][a-z0-9_]*)_(dob|birth_date|birth_time|birth_place|name)$/Di',(string)($f['key']??''),$m)) continue;
        $role=['dob'=>'date','birth_date'=>'date','birth_time'=>'time','birth_place'=>'place','name'=>'name'][$m[2]];
        $groups[$m[1]]['id']=$m[1];
        if (isset($groups[$m[1]][$role]) && $groups[$m[1]][$role] !== $f['key']) throw new InvalidArgumentException('Ambiguous birth profile schema.');
        $groups[$m[1]][$role]=$f['key'];
    }
    return array_filter($groups,static fn($g)=>isset($g['date']));
}
function aaGlobalMulti(array $d): bool { return count(aaGlobalProfiles($d))>1; }
function aaGlobalCoord($v): ?array {
    if (!is_array($v)) return null;
    $a=$v['latitude']??null; $b=$v['longitude']??null;
    if (!is_numeric($a)||!is_numeric($b)||!is_finite((float)$a)||!is_finite((float)$b)||abs((float)$a)>90||abs((float)$b)>180) return null;
    return ['latitude'=>round((float)$a,6),'longitude'=>round((float)$b,6),'country_code'=>preg_match('/^[A-Z]{2}$/D',(string)($v['country_code']??''))?$v['country_code']:''];
}
function aaGlobalInput(array $d,$input,$lang): string {
    if (!is_array($input)||!is_string($lang)||!in_array($lang,json_decode($d['languages'],true)??[],true)) throw new InvalidArgumentException('Invalid report details.');
    $clean=[]; $coords=[];
    $schema=json_decode($d['form_config'],true,32,JSON_THROW_ON_ERROR);
    if (!is_array($schema)) throw new InvalidArgumentException('Invalid report configuration.');
    foreach ($schema as $f) {
        if (!is_array($f)||!is_string($f['key']??null)||!empty($f['disabled'])||in_array($f['type']??'',['password','file','image','heading','description','divider','button'],true)) continue;
        $key=$f['key']; $v=$input[$key]??null;
        if (!empty($f['required'])&&($v===null||$v===''||$v===[]||$v===false)) throw new InvalidArgumentException('Required field missing: '.$key);
        if ($v===null) continue;
        if (is_array($v)) { if(count($v)>50) throw new InvalidArgumentException('Invalid field.'); foreach($v as $item) if(!is_string($item)||strlen($item)>2000) throw new InvalidArgumentException('Invalid field.'); }
        elseif (!is_scalar($v)||strlen((string)$v)>2000) throw new InvalidArgumentException('Invalid field.');
        if (($f['type']??'')==='location' && $v!=='') {
            $c=aaGlobalCoord($input['birth_coordinates_by_field'][$key]??null);
            if (!$c) throw new InvalidArgumentException('Select a valid birthplace: '.$key);
            $coords[$key]=$c;
        }
        $clean[$key]=$v;
    }
    foreach (aaGlobalProfiles($d) as $g) {
        $date=$clean[$g['date']]??null;
        if ($date!==null&&$date!==''&&!rpValidDob($date)) throw new InvalidArgumentException('Invalid birth date: '.$g['date']);
        $time=$clean[$g['time']??'']??null;
        if ($time!==null&&$time!==''&&(!is_string($time)||(!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/D',$time)&&!str_starts_with($time,'approximate:')))) throw new InvalidArgumentException('Invalid birth time.');
    }
    ksort($coords); $clean['birth_coordinates_by_field']=$coords;
    ksort($clean); $json=json_encode($clean,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    if(strlen($json)>24000) throw new InvalidArgumentException('Details too large.');
    return $json;
}
// Existing multi-person reports may be reused only for identical full input and language, scoped to the authenticated customer, like the existing DOB report lookup.
function aaGlobalFind(PDO $db,array $c,array $d,string $json,string $lang): ?array {
    $q=$db->prepare("SELECT * FROM customer_astro_reports WHERE customer_id=? AND astro_domain_id=? AND language_code=? ORDER BY (subscription_status=1 AND payment_status IN ('paid','free')) DESC,id DESC");
    $q->execute([$c['id'],$d['id'],$lang]);
    while ($r=$q->fetch(PDO::FETCH_ASSOC)) {
        try { $prior=aaGlobalInput($d,json_decode($r['input_json'],true,32,JSON_THROW_ON_ERROR),$lang); }
        catch (Throwable $e) { continue; }
        if (hash_equals(hash('sha256',$prior),hash('sha256',$json))) return rpAdopt($db,$c,$r);
    }
    return null;
}
function aaGlobalLongitude($v): ?float {
    return (is_int($v)||is_float($v))&&is_finite((float)$v)&&$v>=0&&$v<360?(float)$v:null;
}
function aaGlobalGroup(int $index,array $groups): ?string {
    foreach($groups as $name=>$ids) if(in_array($index,$ids,true)) return $name;
    return null;
}
// Simplified binary convention: documented in README. Distinct traditions use different tables.
function aaGlobalPorutham(int $bn,int $gn,int $br,int $gr): array {
    if($bn<0||$bn>26||$gn<0||$gn>26||$br<0||$br>11||$gr<0||$gr>11) throw new InvalidArgumentException('Invalid star or sign index.');
    $star=['Ashwini','Bharani','Krittika','Rohini','Mrigashira','Ardra','Punarvasu','Pushya','Ashlesha','Magha','Purva Phalguni','Uttara Phalguni','Hasta','Chitra','Swati','Vishakha','Anuradha','Jyeshtha','Mula','Purva Ashadha','Uttara Ashadha','Shravana','Dhanishta','Shatabhisha','Purva Bhadrapada','Uttara Bhadrapada','Revati'];
    $sign=['Mesha','Vrishabha','Mithuna','Karka','Simha','Kanya','Tula','Vrischika','Dhanu','Makara','Kumbha','Meena'];
    $gana=['Deva'=>[0,4,6,7,12,14,16,21,26],'Manushya'=>[1,3,5,10,11,19,20,24,25],'Rakshasa'=>[2,8,9,13,15,17,18,22,23]];
    $yoni=['Horse'=>[0,23],'Elephant'=>[1,26],'Sheep'=>[2,7],'Serpent'=>[3,4],'Dog'=>[5,18],'Cat'=>[6,8],'Rat'=>[9,10],'Cow'=>[11,25],'Buffalo'=>[12,14],'Tiger'=>[13,15],'Deer'=>[16,17],'Monkey'=>[19,21],'Mongoose'=>[20],'Lion'=>[22,24]];
    $rajju=['Siro'=>[4,13,22],'Kanta'=>[3,5,12,14,21,23],'Udara'=>[2,6,11,15,20,24],'Kati'=>[1,7,10,16,19,25],'Pada'=>[0,8,9,17,18,26]];
    $lords=['Mars','Venus','Mercury','Moon','Sun','Mercury','Venus','Mars','Jupiter','Saturn','Saturn','Jupiter'];
    $vasya=[[4,7],[3,6],[5],[7,8],[6],[1,11],[9,5],[3],[11],[0,10],[0],[9]];
    $hasPair=static function($a,$b,$pairs):bool{foreach($pairs as [$x,$y])if(($a===$x&&$b===$y)||($a===$y&&$b===$x))return true;return false;};
    $n=($gn-$bn+27)%27+1; $r=($gr-$br+12)%12+1;
    $bg=aaGlobalGroup($bn,$gana);$gg=aaGlobalGroup($gn,$gana);
    $by=aaGlobalGroup($bn,$yoni);$gy=aaGlobalGroup($gn,$yoni);
    $bj=aaGlobalGroup($bn,$rajju);$gj=aaGlobalGroup($gn,$rajju);
    $row=static fn(bool $ok,$a,$b,$why)=>['result'=>$ok?'match':'non_match','points'=>(int)$ok,'bride_value'=>$a,'groom_value'=>$b,'rule_detail'=>$why];
    $enemyY=[['Horse','Buffalo'],['Elephant','Lion'],['Sheep','Monkey'],['Serpent','Mongoose'],['Dog','Deer'],['Cat','Rat'],['Cow','Tiger']];
    $enemyL=[['Sun','Venus'],['Sun','Saturn'],['Moon','Mercury'],['Moon','Venus'],['Moon','Saturn'],['Mars','Mercury'],['Mars','Saturn'],['Jupiter','Mercury'],['Jupiter','Venus']];
    $vedha=[[0,17],[1,16],[2,15],[3,14],[5,21],[6,20],[7,19],[8,18],[9,26],[10,25],[11,24],[12,23],[4,13],[4,22],[13,22]];
    $matches=[
      'dina'=>$row(in_array($n%9,[0,2,4,6,8],true),$star[$bn],$star[$gn],"Inclusive star count: $n"),
      'gana'=>$row($bg===$gg||$hasPair($bg,$gg,[['Deva','Manushya']]),$bg,$gg,'Gana grouping'),
      'mahendra'=>$row(in_array($n,[4,7,10,13,16,19,22,25],true),$star[$bn],$star[$gn],"Inclusive star count: $n"),
      'stree_deergha'=>$row($n>13,$star[$bn],$star[$gn],"Inclusive star count: $n"),
      'yoni'=>$row(!$hasPair($by,$gy,$enemyY),$by,$gy,'Traditional animal category pair'),
      'vedha'=>$row(!$hasPair($bn,$gn,$vedha),$star[$bn],$star[$gn],'Traditional Vedha pair'),
      'rajju'=>$row($bj!==$gj,$bj,$gj,'Different Rajju groups required by this convention'),
      'rasi'=>$row(!in_array($r,[2,6,8,12],true)&&!($br===$gr&&$bn===$gn),$sign[$br],$sign[$gr],"Inclusive sign count: $r"),
      'rasi_adhipathi'=>$row(!$hasPair($lords[$br],$lords[$gr],$enemyL),$lords[$br],$lords[$gr],'Traditional sign-lord pair'),
      'vasya'=>$row(in_array($gr,$vasya[$br],true)||in_array($br,$vasya[$gr],true),$sign[$br],$sign[$gr],'Bidirectional sign-group lookup')
    ];
    return ['method'=>'aa-tamil-binary-v1','input_quality'=>'approximate_browser','matches'=>$matches,'total_points'=>array_sum(array_column($matches,'points')),'maximum_points'=>10];
}
function aaGlobalPeriod($p): ?array {
    if(!is_array($p)||!in_array($p['lord']??null,['Sun','Moon','Mars','Mercury','Jupiter','Venus','Saturn','Rahu','Ketu'],true)) return null;
    $dates=[];
    foreach(['start','end'] as $k) {
        $v=$p[$k]??null;
        if(!is_string($v)||!preg_match('/^(\d{2})-(\d{2})-(\d{4})$/D',$v,$m)||!checkdate((int)$m[2],(int)$m[1],(int)$m[3])) return null;
        $dates[$k]=$v;
    }
    return ['lord'=>$p['lord']]+$dates;
}
function aaGlobalFacts(array $d,array $stored,$raw): array {
    $data=is_string($raw)&&strlen($raw)<=40000?json_decode($raw,true,32):null;
    $out=['version'=>'aa-multi-v1','source'=>'Approximate unverified browser astronomy','profiles'=>[],'marriage_compatibility'=>null];
    foreach (aaGlobalProfiles($d) as $id=>$g) {
        $out['profiles'][$id]=['status'=>'unavailable'];
        $p=$data['profiles'][$id]??null;
        $date=$stored[$g['date']]??null; $time=$stored[$g['time']??'']??null;
        $c=aaGlobalCoord($stored['birth_coordinates_by_field'][$g['place']??'']??null);
        if (($data['version']??null)!=='aa-multi-v1'||!is_array($p)||($p['status']??null)!=='approximate_browser'||!rpValidDob($date)||!is_string($time)||!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/D',$time)||!$c||$c!==aaGlobalCoord($p['coordinates']??null)||($p['birth_date']??null)!==$date||($p['birth_time']??null)!==$time) continue;
        if($c['country_code']!=='IN'||$c['latitude']<6||$c['latitude']>38||$c['longitude']<68||$c['longitude']>98) continue;
        $m=aaGlobalLongitude($p['moon_longitude']??null);$l=aaGlobalLongitude($p['lagna_longitude']??null);
        if($m===null||$l===null)continue;
        $planets=[];$asc=(int)floor($l/30);
        foreach(['Sun','Moon','Mars','Mercury','Jupiter','Venus','Saturn','Rahu','Ketu'] as $body){
            $lon=aaGlobalLongitude($p['planets'][$body]['longitude']??null);if($lon===null){$planets=[];break;}
            $s=(int)floor($lon/30);$planets[$body]=['longitude'=>$lon,'rasi_index'=>$s,'house'=>($s-$asc+12)%12+1];
        }
        if(!$planets||abs($planets['Moon']['longitude']-$m)>0.000001)continue;
        $nak=(int)floor($m/(360/27));$rasi=(int)floor($m/30);
        $rasiNames=['Mesha','Vrishabha','Mithuna','Karka','Simha','Kanya','Tula','Vrischika','Dhanu','Makara','Kumbha','Meena'];
        $starNames=['Ashwini','Bharani','Krittika','Rohini','Mrigashira','Ardra','Punarvasu','Pushya','Ashlesha','Magha','Purva Phalguni','Uttara Phalguni','Hasta','Chitra','Swati','Vishakha','Anuradha','Jyeshtha','Mula','Purva Ashadha','Uttara Ashadha','Shravana','Dhanishta','Shatabhisha','Purva Bhadrapada','Uttara Bhadrapada','Revati'];
        $pada=min(4,(int)floor(fmod($m,360/27)/(360/108))+1);
        $mars=$planets['Mars']['house'];
        $out['profiles'][$id]=['status'=>'approximate_browser','rasi_index'=>$rasi,'rasi'=>$rasiNames[$rasi],'nakshatra_index'=>$nak,'nakshatra'=>$starNames[$nak],'nakshatra_pada'=>$pada,'lagna_index'=>$asc,'lagna'=>$rasiNames[$asc],'planets'=>$planets,'current_dasha'=>aaGlobalPeriod($p['current_dasha']??null),'current_bhukti'=>aaGlobalPeriod($p['current_bhukti']??null),'doshas'=>['sevvai'=>['status'=>in_array($mars,[1,2,4,7,8,12],true)?'present':'absent_under_this_rule','method'=>'Mars house from Lagna only','house'=>$mars],'rahu'=>['status'=>'not_assessed'],'ketu'=>['status'=>'not_assessed']]];
    }
    $b=$out['profiles']['bride']??[];$g=$out['profiles']['groom']??[];
    if(($b['status']??'')==='approximate_browser'&&($g['status']??'')==='approximate_browser')$out['marriage_compatibility']=aaGlobalPorutham($b['nakshatra_index'],$g['nakshatra_index'],$b['rasi_index'],$g['rasi_index']);
    return $out;
}
