<?php
// CLI only. Schedule every minute. One invocation processes one missing topic.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('AA_REPORT_WORKER', true);
require_once __DIR__ . '/../config/autoload.php';
$lock = $db->query("SELECT GET_LOCK('aa_report_worker_v1',0)");
if ((int)$lock->fetchColumn() !== 1) exit;
register_shutdown_function(static function () use ($db) {
    try {
        $db->query("SELECT RELEASE_LOCK('aa_report_worker_v1')");
    } catch (Throwable $e) {
    }
});
$q = $db->query("SELECT r.*,d.slug FROM customer_astro_reports r JOIN astro_domains d ON d.id=r.astro_domain_id JOIN customers c ON c.id=r.customer_id WHERE r.ai_job_context IS NOT NULL AND (r.ai_retry_after IS NULL OR r.ai_retry_after<=UTC_TIMESTAMP()) AND r.payment_status IN ('pending','paid','free') AND d.status=1 AND d.publish_status='published' AND COALESCE(d.trash_status,0)=0 AND c.status=1 ORDER BY r.id LIMIT 50");
foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $workerReport) {
    $d = customerFindAstroDomain($db, $workerReport['slug']);
    if (!$d) continue;
    $topics = json_decode($d['topics_config'], true) ?: [];
    $s = $db->prepare("SELECT topic_hash FROM customer_astro_report_topics WHERE report_id=? AND result IS NOT NULL AND TRIM(result)<>''");
    $s->execute([$workerReport['id']]);
    $saved = $s->fetchAll(PDO::FETCH_COLUMN);
    foreach ($topics as $t) {
        $title = is_string($t) ? $t : ((is_array($t) && ($t['enabled'] ?? true) !== false) ? ($t['title'] ?? null) : null);
        if (!is_string($title) || in_array(hash('sha256', $title), $saved, true)) continue;
        $context = json_decode($workerReport['ai_job_context'], true) ?: [];
        $context['selected_topic'] = $title;
        $workerRequest = ['report_id' => (int)$workerReport['id'], 'context' => $context];
        $_GET['slug'] = $workerReport['slug'];
        // Suppress prediction content in cron output.
        ob_start(static fn($output) => '');
        require __DIR__ . '/../ajax/prediction.php';
        exit;
    }
    $db->prepare('UPDATE customer_astro_reports SET ai_job_context=NULL,ai_error_status=0,ai_retry_after=NULL WHERE id=?')->execute([$workerReport['id']]);
}
