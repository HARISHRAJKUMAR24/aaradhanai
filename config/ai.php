<?php
class AstroRateLimitException extends RuntimeException
{
    public function __construct(public bool $quota, public int $retryAfter)
    {
        parent::__construct($quota ? 'Provider quota exhausted.' : 'Provider rate limit reached.', 429);
    }
}

function validateAstroApiUrl(string $baseUrl): string
{
    $baseUrl = rtrim(trim($baseUrl), '/');

    if (!filter_var($baseUrl, FILTER_VALIDATE_URL)) {
        throw new InvalidArgumentException(
            'Invalid API Base URL.'
        );
    }

    $parts = parse_url($baseUrl);

    $host = strtolower($parts['host'] ?? '');

    $allowedHosts = [
        'generativelanguage.googleapis.com',
        'api.openai.com',
        'api.groq.com',
        'openrouter.ai',
        'api.deepseek.com',
        'api.mistral.ai',
        'api.anthropic.com'
    ];

    if (defined('ASTRO_ALLOWED_API_HOSTS') && is_array(ASTRO_ALLOWED_API_HOSTS)) {
        $allowedHosts = array_merge($allowedHosts, ASTRO_ALLOWED_API_HOSTS);
    }

    if (
        ($parts['scheme'] ?? '') !== 'https' ||
        !in_array($host, $allowedHosts, true) ||
        isset($parts['user']) ||
        isset($parts['pass']) ||
        isset($parts['query']) ||
        isset($parts['fragment']) ||
        (
            isset($parts['port']) &&
            $parts['port'] !== 443
        )
    ) {
        throw new InvalidArgumentException(
            'API URL is not allowed. Check your API hostname.'
        );
    }

    return $baseUrl;
}

// ==========================================
// COMMON AI GENERATION FUNCTION
// ==========================================

function generateAstroPrediction(
    string $provider,
    string $baseUrl,
    string $model,
    string $apiKey,
    string $systemPrompt,
    string $userPrompt
): string {

    $baseUrl = validateAstroApiUrl($baseUrl);

    $host = strtolower(
        parse_url($baseUrl, PHP_URL_HOST) ?? ''
    );

    $headers = [
        'Content-Type: application/json'
    ];

    $apiType = 'openai';

    // ======================================
    // CLAUDE NATIVE API
    // ======================================

    if ($host === 'api.anthropic.com') {

        $apiType = 'claude';

        $endpoint = str_ends_with($baseUrl, '/messages')
            ? $baseUrl
            : $baseUrl . '/messages';

        $headers[] = 'x-api-key: ' . $apiKey;
        $headers[] = 'anthropic-version: 2023-06-01';

        $payload = [
            'model' => $model,
            'max_tokens' => 4096,
            'system' => $systemPrompt,
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $userPrompt
                ]
            ]
        ];

        // ======================================
        // GEMINI NATIVE API
        // ======================================

    } elseif (
        $host === 'generativelanguage.googleapis.com' &&
        !str_contains($baseUrl, '/openai')
    ) {

        $apiType = 'gemini';

        $model = preg_replace(
            '~^models/~',
            '',
            $model
        );

        if (!preg_match('~^[a-zA-Z0-9._-]+$~D', $model)) {
            throw new InvalidArgumentException(
                'Invalid Gemini model ID.'
            );
        }

        $endpoint = rtrim(
            preg_replace('~/models(?:/[^/]+:generateContent)?$~', '', $baseUrl),
            '/'
        );

        $endpoint .= '/models/'
            . rawurlencode($model)
            . ':generateContent';

        $headers[] = 'x-goog-api-key: ' . $apiKey;

        $payload = [
            'systemInstruction' => [
                'parts' => [
                    [
                        'text' => $systemPrompt
                    ]
                ]
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        [
                            'text' => $userPrompt
                        ]
                    ]
                ]
            ],
            'generationConfig' => [
                'maxOutputTokens' => 4096
            ]
        ];

        // ======================================
        // COMMON OPENAI COMPATIBLE API
        // ======================================

    } else {

        $endpoint = str_ends_with(
            $baseUrl,
            '/chat/completions'
        )
            ? $baseUrl
            : $baseUrl . '/chat/completions';

        $headers[] = 'Authorization: Bearer ' . $apiKey;

        $payload = [
            'model' => $model,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => $systemPrompt
                ],
                [
                    'role' => 'user',
                    'content' => $userPrompt
                ]
            ]
        ];
    }

    // ======================================
    // SEND API REQUEST
    // ======================================

    if (!function_exists('curl_init')) {
        throw new RuntimeException(
            'PHP cURL extension is required.'
        );
    }

    $retryAfter = 60;
    $ch = curl_init($endpoint);

    curl_setopt_array($ch, [
        CURLOPT_HEADERFUNCTION => static function ($ch, $line) use (&$retryAfter) {
            if (stripos($line, "Retry-After:") === 0) {
                $v = trim(substr($line, 12));
                $retryAfter = ctype_digit($v) ? (int)$v : max(1, (strtotime($v) ?: time() + 60) - time());
            }
            return strlen($line);
        },
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POSTFIELDS => json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ),
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 120,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS
    ]);

    $body = curl_exec($ch);

    $status = (int)curl_getinfo(
        $ch,
        CURLINFO_HTTP_CODE
    );

    $curlError = curl_error($ch);

    curl_close($ch);

    if ($body === false) {
        error_log(
            'Astro AI connection error: ' . $curlError
        );
        throw new RuntimeException(
            'Unable to connect to ' . $provider . ' API.'
        );
    }

    $out = json_decode($body, true);

    if ($status === 429) {
        $code = strtolower((string)($out["error"]["code"] ?? ""));
        $type = strtolower((string)($out["error"]["type"] ?? ""));
        $quota = in_array($code, ["insufficient_quota", "billing_hard_limit_reached"], true) || $type === "insufficient_quota";
        throw new AstroRateLimitException($quota, max(1, $retryAfter));
    }
    if ($status < 200 || $status >= 300) {
        $message = $out['error']['message']
            ?? $out['message']
            ?? ('API request failed. Endpoint: ' . $endpoint . ' | Model: ' . $model);

        if (!is_string($message)) {
            $message = 'Unknown API error.';
        }

        $message = str_replace(
            $apiKey,
            '[REDACTED]',
            $message
        );

        throw new RuntimeException(
            $provider
                . ' HTTP '
                . $status
                . ': '
                . substr($message, 0, 1000)
        );
    }

    if (!is_array($out)) {
        throw new RuntimeException(
            'Invalid response received from AI API.'
        );
    }

    // ======================================
    // EXTRACT AI RESPONSE
    // ======================================

    $text = '';

    if ($apiType === 'gemini') {
        foreach ($out['candidates'][0]['content']['parts'] ?? [] as $part) {
            if (
                empty($part['thought']) &&
                is_string($part['text'] ?? null)
            ) {
                $text .= $part['text'];
            }
        }
    } elseif ($apiType === 'claude') {
        foreach ($out['content'] ?? [] as $part) {
            if (
                ($part['type'] ?? '') === 'text' &&
                is_string($part['text'] ?? null)
            ) {
                $text .= $part['text'];
            }
        }
    } else {
        $text = $out['choices'][0]['message']['content'] ?? '';
    }

    if (!is_string($text) || trim($text) === '') {
        throw new RuntimeException(
            'AI returned an empty prediction.'
        );
    }

    return trim($text);
}


function customerTestGenerateAstroPrediction(string $provider, string $baseUrl, string $model, string $apiKey, string $systemPrompt, string $userPrompt): string
{
    return generateAstroPrediction($provider, $baseUrl, $model, $apiKey, $systemPrompt, $userPrompt);
}
