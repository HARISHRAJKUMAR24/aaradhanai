<?php
if(PHP_SAPI!=='cli')exit;
$f=__DIR__.'/ajax/report-payment.php';
$s=file_get_contents($f);
if(str_contains($s,'checkout-offers.php'))exit("Already patched\n");
$a=strpos($s,"    if (\$action === 'order') {");
$b=strpos($s,"    throw new RuntimeException('Unknown action');",$a?:0);
if($a===false||$b===false)exit("Endpoint differs; no changes made.\n");
$replacement=<<<'PHP'
    if (in_array($action, ['quote','order','verify'], true)) {
        require_once __DIR__ . '/../config/checkout-offers.php';
        echo json_encode(['success'=>true] + coAction($db,$c,$d,$x,$action));
        exit;
    }
PHP;
$n=substr($s,0,$a).$replacement."\n".substr($s,$b);
$n=str_replace("['lookup', 'restore', 'create', 'order', 'verify']","['lookup', 'restore', 'create', 'quote', 'order', 'verify']",$n);
if(!copy($f,$f.'.backup'))exit("Backup failed\n");
file_put_contents($f,$n,LOCK_EX);echo "Patched payment endpoint.\n";
