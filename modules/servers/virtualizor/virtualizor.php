<?php
declare(strict_types=1);

/**
 * Virtualizor VPS Provisioning Module.
 */

function virtualizor_TestConnection(array $params): array
{
    $res = virtualizor_request($params, 'vs');
    return $res['ok']
        ? ['success' => true, 'message' => 'Connected to Virtualizor node successfully.']
        : ['success' => false, 'error' => $res['error'] ?? 'Virtualizor connection failed.'];
}

function virtualizor_CreateAccount(array $params): string
{
    $res = virtualizor_request($params, 'addvs', [
        'addvs'     => 1,
        'hostname'  => $params['domain'] ?? 'vps.local',
        'rootpass'  => $params['password'] ?? '',
        'user_email'=> $params['client_email'] ?? '',
        'plan'      => $params['package'] ?? '',
    ]);
    return $res['ok'] ? 'success' : ($res['error'] ?? 'Virtualizor CreateAccount failed');
}

function virtualizor_SuspendAccount(array $params): string
{
    $res = virtualizor_request($params, 'vs', ['suspend' => $params['service_id'] ?? 0]);
    return $res['ok'] ? 'success' : ($res['error'] ?? 'Virtualizor SuspendAccount failed');
}

function virtualizor_UnsuspendAccount(array $params): string
{
    $res = virtualizor_request($params, 'vs', ['unsuspend' => $params['service_id'] ?? 0]);
    return $res['ok'] ? 'success' : ($res['error'] ?? 'Virtualizor UnsuspendAccount failed');
}

function virtualizor_TerminateAccount(array $params): string
{
    $res = virtualizor_request($params, 'vs', ['delete' => $params['service_id'] ?? 0]);
    return $res['ok'] ? 'success' : ($res['error'] ?? 'Virtualizor TerminateAccount failed');
}

function virtualizor_request(array $params, string $act, array $post = []): array
{
    $scheme = !empty($params['server_ssl']) ? 'https' : 'http';
    $host   = (string) ($params['server_hostname'] ?? '');
    $port   = (int) ($params['server_port'] ?? 4085);
    $key    = (string) ($params['server_user'] ?? '');
    $pass   = (string) ($params['server_token'] ?? '');

    if ($host === '') {
        return ['ok' => false, 'error' => 'Hostname missing.'];
    }
    $url = sprintf('%s://%s:%d/index.php?act=%s&api=json&adminapikey=%s&adminapipass=%s', $scheme, $host, $port, urlencode($act), urlencode($key), urlencode($pass));
    $ch = curl_init($url);
    if ($ch === false) {
        return ['ok' => false, 'error' => 'cURL init failed.'];
    }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20]);
    if (!empty($post)) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
    }
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) {
        return ['ok' => false, 'error' => $err];
    }
    $dec = json_decode((string) $raw, true);
    if ($code >= 200 && $code < 300 && empty($dec['error'])) {
        return ['ok' => true, 'data' => $dec];
    }
    return ['ok' => false, 'error' => is_array($dec['error'] ?? null) ? implode(', ', $dec['error']) : "HTTP {$code}"];
}
