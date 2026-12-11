<?php
function aaReportTimeOptions(array $domain): array
{
    $raw = json_decode($domain['report_time_config'] ?? '[]', true);
    $out = [];
    foreach (is_array($raw) ? $raw : [] as $item) {
        if (!is_array($item)) continue;
        if (($item['type'] ?? '') === 'instant') {
            $out['instant'] = ['id' => 'instant', 'type' => 'instant', 'seconds' => 0];
            continue;
        }
        if (($item['type'] ?? '') !== 'delay') continue;
        $n = filter_var($item['value'] ?? null, FILTER_VALIDATE_INT);
        $u = $item['unit'] ?? '';
        $units = ['min' => 60, 'hour' => 3600, 'day' => 86400];
        if (!is_string($u) || !isset($units[$u]) || !$n || $n < 1 || $n > intdiv(2592000, $units[$u])) continue;
        $id = 'delay_' . $n . '_' . $u;
        $out[$id] = ['id' => $id, 'type' => 'delay', 'value' => $n, 'unit' => $u, 'seconds' => $n * $units[$u]];
    }
    return array_values($out);
}
function aaReportTimeSelect(array $domain, $selected): array
{
    foreach (aaReportTimeOptions($domain) as $option) if ($option['id'] === $selected) return $option;
    throw new InvalidArgumentException('Invalid report delivery option.');
}
function aaReportRemaining(array $report): int
{
    return empty($report['available_at']) ? 0 : max(0, (int)strtotime($report['available_at'] . ' UTC') - time());
}

function aaReportDelivery(PDO $db, int $id): array
{
    $q = $db->prepare('SELECT * FROM customer_report_times WHERE report_id=?');
    $q->execute([$id]);
    return $q->fetch(PDO::FETCH_ASSOC) ?: [];
}
