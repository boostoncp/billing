<?php
declare(strict_types=1);

/**
 * Native BoostonCP Server Provisioning Module for Booston Billing
 * Compatible with official BoostonCP WHMCS API (/api/whmcs.php).
 */

function boostoncp_MetaData(): array
{
    return [
        'DisplayName'       => 'BoostonCP',
        'APIVersion'        => '1.1',
        'DefaultNonSSLPort' => 2086,
        'DefaultSSLPort'    => 2087,
    ];
}

function boostoncp_execute_curl(string $url, array $postData, string $apiKey, bool $verifySsl, ?int $ipResolve = null): array
{
    $ch = curl_init();
    if ($ch === false) {
        return ['errno' => -1, 'error' => 'cURL initialization failed.', 'http_code' => 0, 'redirect_url' => '', 'body' => ''];
    }

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);

    if ($ipResolve !== null) {
        curl_setopt($ch, CURLOPT_IPRESOLVE, $ipResolve);
    }

    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $verifySsl);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $verifySsl ? 2 : 0);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_USERAGENT, 'BoostonCP-API');

    $headers = ['Accept: application/json'];
    if ($apiKey !== '') {
        $headers[] = 'X-Booston-API-Key: ' . $apiKey;
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    if (!empty($postData)) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    }

    $rawResponse = curl_exec($ch);
    $errno       = curl_errno($ch);
    $error       = curl_error($ch);
    $httpCode    = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize  = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $redirectUrl = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
    curl_close($ch);

    $body = '';
    if ($rawResponse !== false) {
        $hdrs = substr((string) $rawResponse, 0, $headerSize);
        $body = substr((string) $rawResponse, $headerSize);
        if ($redirectUrl === '' && preg_match('/^Location:\s*(.+)$/im', $hdrs, $m)) {
            $redirectUrl = trim($m[1]);
        }
    }

    return [
        'errno'        => $errno,
        'error'        => $error,
        'http_code'    => $httpCode,
        'redirect_url' => $redirectUrl,
        'body'         => $body,
    ];
}

function boostoncp_call_api(array $params, string $action, array $postData = []): array
{
    $serverHost = trim((string) ($params['server_hostname'] ?? ''));
    $serverIp   = trim((string) ($params['server_ip'] ?? ''));
    $host       = $serverHost !== '' ? $serverHost : $serverIp;
    $port       = !empty($params['server_port']) ? trim((string) $params['server_port']) : '2087';

    if (substr_count($host, ':') === 1) {
        $parts = explode(':', $host);
        $host  = trim($parts[0]);
        $port  = trim($parts[1]);
    }

    $protocol = 'https';
    if (isset($params['server_ssl']) && !$params['server_ssl']) {
        if (!in_array((string) $port, ['2087', '2083', '2085'], true)) {
            $protocol = 'http';
        }
    }

    $apiKey = trim((string) ($params['server_token'] ?? ''));
    if ($host === '') {
        return ['status' => 'error', 'message' => 'Server hostname or IP address is missing.'];
    }
    if ($apiKey === '') {
        return ['status' => 'error', 'message' => 'BoostonCP API Token is missing.'];
    }

    $buildUrl = static function (string $proto, string $targetHost, string $targetPort) use ($action, $apiKey): string {
        return "{$proto}://{$targetHost}:{$targetPort}/api/whmcs.php?action=" . urlencode($action) . '&api_key=' . urlencode($apiKey);
    };

    $url       = $buildUrl($protocol, $host, $port);
    $verifySsl = ($protocol === 'https') && !filter_var($host, FILTER_VALIDATE_IP);
    $res       = boostoncp_execute_curl($url, $postData, $apiKey, $verifySsl);

    if ($res['errno'] === 0 && $res['http_code'] >= 300 && $res['http_code'] < 400 && $res['redirect_url'] !== '') {
        $redirHost   = (string) parse_url($res['redirect_url'], PHP_URL_HOST);
        $redirVerify = str_starts_with($res['redirect_url'], 'https://') && $redirHost !== '' && !filter_var($redirHost, FILTER_VALIDATE_IP);
        $url         = $res['redirect_url'];
        $res         = boostoncp_execute_curl($url, $postData, $apiKey, $redirVerify);
        if ($res['errno'] !== 0 && $redirVerify && in_array($res['errno'], [35, 51, 58, 60, 77, 83], true)) {
            $res = boostoncp_execute_curl($url, $postData, $apiKey, false);
        }
    }

    if ($res['errno'] !== 0 && $verifySsl && in_array($res['errno'], [35, 51, 58, 60, 77, 83], true)) {
        $res = boostoncp_execute_curl($url, $postData, $apiKey, false);
    }

    $ipResolveV4 = defined('CURL_IPRESOLVE_V4') ? CURL_IPRESOLVE_V4 : null;
    if ($res['errno'] !== 0 && !filter_var($host, FILTER_VALIDATE_IP) && $ipResolveV4 !== null && in_array($res['errno'], [6, 7, 28, 35], true)) {
        $resV4 = boostoncp_execute_curl($url, $postData, $apiKey, $verifySsl, $ipResolveV4);
        if ($resV4['errno'] !== 0 && $verifySsl && in_array($resV4['errno'], [35, 51, 58, 60, 77, 83], true)) {
            $resV4 = boostoncp_execute_curl($url, $postData, $apiKey, false, $ipResolveV4);
        }
        if ($resV4['errno'] === 0) {
            $res = $resV4;
        }
    }

    if (in_array($res['errno'], [6, 7, 28], true) && $serverIp !== '' && $host !== $serverIp) {
        $ipTarget        = (str_contains($serverIp, ':') && !str_contains($serverIp, '[')) ? "[{$serverIp}]" : $serverIp;
        $url             = $buildUrl($protocol, $ipTarget, $port);
        $directIpResolve = (filter_var($serverIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && $ipResolveV4 !== null) ? $ipResolveV4 : null;
        $res             = boostoncp_execute_curl($url, $postData, $apiKey, false, $directIpResolve);
    }

    if ($res['errno'] !== 0) {
        return ['status' => 'error', 'message' => 'cURL Error: ' . $res['error']];
    }

    $decoded = json_decode($res['body'], true);
    if (is_array($decoded)) {
        return $decoded;
    }

    return ['status' => 'error', 'message' => 'Invalid Response (HTTP ' . $res['http_code'] . ')'];
}

function boostoncp_TestConnection(array $params): array
{
    $res = boostoncp_call_api($params, 'test');
    if (($res['status'] ?? '') === 'success') {
        $host = $res['hostname'] ?? ($params['server_hostname'] ?? '');
        $ns   = !empty($res['nameservers']) && is_array($res['nameservers']) ? implode(', ', $res['nameservers']) : '';
        $msg  = 'Connected to BoostonCP successfully! Hostname: ' . $host . ($ns !== '' ? " | NS: {$ns}" : '');
        return ['success' => true, 'message' => $msg, 'data' => $res];
    }
    return ['success' => false, 'error' => (string) ($res['message'] ?? 'Connection failed.')];
}

function boostoncp_CreateAccount(array $params): string
{
    $res = boostoncp_call_api($params, 'create', [
        'username'   => trim((string) ($params['username'] ?? '')),
        'password'   => (string) ($params['password'] ?? ''),
        'email'      => (string) ($params['client_email'] ?? ''),
        'domain'     => trim((string) ($params['domain'] ?? '')),
        'package_id' => (string) ($params['package'] ?? ''),
    ]);
    return ($res['status'] ?? '') === 'success' ? 'success' : (string) ($res['message'] ?? 'BoostonCP CreateAccount failed.');
}

function boostoncp_SuspendAccount(array $params): string
{
    $post = [
        'username' => trim((string) ($params['username'] ?? '')),
        'domain'   => trim((string) ($params['domain'] ?? '')),
    ];
    if (!empty($params['suspend_reason'])) {
        $post['reason'] = (string) $params['suspend_reason'];
    }
    $res = boostoncp_call_api($params, 'suspend', $post);
    return ($res['status'] ?? '') === 'success' ? 'success' : (string) ($res['message'] ?? 'BoostonCP SuspendAccount failed.');
}

function boostoncp_UnsuspendAccount(array $params): string
{
    $res = boostoncp_call_api($params, 'unsuspend', [
        'username' => trim((string) ($params['username'] ?? '')),
        'domain'   => trim((string) ($params['domain'] ?? '')),
    ]);
    return ($res['status'] ?? '') === 'success' ? 'success' : (string) ($res['message'] ?? 'BoostonCP UnsuspendAccount failed.');
}

function boostoncp_TerminateAccount(array $params): string
{
    $res = boostoncp_call_api($params, 'terminate', [
        'username' => trim((string) ($params['username'] ?? '')),
        'domain'   => trim((string) ($params['domain'] ?? '')),
    ]);
    return ($res['status'] ?? '') === 'success' ? 'success' : (string) ($res['message'] ?? 'BoostonCP TerminateAccount failed.');
}

function boostoncp_ChangePackage(array $params): string
{
    $res = boostoncp_call_api($params, 'change_package', [
        'username'   => trim((string) ($params['username'] ?? '')),
        'domain'     => trim((string) ($params['domain'] ?? '')),
        'package_id' => (string) ($params['package'] ?? ''),
    ]);
    return ($res['status'] ?? '') === 'success' ? 'success' : (string) ($res['message'] ?? 'BoostonCP ChangePackage failed.');
}

function boostoncp_ChangePassword(array $params): string
{
    $res = boostoncp_call_api($params, 'change_password', [
        'username' => trim((string) ($params['username'] ?? '')),
        'domain'   => trim((string) ($params['domain'] ?? '')),
        'password' => (string) ($params['new_password'] ?? ''),
    ]);
    return ($res['status'] ?? '') === 'success' ? 'success' : (string) ($res['message'] ?? 'BoostonCP ChangePassword failed.');
}

function boostoncp_ClientAreaLogin(array $params): array
{
    $res = boostoncp_call_api($params, 'user_login', [
        'username' => trim((string) ($params['username'] ?? '')),
        'domain'   => trim((string) ($params['domain'] ?? '')),
    ]);
    if (($res['status'] ?? '') === 'success' && !empty($res['login_url'])) {
        return ['url' => (string) $res['login_url'], 'label' => 'Login to BoostonCP'];
    }
    return ['error' => (string) ($res['message'] ?? 'Failed to generate BoostonCP login URL.')];
}

function boostoncp_AdminSingleSignOn(array $params): array
{
    $res = boostoncp_call_api($params, 'admin_login');
    if (($res['status'] ?? '') === 'success' && !empty($res['login_url'])) {
        return ['success' => true, 'url' => (string) $res['login_url']];
    }
    return ['success' => false, 'error' => (string) ($res['message'] ?? 'Failed to generate BoostonCP Admin SSO URL.')];
}

function boostoncp_GetRemoteMetaData(array $params): array
{
    $res = boostoncp_call_api($params, 'get_stats');
    if (($res['status'] ?? '') !== 'success') {
        return ['success' => false, 'error' => (string) ($res['message'] ?? 'Unable to fetch server stats.')];
    }
    $load = isset($res['load_avg']) && is_array($res['load_avg']) ? $res['load_avg'] : [];
    return [
        'success'            => true,
        'accounts'           => (int) ($res['total_accounts'] ?? 0),
        'active_accounts'    => (int) ($res['active_accounts'] ?? 0),
        'suspended_accounts' => (int) ($res['suspended_accounts'] ?? 0),
        'panel_version'      => trim((string) ($res['panel_version'] ?? '')),
        'load_1'             => isset($load[0]) ? (string) $load[0] : '',
        'disk_used_gb'       => (float) ($res['disk_used_gb'] ?? 0),
        'disk_total_gb'      => (float) ($res['disk_total_gb'] ?? 0),
        'disk_percent'       => (float) ($res['disk_percent'] ?? 0),
        'fetched_at'         => date('Y-m-d H:i:s'),
    ];
}

function boostoncp_ListPackages(array $params): array
{
    $res = boostoncp_call_api($params, 'list_packages');
    if (($res['status'] ?? '') !== 'success' || !is_array($res['packages'] ?? null)) {
        return ['success' => false, 'error' => (string) ($res['message'] ?? 'Unable to fetch packages.')];
    }
    return ['success' => true, 'packages' => $res['packages']];
}

function boostoncp_ListAccounts(array $params): array
{
    $res = boostoncp_call_api($params, 'list_users');
    if (($res['status'] ?? '') !== 'success' || !is_array($res['accounts'] ?? null)) {
        return ['success' => false, 'error' => (string) ($res['message'] ?? 'Failed to retrieve account list from BoostonCP.')];
    }

    $defaultIp = trim((string) ($res['server_ip'] ?? ($params['server_ip'] ?? '')));
    $accounts = [];
    foreach ($res['accounts'] as $acc) {
        if (!is_array($acc)) {
            continue;
        }
        $username = trim((string) ($acc['username'] ?? ''));
        $domain   = trim((string) ($acc['domain'] ?? ''));
        if ($username === '' && $domain === '') {
            continue;
        }
        $createdRaw = trim((string) ($acc['created'] ?? ''));
        $ts = $createdRaw !== '' ? @strtotime($createdRaw) : false;
        $statusRaw = strtolower(trim((string) ($acc['status'] ?? 'active')));

        $accounts[] = [
            'username'     => $username,
            'domain'       => $domain,
            'email'        => trim((string) ($acc['email'] ?? '')),
            'package_id'   => trim((string) ($acc['package_id'] ?? ($acc['package'] ?? ''))),
            'package_name' => trim((string) ($acc['package_name'] ?? ($acc['product'] ?? ''))),
            'primary_ip'   => trim((string) ($acc['primaryip'] ?? '')) ?: $defaultIp,
            'status'       => $statusRaw === 'suspended' ? 'Suspended' : 'Active',
            'created'      => $ts ? date('Y-m-d', $ts) : substr($createdRaw, 0, 10),
        ];
    }
    return ['success' => true, 'accounts' => $accounts];
}
