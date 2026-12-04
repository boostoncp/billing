<?php
declare(strict_types=1);

/**
 * Native BoostonCP Server Provisioning Module for Booston Billing.
 */

function boostoncp_MetaData(): array
{
    return [
        'DisplayName'    => 'BoostonCP',
        'APIVersion'     => '1.0',
        'DefaultSSLPort' => 8443,
    ];
}

function boostoncp_TestConnection(array $params): array
{
    $res = boostoncp_request($params, '/api/v1/system/ping', [], 'GET');
    if ($res['ok']) {
        return ['success' => true, 'message' => 'Connected to BoostonCP successfully.'];
    }
    return ['success' => false, 'error' => $res['error'] ?? 'Connection failed.'];
}

function boostoncp_CreateAccount(array $params): string
{
    $res = boostoncp_request($params, '/api/v1/accounts/create', [
        'domain'   => $params['domain'] ?? '',
        'username' => $params['username'] ?? '',
        'password' => $params['password'] ?? '',
        'email'    => $params['client_email'] ?? '',
        'package'  => $params['package'] ?? 'default',
    ]);
    return $res['ok'] ? 'success' : ($res['error'] ?? 'BoostonCP CreateAccount failed');
}

function boostoncp_SuspendAccount(array $params): string
{
    $res = boostoncp_request($params, '/api/v1/accounts/suspend', [
        'username' => $params['username'] ?? '',
        'reason'   => $params['suspend_reason'] ?? 'Overdue payment',
    ]);
    return $res['ok'] ? 'success' : ($res['error'] ?? 'BoostonCP SuspendAccount failed');
}

function boostoncp_UnsuspendAccount(array $params): string
{
    $res = boostoncp_request($params, '/api/v1/accounts/unsuspend', [
        'username' => $params['username'] ?? '',
    ]);
    return $res['ok'] ? 'success' : ($res['error'] ?? 'BoostonCP UnsuspendAccount failed');
}

function boostoncp_TerminateAccount(array $params): string
{
    $res = boostoncp_request($params, '/api/v1/accounts/terminate', [
        'username' => $params['username'] ?? '',
    ]);
    return $res['ok'] ? 'success' : ($res['error'] ?? 'BoostonCP TerminateAccount failed');
}

function boostoncp_ChangePassword(array $params): string
{
    $res = boostoncp_request($params, '/api/v1/accounts/password', [
        'username' => $params['username'] ?? '',
        'password' => $params['new_password'] ?? '',
    ]);
    return $res['ok'] ? 'success' : ($res['error'] ?? 'BoostonCP ChangePassword failed');
}

function boostoncp_ClientAreaLogin(array $params): array
{
    $scheme = !empty($params['server_ssl']) ? 'https' : 'http';
    $host   = (string) ($params['server_hostname'] ?? '');
    $port   = (int) ($params['server_port'] ?? 8443);
    if ($host === '') {
        return ['error' => 'Server hostname not configured.'];
    }
    return ['url' => sprintf('%s://%s:%d/', $scheme, $host, $port), 'label' => 'Login to BoostonCP'];
}

function boostoncp_request(array $params, string $endpoint, array $payload = [], string $method = 'POST'): array
{
    $scheme = !empty($params['server_ssl']) ? 'https' : 'http';
    $host   = (string) ($params['server_hostname'] ?? '');
    $port   = (int) ($params['server_port'] ?? 8443);
    $token  = (string) ($params['server_token'] ?? '');

    if ($host === '') {
        return ['ok' => false, 'error' => 'Server hostname is missing.'];
    }

    $url = sprintf('%s://%s:%d%s', $scheme, $host, $port, $endpoint);
    $ch = curl_init($url);
    if ($ch === false) {
        return ['ok' => false, 'error' => 'cURL initialization failed.'];
    }

    $headers = [
        'Accept: application/json',
        'Content-Type: application/json',
    ];
    if ($token !== '') {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    }

    $body = curl_exec($ch);
    $err  = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body === false) {
        return ['ok' => false, 'error' => 'cURL error: ' . $err];
    }

    $decoded = json_decode((string) $body, true);
    if ($code >= 200 && $code < 300 && (is_array($decoded) ? ($decoded['success'] ?? true) : true)) {
        return ['ok' => true, 'data' => $decoded];
    }

    return ['ok' => false, 'error' => is_array($decoded) ? (string) ($decoded['message'] ?? $decoded['error'] ?? "HTTP {$code}") : "HTTP {$code}"];
}
