<?php
declare(strict_types=1);

/**
 * cPanel / WHM Server Provisioning Module (JSON-API v1).
 */

function cpanel_TestConnection(array $params): array
{
    $res = cpanel_request($params, '/json-api/version?api.version=1');
    if ($res['ok']) {
        return ['success' => true, 'message' => 'Connected to WHM/cPanel (' . ($res['data']['data']['version'] ?? 'OK') . ').'];
    }
    return ['success' => false, 'error' => $res['error'] ?? 'WHM connection failed.'];
}

function cpanel_CreateAccount(array $params): string
{
    $res = cpanel_request($params, '/json-api/createacct?' . http_build_query([
        'api.version' => 1,
        'username'    => $params['username'] ?? '',
        'domain'      => $params['domain'] ?? '',
        'password'    => $params['password'] ?? '',
        'contactemail'=> $params['client_email'] ?? '',
        'plan'        => $params['package'] ?? 'default',
    ]));
    return $res['ok'] ? 'success' : ($res['error'] ?? 'cPanel CreateAccount failed');
}

function cpanel_SuspendAccount(array $params): string
{
    $res = cpanel_request($params, '/json-api/suspendacct?' . http_build_query([
        'api.version' => 1,
        'user'        => $params['username'] ?? '',
        'reason'      => $params['suspend_reason'] ?? 'Overdue payment',
    ]));
    return $res['ok'] ? 'success' : ($res['error'] ?? 'cPanel SuspendAccount failed');
}

function cpanel_UnsuspendAccount(array $params): string
{
    $res = cpanel_request($params, '/json-api/unsuspendacct?' . http_build_query([
        'api.version' => 1,
        'user'        => $params['username'] ?? '',
    ]));
    return $res['ok'] ? 'success' : ($res['error'] ?? 'cPanel UnsuspendAccount failed');
}

function cpanel_TerminateAccount(array $params): string
{
    $res = cpanel_request($params, '/json-api/removeacct?' . http_build_query([
        'api.version' => 1,
        'user'        => $params['username'] ?? '',
    ]));
    return $res['ok'] ? 'success' : ($res['error'] ?? 'cPanel TerminateAccount failed');
}

function cpanel_ChangePassword(array $params): string
{
    $res = cpanel_request($params, '/json-api/passwd?' . http_build_query([
        'api.version' => 1,
        'user'        => $params['username'] ?? '',
        'password'    => $params['new_password'] ?? '',
    ]));
    return $res['ok'] ? 'success' : ($res['error'] ?? 'cPanel ChangePassword failed');
}

function cpanel_ClientAreaLogin(array $params): array
{
    $host = (string) ($params['server_hostname'] ?? '');
    if ($host === '') {
        return ['error' => 'Server hostname not configured.'];
    }
    $res = cpanel_request($params, '/json-api/create_user_session?' . http_build_query([
        'api.version' => 1,
        'user'        => $params['username'] ?? '',
        'service'     => 'cpaneld',
    ]));
    $url = $res['data']['data']['url'] ?? sprintf('https://%s:2083/', $host);
    return ['url' => $url, 'label' => 'Login to cPanel'];
}

function cpanel_request(array $params, string $path): array
{
    $scheme = !empty($params['server_ssl']) ? 'https' : 'http';
    $host   = (string) ($params['server_hostname'] ?? '');
    $port   = (int) ($params['server_port'] ?? 2087);
    $token  = (string) ($params['server_token'] ?? '');
    $user   = (string) ($params['server_user'] ?? 'root');

    if ($host === '') {
        return ['ok' => false, 'error' => 'Server hostname is missing.'];
    }

    $ch = curl_init(sprintf('%s://%s:%d%s', $scheme, $host, $port, $path));
    if ($ch === false) {
        return ['ok' => false, 'error' => 'cURL initialization failed.'];
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_HTTPHEADER     => ["Authorization: whm {$user}:{$token}"],
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) {
        return ['ok' => false, 'error' => $err];
    }
    $dec = json_decode((string) $raw, true);
    $metaOk = (int) ($dec['metadata']['result'] ?? 0) === 1;
    if ($code >= 200 && $code < 300 && $metaOk) {
        return ['ok' => true, 'data' => $dec];
    }
    return ['ok' => false, 'error' => (string) ($dec['metadata']['reason'] ?? "HTTP {$code}")];
}
