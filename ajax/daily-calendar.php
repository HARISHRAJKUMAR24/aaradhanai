<?php
require_once __DIR__.'/../config/autoload.php';
require_once __DIR__.'/../config/functions.php';
require_once __DIR__.'/../config/daily-calendar-core.php';

header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
function aacReply($status,$data){http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);}
function aacPublic($c){return array_intersect_key($c,array_flip(['name','location','language','design','fields']));}
$locked=false;$lock='aa_customer_calendar_generation_v1';
try {
 if($_SERVER['REQUEST_METHOD']!=='POST') {aacReply(405,['message'=>'Method not allowed']);return;}
 if(session_status()!==PHP_SESSION_ACTIVE)session_start();
 $raw=file_get_contents('php://input',false,null,0,8193);if(strlen($raw)>8192)throw new InvalidArgumentException();
 $p=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
 if(!is_string($p['csrf']??null)||empty($_SESSION['aac_csrf'])||!hash_equals($_SESSION['aac_csrf'],$p['csrf'])){aacReply(403,['message'=>'Refresh the page and try again.']);return;}
 session_write_close();
 $date=$p['date']??'';$tz=new DateTimeZone('Asia/Kolkata');$today=new DateTimeImmutable('today',$tz);
 if(!is_string($date)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date))throw new InvalidArgumentException();
 $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$date,$tz);if(!$dt||$dt->format('Y-m-d')!==$date||$date<$today->modify('-15 days')->format('Y-m-d')||$date>$today->modify('+15 days')->format('Y-m-d'))throw new InvalidArgumentException();
 $saved=calLoad($db);$c=calValidate(json_decode($saved['config_json'],true,32,JSON_THROW_ON_ERROR));
 $run=calDataLoad($db,$c,$date);
 if(!$run){
 $q=$db->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);$locked=(int)$q->fetchColumn()===1;if(!$locked){aacReply(202,['message'=>'Preparing calendar']);return;}
 $run=calDataLoad($db,$c,$date);
 if(!$run){
 // Bound public generation across all visitors, without tracking their identity.
 $q=$db->query('SELECT COUNT(*) FROM calendar_data WHERE created_at >= CURRENT_TIMESTAMP - INTERVAL 1 DAY');if((int)$q->fetchColumn()>=12){aacReply(429,['message'=>'Daily calendar generation limit reached. Try later.']);return;}
 // Browser observations are range-validated, not independently authenticated.
 if (!isset($p['observations'])) {aacReply(200,['calculate'=>true,'latitude'=>$c['latitude'],'longitude'=>$c['longitude']]);return;}
 $facts=calFacts($c,$date,$p['observations']);$key='';$secret=$saved['api_key_encrypted'];$lastRun=null;
            $creative=[]; $aiWarning='';
            if ($c['use_ai']) {
                try {
            if ($key === '' && empty($secret)) throw new InvalidArgumentException('No saved Gemini API key. Enter your key in AI Configuration and save.');
            if ($key === '' && !function_exists('decryptAstroApiKey')) throw new InvalidArgumentException('Decryption helper decryptAstroApiKey is unavailable. Check config/autoload.php.');
            try {
                $plain = $key !== '' ? $key : decryptAstroApiKey($secret);
            } catch (Throwable $e) {
                throw new InvalidArgumentException('Unable to decrypt saved API key. Enter your Gemini API key again and save.');
            }
            if (!is_string($plain) || !$plain || preg_match('/[\x00-\x20\x7f]/',$plain)) throw new InvalidArgumentException('Invalid saved key. Enter a new key.');
                    $creative=calRunGemini($c,$plain,$date,$facts);
                } catch (Throwable $e) { $aiWarning=$e instanceof InvalidArgumentException ? $e->getMessage() : 'Gemini response could not be processed. Check model and quota.'; }
            }
            $aiQuote=trim((string)($creative['daily_quote'] ?? ''));
            if (in_array($aiQuote, ['—','–','-','null'], true)) { unset($creative['daily_quote']); $aiQuote=''; }
            if ($c['use_ai'] && !$aiWarning && $aiQuote==='') $aiWarning='Gemini returned no daily quote.';
            $creative=array_replace(calFreeGuidance($c,$date),array_filter($creative,fn($v)=>is_string($v)&&trim($v)!==''));
            $quoteSource='local';
            if ($c['use_ai'] && $aiQuote!=='') {
                $quoteSource='gemini';
            } elseif ($c['use_ai'] && ($lastRun['date']??'')===$date && ($lastRun['language']??'')===$c['language'] && ($lastRun['quote_source']??$lastRun['creative_source']??'')==='gemini' && !empty($lastRun['values']['daily_quote'])) {
                $creative['daily_quote']=$lastRun['values']['daily_quote'];
                $quoteSource='gemini';
            } else {
                $quotes=$c['language']==='ta' ? ['அன்பு நிறைந்த மனதில் அமைதி மலரும்.','சிறிய மகிழ்ச்சிகளே வாழ்வை அழகாக்குகின்றன.','நன்றியுணர்வு வாழ்க்கையை இனிமையாக்கும்.','பொறுமை மனதிற்கு வலிமை தரும்.','நல்ல எண்ணங்கள் நல்ல மாற்றங்களை உருவாக்கும்.','புன்னகை உறவுகளை நெருக்கமாக்கும்.','துயரத்திலும் நம்பிக்கை துணையாக இருக்கட்டும்.','தோல்வியும் புதிய பாடத்தைக் கற்றுத்தரும்.','முயற்சி புதிய வாய்ப்புகளுக்கு வழி திறக்கும்.','தைரியம் மாற்றத்தின் முதல் படி.','புன்னகை ஒளிரட்டும், புவி முழுவதும் இன்பம் பெருகட்டும்.','உன்னை நேசிக்கவும் நேரம் ஒதுக்கு.','கடந்ததை ஏற்று நாளையை நம்புவோம்.','அன்பான வார்த்தைகள் ஆறுதல் தருகின்றன.'] : ['Kindness brings peace.','Small joys make life beautiful.','Gratitude enriches every day.','Patience brings inner strength.','Good thoughts inspire positive change.','A smile brings people closer.'];
                $creative['daily_quote']=$quotes[((int)$dt->format('z'))%count($quotes)];
            }
            if ($aiWarning) $aiWarning.=$quoteSource==='gemini'?' Saved AI quote retained.':' Local quote displayed instead.';
            // Creative fields must never be overwritten by empty astronomical placeholders.
            $factsOnly = array_diff_key($facts, array_flip(['daily_quote','rasi_mesham','rasi_rishabam','rasi_mithunam','rasi_kadagam','rasi_simmam','rasi_kanni','rasi_thulam','rasi_viruchigam','rasi_dhanusu','rasi_magaram','rasi_kumbam','rasi_meenam']));
            $values=array_replace(array_fill_keys(array_column($c['fields'],'key'),null),$creative,$factsOnly);
            if (!is_string($values['daily_quote'] ?? null) || in_array(trim($values['daily_quote']), ['', '—', '–', '-', 'null'], true)) {
                $values['daily_quote']=$c['language']==='ta'?'இருள் கடந்தால் புதிய விடியல் மலரும்.':'Every new dawn brings fresh hope.';
                $quoteSource='local';
            }
            $run = ['date'=>$date,'location'=>$c['location'],'language'=>$c['language'],'latitude'=>$c['latitude'],'longitude'=>$c['longitude'],'method'=>'AstronomyEngine-approx-Lahiri-browser-v3','values'=>$values,'observation_source'=>'browser_unverified','generated_at'=>gmdate('c'),'ai_warning'=>$aiWarning,'quote_source'=>$quoteSource,'creative_source'=>$c['use_ai'] && !$aiWarning?'gemini':'local templates'];
 // Never overwrite an existing admin result, even if admin generated concurrently.
 $q=$db->prepare('INSERT INTO calendar_data(calendar_date,context_key,location,language,latitude,longitude,result_json) VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id');$q->execute([$date,calDataKey($c),$c['location'],$c['language'],$c['latitude'],$c['longitude'],json_encode($run,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);$run=calDataLoad($db,$c,$date);
 }}
 $values=[];foreach($c['fields'] as $f){$v=$run['values'][$f['key']]??null;if($f['visible']&&is_string($v))$values[$f['key']]=$v;}
 aacReply(200,['success'=>true,'config'=>aacPublic($c),'values'=>$values]);
}catch(InvalidArgumentException|JsonException $e){aacReply(400,['message'=>'Calendar date or configuration unavailable.']);}catch(Throwable $e){error_log('Customer calendar: '.get_class($e).' code='.$e->getCode());aacReply(503,['message'=>'Calendar temporarily unavailable. Please try again.']);}finally{if($locked){try{$q=$db->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}catch(Throwable $e){}}}
