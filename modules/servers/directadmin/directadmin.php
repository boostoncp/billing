<?php
declare(strict_types=1);

/**
 * DirectAdmin Server Provisioning Module.
 */

function directadmin_TestConnection(array $params): array
{
    $res = directadmin_request($params, '/CMD_API_SHOW_RESELLER_IPS');
    return $res['ok']
        ? ['success' => true, 'message' => 'Connected to DirectAdmin successfully.']
        : ['success' => false, 'error' => $res['error'] ?? 'DirectAdmin connection failed.'];
}

function directadmin_CreateAccount(array $params): string
{
    $res = directadmin_request($params, '/CMD_API_ACCOUNT_USER', [
        'action'   => 'create',
        'add'      => 'Submit',
        'username' => $params['username'] ?? '',
        'email'    => $params['client_email'] ?? '',
        'passwd'   => $params['password'] ?? '',
        'passwd2'  => $params['password'] ?? '',
        'domain'   => $params['domain'] ?? '',
        'package'  => $params['package'] ?? 'default',
        'notify'   => 'no',
    ]);
    return $res['ok'] ? 'success' : ($res['error'] ?? 'DirectAdmin CreateAccount failed');
}

function directadmin_SuspendAccount(array $params): string
{
    $res = directadmin_request($params, '/CMD_API_SELECT_USERS', [
        'location'  => 'CMD_SELECT_USERS',
        'suspend'   => 'Suspend',
        'select0'   => $params['username'] ?? '',
    ]);
    return $res['ok'] ? 'success' : ($res['error'] ?? 'DirectAdmin SuspendAccount failed');
}

function directadmin_UnsuspendAccount(array $params): string
{
    $res = directadmin_request($params, '/CMD_API_SELECT_USERS', [
        'location'  => 'CMD_SELECT_USERS',
        'suspend'   => 'Unsuspend',
        'select0'   => $params['username'] ?? '',
    ]);
    return $res['ok'] ? 'success' : ($res['error'] ?? 'DirectAdmin UnsuspendAccount failed');
}

function directadmin_TerminateAccount(array $params): string
{
    $res = directadmin_request($params, '/CMD_API_SELECT_USERS', [
        'confirmed' => 'Confirm',
        'delete'    => 'yes',
        'select0'   => $params['username'] ?? '',
    ]);
    return $res['ok'] ? 'success' : ($res['error'] ?? 'DirectAdmin TerminateAccount failed');
}

function directadmin_request(array $params, string $endpoint, array $post = []): array
{
    $scheme = !empty($params['server_ssl']) ? 'https' : 'http';
    $host   = (string) ($params['server_hostname'] ?? '');
    $port   = (int) ($params['server_port'] ?? 2222);
    $user   = (string) ($params['server_user'] ?? 'admin');
    $token  = (string) ($params['server_token'] ?? '');

    if ($host === '') {
        return ['ok' => false, 'error' => 'Hostname missing.'];
    }
    $ch = curl_init(sprintf('%s://%s:%d%s', $scheme, $host, $port, $endpoint));
    if ($ch === false) {
        return ['ok' => false, 'error' => 'cURL init failed.'];
    }
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_USERPWD        => $user . ':' . $token,
    ]);
    if (!empty($post)) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) {
        return ['ok' => false, 'error' => $err];
    }
    parse_str((string) $raw, $parsed);
    if ($code >= 200 && $code < 300 && empty($parsed['error'])) {
        return ['ok' => true, 'data' => $parsed];
    }
    return ['ok' => false, 'error' => (string) ($parsed['details'] ?? $parsed['text'] ?? "HTTP {$code}")];
}
