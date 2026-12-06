<?php

namespace core;

class Cloudinary
{
    private string $cloudName;
    private string $apiKey;
    private string $apiSecret;
    private string $folder;

    public function __construct(?array $config = null)
    {
        $config = $config ?? (Application::$app->config ?? []);
        $c = $config['cloudinary'] ?? [];
        $this->cloudName = (string)($c['cloud_name'] ?? '');
        $this->apiKey = (string)($c['api_key'] ?? '');
        $this->apiSecret = (string)($c['api_secret'] ?? '');
        $this->folder = trim((string)($c['folder'] ?? 'dailymonitor'), '/');
    }

    public function isConfigured(): bool
    {
        return $this->cloudName !== '' && $this->apiKey !== '' && $this->apiSecret !== '';
    }

    public function folder(): string
    {
        return $this->folder;
    }

    private function signature(array $params): string
    {
        ksort($params);
        $pairs = [];
        foreach ($params as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $pairs[] = $key . '=' . $value;
        }
        return sha1(implode('&', $pairs) . $this->apiSecret);
    }

    private function endpoint(string $resource): string
    {
        return 'https://api.cloudinary.com/v1_1/' . rawurlencode($this->cloudName) . '/' . $resource . '/upload';
    }

    private function request(string $url, array $fields, ?string $filePath = null): array
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            $post = $fields;
            if ($filePath !== null) {
                if (!is_readable($filePath)) {
                    return ['ok' => false, 'error' => 'File is not readable: ' . $filePath];
                }
                $post['file'] = new \CURLFile($filePath);
            }
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $post,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 120,
                CURLOPT_CONNECTTIMEOUT => 20,
            ]);
            $body = curl_exec($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            if ($body === false) {
                return ['ok' => false, 'error' => 'Network error: ' . $curlError];
            }
        } else {
            $multipart = $fields;
            if ($filePath !== null) {
                if (!is_readable($filePath)) {
                    return ['ok' => false, 'error' => 'File is not readable: ' . $filePath];
                }
                $multipart['file'] = new \CURLFile($filePath);
            }
            $context = stream_context_create(['http' => [
                'method' => 'POST',
                'header' => "Content-Type: multipart/form-data; boundary=" . $boundary = bin2hex(random_bytes(8)),
                'content' => $this->buildMultipart($multipart, $boundary),
                'timeout' => 120,
                'ignore_errors' => true,
            ]]);
            $body = @file_get_contents($url, false, $context);
            $status = 0;
            if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
                $status = (int)$m[1];
            }
            if ($body === false) {
                return ['ok' => false, 'error' => 'Network error while contacting Cloudinary.'];
            }
        }

        $decoded = json_decode((string)$body, true);
        if ($status < 200 || $status >= 300 || !is_array($decoded)) {
            $message = is_array($decoded) && isset($decoded['error']['message'])
                ? $decoded['error']['message']
                : 'Cloudinary responded with HTTP ' . $status;
            return ['ok' => false, 'error' => $message, 'status' => $status];
        }

        return ['ok' => true, 'data' => $decoded];
    }

    private function buildMultipart(array $fields, string $boundary): string
    {
        $eol = "\r\n";
        $body = '';
        foreach ($fields as $name => $value) {
            if ($value instanceof \CURLFile) {
                $body .= '--' . $boundary . $eol;
                $body .= 'Content-Disposition: form-data; name="' . $name . '"; filename="' . basename($value->getFilename()) . '"' . $eol;
                $body .= 'Content-Type: ' . ($value->getMimeType() ?: 'application/octet-stream') . $eol . $eol;
                $body .= file_get_contents($value->getFilename()) . $eol;
            } else {
                $body .= '--' . $boundary . $eol;
                $body .= 'Content-Disposition: form-data; name="' . $name . '"' . $eol . $eol;
                $body .= (string)$value . $eol;
            }
        }
        $body .= '--' . $boundary . '--' . $eol;
        return $body;
    }

    public function upload(string $filePath, array $options = []): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'error' => 'Cloudinary credentials are not configured.'];
        }

        $timestamp = time();
        $params = array_merge([
            'folder' => $this->folder,
            'timestamp' => $timestamp,
            'overwrite' => 'false',
        ], array_filter($options, static fn($v) => $v !== null && $v !== ''));

        $fields = [
            'api_key' => $this->apiKey,
            'timestamp' => $timestamp,
            'folder' => $params['folder'],
            'signature' => $this->signature($params),
        ];
        foreach ($params as $key => $value) {
            if (!in_array($key, ['api_key', 'file', 'signature'], true)) {
                $fields[$key] = $value;
            }
        }

        return $this->request($this->endpoint('image'), $fields, $filePath);
    }

    public function uploadFromUrl(string $remoteUrl, array $options = []): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'error' => 'Cloudinary credentials are not configured.'];
        }

        $timestamp = time();
        $params = array_merge([
            'folder' => $this->folder,
            'timestamp' => $timestamp,
        ], array_filter($options, static fn($v) => $v !== null && $v !== ''));

        $fields = [
            'api_key' => $this->apiKey,
            'timestamp' => $timestamp,
            'folder' => $params['folder'],
            'signature' => $this->signature($params),
        ];
        foreach ($params as $key => $value) {
            if (!in_array($key, ['api_key', 'signature'], true)) {
                $fields[$key] = $value;
            }
        }

        return $this->request('https://api.cloudinary.com/v1_1/' . rawurlencode($this->cloudName) . '/image/fetch', $fields);
    }

    public function destroy(string $publicId): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'error' => 'Cloudinary credentials are not configured.'];
        }

        $timestamp = time();
        $params = ['public_id' => $publicId, 'timestamp' => $timestamp];
        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => http_build_query([
                    'api_key' => $this->apiKey,
                    'timestamp' => $timestamp,
                    'public_id' => $publicId,
                    'signature' => $this->signature($params),
                ]),
                'timeout' => 30,
                'ignore_errors' => true,
            ],
        ]);
        $body = @file_get_contents('https://api.cloudinary.com/v1_1/' . rawurlencode($this->cloudName) . '/image/destroy', false, $ctx);
        $decoded = json_decode((string)$body, true);
        return ['ok' => is_array($decoded), 'data' => $decoded];
    }
}
