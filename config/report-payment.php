<?php
require_once __DIR__.'/customer-auth.php';
// A report-only trusted-browser credential; never authenticates a customer.
function rpDeviceName(array $c): string { return 'aa_report_device_'.(int)$c['id']; }
function rpCookiePath(): string { return rtrim(parse_url(SITE_URL,PHP_URL_PATH)?:'/','/').'/'; }
function rpDeviceCookie(string $name,string $value): bool {
    // 400 days is the longest lifetime modern browsers keep. It is renewed on every visit.
    return setcookie($name,$value,['expires'=>time()+34560000,'path'=>rpCookiePath(),'secure'=>parse_url(SITE_URL,PHP_URL_SCHEME)==='https','httponly'=>true,'samesite'=>'Lax']);
}
function rpPrepareOwner(PDO $db,array $c): void {
    if ($c['auth_level']==='google') return;
    $login=$_COOKIE['aa_customer_login']??'';
    if (!is_string($login)||!preg_match('/^[a-f0-9]{64}$/D',$login)) throw new RuntimeException('Login required');
    $name=rpDeviceName($c); $device=$_COOKIE[$name]??'';
    if (!is_string($device)||!preg_match('/^[a-f0-9]{64}$/D',$device)) {
        $device=bin2hex(random_bytes(32));
        if (!rpDeviceCookie($name,$device)) throw new RuntimeException('Report cookie unavailable');
        $_COOKIE[$name]=$device;
    } elseif (!headers_sent()) {
        // Sliding expiry: an active browser never loses its trusted-device credential.
        rpDeviceCookie($name,$device);
    }
    // Migrate only reports already authorized by the current login token.
    $db->prepare('UPDATE customer_astro_reports SET owner_hash=? WHERE customer_id=? AND owner_hash=?')->execute([hash('sha256','device:'.$device),$c['id'],hash('sha256','guest:'.$login)]);
}
function rpOwner(array $c): string {
    if ($c['auth_level']==='google') return hash('sha256','google:'.$c['id']);
    $device=$_COOKIE[rpDeviceName($c)]??'';
    if (is_string($device)&&preg_match('/^[a-f0-9]{64}$/D',$device)) return hash('sha256','device:'.$device);
    $token=$_COOKIE['aa_customer_login']??'';
    if (!is_string($token)||$token==='') throw new RuntimeException('Login required');
    return hash('sha256','guest:'.$token);
}
function rpFind(PDO $db,array $c,int $id,int $domain): array {
    $s=$db->prepare('SELECT * FROM customer_astro_reports WHERE id=? AND customer_id=? AND astro_domain_id=? AND owner_hash=?');
    $s->execute([$id,$c['id'],$domain,rpOwner($c)]);
    if (!$r=$s->fetch(PDO::FETCH_ASSOC)) throw new RuntimeException('Report unavailable');
    return $r;
}
function rpKeys(): array {
    $id=trim((string)getSiteSetting('razorpay_key_id','')); $secret=trim((string)getSiteSetting('razorpay_key_secret',''));
    if (!preg_match('/^rzp_test_[A-Za-z0-9]+$/D',$id)||!$secret) throw new RuntimeException('Configure Razorpay test keys');
    return [$id,$secret];
}
function rpApi(string $path,?array $data=null): array {
    [$id,$secret]=rpKeys(); $ch=curl_init('https://api.razorpay.com/v1/'.$path);
    curl_setopt_array($ch,[CURLOPT_USERPWD=>$id.':'.$secret,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>25,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>['Content-Type: application/json']]);
    if ($data!==null) curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($data,JSON_THROW_ON_ERROR)]);
    $raw=curl_exec($ch); $code=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch); $v=json_decode((string)$raw,true);
    if ($code<200||$code>=300||!is_array($v)) {error_log('Razorpay HTTP status: '.$code); throw new RuntimeException('Payment service unavailable');} return $v;
}
function rpInput(array $d,$input,$lang): string {
    if (!is_array($input)||!is_string($lang)||!in_array($lang,json_decode($d['languages'],true)??[],true)) throw new RuntimeException('Invalid report details');
    $allowed=['birth_coordinates','birth_time_mode'];
    foreach(json_decode($d['form_config'],true)??[] as $f){
        if (!is_array($f)||!is_string($f['key']??null)||!empty($f['disabled'])||in_array($f['type']??'',['password','file','image','heading','description','divider','button'],true)) continue;
        $k=$f['key']; $allowed[]=$k; $v=$input[$k]??null;
        if (!empty($f['required'])&&($v===null||$v===''||$v===[]||$v===false)) throw new InvalidArgumentException('Required field missing: '.$k);
    }
    $input=array_intersect_key($input,array_flip($allowed));
    $coords=$input['birth_coordinates']??[];
    foreach(['latitude'=>90,'longitude'=>180] as $k=>$max) if(!is_numeric($coords[$k]??null)||abs((float)$coords[$k])>$max) throw new InvalidArgumentException('Select a valid birthplace');
    $json=json_encode($input,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR); if(strlen($json)>24000) throw new RuntimeException('Details too large'); return $json;
}

// DOB is a report selector, not an authentication credential.
function rpDob(array $d,array $input): string {
    $schema=json_decode($d['form_config'],true) ?: [];
    foreach ([1,2,3] as $pass) foreach ($schema as $field) {
        if (!is_array($field) || !empty($field['disabled'])) continue;
        $key=$field['key']??'';
        if (($pass===1 && ($field['mapping']??'')==='birth.date') || ($pass===2 && in_array($key,['dob','birth_date'],true)) || ($pass===3 && ($field['type']??'')==='date')) {
            $v=$input[$key]??'';
            if (!is_string($v)||!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$v,$m)||!checkdate((int)$m[2],(int)$m[3],(int)$m[1])||$v>date('Y-m-d')) throw new InvalidArgumentException('Enter a valid date of birth.');
            return $v;
        }
    }
    throw new InvalidArgumentException('Configure a birth date field.');
}
// Reports are found only inside the caller's own authorization scope (customer + domain + owner_hash).
// A database failure throws; it is never reported as "no report".
// The customer (one row per mobile number) + domain + date of birth identify the report, so the
// same mobile number and DOB open the same report from ANY browser. When the report was created in
// another browser, it is attached to this browser's trusted-device credential here, so every other
// owner check (rpFind, prediction, payment) keeps working unchanged.
function rpByDob(PDO $db,array $c,array $d,string $dob): ?array {
    $q=$db->prepare("SELECT * FROM customer_astro_reports WHERE customer_id=? AND astro_domain_id=? ORDER BY (subscription_status=1 AND payment_status IN ('paid','free')) DESC,id DESC");
    $q->execute([$c['id'],$d['id']]);
    while ($r=$q->fetch(PDO::FETCH_ASSOC)) {
        try { if (rpDob($d,json_decode($r['input_json'],true,32,JSON_THROW_ON_ERROR))===$dob) return rpAdopt($db,$c,$r); } catch (Throwable $e) { continue; }
    }
    return null;
}
function rpAdopt(PDO $db,array $c,array $r): array {
    $owner=rpOwner($c);
    if (!hash_equals((string)$r['owner_hash'],$owner)) {
        $db->prepare('UPDATE customer_astro_reports SET owner_hash=? WHERE id=? AND customer_id=?')->execute([$owner,$r['id'],$c['id']]);
        $r['owner_hash']=$owner;
    }
    return $r;
}
// The open report id is kept in the PHP session (per domain), never in the page URL.
function rpRemember(array $d,int $id): void {
    if ($id>0 && session_status()===PHP_SESSION_ACTIVE) $_SESSION['aa_open_report'][(int)$d['id']]=$id;
}
function rpRemembered(array $d): int {
    return session_status()===PHP_SESSION_ACTIVE ? (int)($_SESSION['aa_open_report'][(int)$d['id']] ?? 0) : 0;
}
function rpUnlocked(array $r): bool { return (int)$r['subscription_status']===1 && in_array($r['payment_status'],['paid','free'],true); }
function rpValidDob($dob): bool {
    return is_string($dob) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$dob,$m) && checkdate((int)$m[2],(int)$m[3],(int)$m[1]) && $dob<=date('Y-m-d');
}

// ---- Remembered DOB / language -------------------------------------------------
// Stored in customer_report_preferences. The login_hash column holds the report owner
// hash (trusted-device credential), which survives login-token rotation. Another
// browser, another customer or another domain therefore never sees these values.
function rpPrefLoad(PDO $db,array $c,array $d): array {
    $q=$db->prepare('SELECT dob, language_code AS language FROM customer_report_preferences WHERE login_hash=? AND customer_id=? AND astro_domain_id=? AND expires_at>UTC_TIMESTAMP()');
    $q->execute([rpOwner($c),$c['id'],$d['id']]);
    $r=$q->fetch(PDO::FETCH_ASSOC);
    return $r ? ['dob'=>$r['dob'] ?: null,'language'=>$r['language']!=='' ? $r['language'] : null] : ['dob'=>null,'language'=>null];
}
// $lang === null or '' keeps the stored language. Retries on lock-wait/deadlock.
function rpPrefSave(PDO $db,array $c,array $d,string $dob,?string $lang): void {
    $sql='INSERT INTO customer_report_preferences(login_hash,customer_id,astro_domain_id,dob,language_code,expires_at) VALUES(?,?,?,?,?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 90 DAY)) ON DUPLICATE KEY UPDATE dob=VALUES(dob),language_code=IF(VALUES(language_code)=\'\',language_code,VALUES(language_code)),expires_at=VALUES(expires_at)';
    for ($try=0;;$try++) {
        try { $db->prepare($sql)->execute([rpOwner($c),$c['id'],$d['id'],$dob,$lang??'']); return; }
        catch (PDOException $e) {
            $code=(int)($e->errorInfo[1] ?? 0);
            if (!in_array($code,[1205,1213],true)||$try>=2) throw $e;
            usleep(120000*($try+1));
        }
    }
}
