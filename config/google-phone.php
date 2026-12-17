<?php
// Keep the OAuth client secret in the server environment, never in JavaScript.
function caGoogleRequest(string $url, ?array $post = null, ?string $token = null): array
{
    $ch = curl_init($url);
    $opts = [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_FOLLOWLOCATION => false];
    if ($post !== null) {
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = http_build_query($post);
    }
    if ($token !== null) $opts[CURLOPT_HTTPHEADER] = ['Authorization: Bearer ' . $token];
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $data = json_decode((string)$raw, true);
    if ($status !== 200 || !is_array($data)) throw new RuntimeException('Google request failed');
    return $data;
}
function caGoogleCode(string $code): array
{
    $secret = getenv('CUSTOMER_GOOGLE_CLIENT_SECRET');
    if (!$secret || $code === '' || strlen($code) > 4096) throw new RuntimeException('Google OAuth configuration or code invalid');
    $url = parse_url(SITE_URL);
    $origin = $url['scheme'] . '://' . $url['host'] . (isset($url['port']) ? ':' . $url['port'] : '');
    $tokens = caGoogleRequest('https://oauth2.googleapis.com/token', [
        'code' => $code, 'client_id' => CUSTOMER_GOOGLE_CLIENT_ID,
        'client_secret' => $secret, 'redirect_uri' => $origin,
        'grant_type' => 'authorization_code'
    ]);
    $access = $tokens['access_token'] ?? '';
    if (!is_string($access) || $access === '') throw new RuntimeException('Google access token missing');
    // Identity is retrieved directly from Google using the server-exchanged token.
    $v = caGoogleRequest('https://openidconnect.googleapis.com/v1/userinfo', null, $access);
    if (empty($v['sub']) || empty($v['email']) || !in_array($v['email_verified'] ?? false, [true, 'true'], true)) throw new RuntimeException('Google identity invalid');
    $v['mobile'] = null;
    try {
        $people = caGoogleRequest('https://people.googleapis.com/v1/people/me?personFields=phoneNumbers', null, $access);
        $phones = $people['phoneNumbers'] ?? [];
        usort($phones, static fn($a,$b) => (int)($b['metadata']['primary'] ?? false) <=> (int)($a['metadata']['primary'] ?? false));
        foreach ($phones as $phone) {
            $number = $phone['canonicalForm'] ?? $phone['value'] ?? '';
            $number = preg_replace('/[\s().-]/', '', (string)$number);
            if (preg_match('/^\+[1-9][0-9]{6,14}$/D', $number)) { $v['mobile'] = $number; break; }
        }
    } catch (Throwable $e) { /* Optional phone access must not prevent login. */ }
    return $v;
}
function caGoogleSave(PDO $db, array $v): int
{
    $db->beginTransaction();
    try {
        $s = $db->prepare('SELECT id,status FROM customers WHERE google_sub=? FOR UPDATE');
        $s->execute([$v['sub']]);
        $row = $s->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            if ((int)$row['status'] !== 1) throw new RuntimeException('Account unavailable');
            $id = (int)$row['id'];
        } else {
            $s = $db->prepare('INSERT INTO customers(google_sub,email,name) VALUES(?,?,?)');
            $s->execute([$v['sub'], $v['email'], mb_substr((string)($v['name'] ?? ''),0,200)]);
            $id = (int)$db->lastInsertId();
        }
        if (!empty($v['mobile'])) {
            // Never merge accounts or overwrite an existing phone based on People API data.
            $s = $db->prepare('SELECT id FROM customers WHERE mobile=? AND id<>? LIMIT 1');
            $s->execute([$v['mobile'], $id]);
            if (!$s->fetchColumn()) {
                try {
                    $s = $db->prepare("UPDATE customers SET mobile=? WHERE id=? AND (mobile IS NULL OR mobile='')");
                    $s->execute([$v['mobile'], $id]);
                } catch (PDOException $e) {
                    if ((int)($e->errorInfo[1] ?? 0) !== 1062) throw $e;
                }
            }
        }
        $db->commit();
        return $id;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}
