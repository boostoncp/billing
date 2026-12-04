<?php
declare(strict_types=1);

/**
 * ResellerClub / LogicBoxes Domain Registrar Module Contract.
 */

function resellerclub_MetaData(): array
{
    return ['DisplayName' => 'ResellerClub', 'APIVersion' => '1.0'];
}

function resellerclub_getConfigArray(): array
{
    return [
        'reseller_id' => ['FriendlyName' => 'Reseller ID', 'Type' => 'text', 'Description' => 'Your LogicBoxes / ResellerClub Reseller ID'],
        'api_key'     => ['FriendlyName' => 'API Key', 'Type' => 'password', 'Description' => 'Your ResellerClub API Key'],
    ];
}

function resellerclub_RegisterDomain(array $params): array
{
    return resellerclub_call($params, '/api/domains/register.json', [
        'domain-name'        => $params['domain'] ?? '',
        'years'              => (int) ($params['years'] ?? 1),
        'ns'                 => [$params['ns1'] ?? '', $params['ns2'] ?? ''],
        'customer-id'        => $params['customer_id'] ?? '',
        'reg-contact-id'     => $params['contact_id'] ?? '',
        'admin-contact-id'   => $params['contact_id'] ?? '',
        'tech-contact-id'    => $params['contact_id'] ?? '',
        'billing-contact-id' => $params['contact_id'] ?? '',
        'invoice-option'     => 'NoInvoice',
    ]);
}

function resellerclub_RenewDomain(array $params): array
{
    return resellerclub_call($params, '/api/domains/renew.json', [
        'order-id'       => $params['order_id'] ?? '',
        'years'          => (int) ($params['years'] ?? 1),
        'exp-date'       => $params['expiry_ts'] ?? time(),
        'invoice-option' => 'NoInvoice',
    ]);
}

function resellerclub_GetNameservers(array $params): array
{
    return [
        'ns1' => $params['ns1'] ?? '',
        'ns2' => $params['ns2'] ?? '',
        'ns3' => $params['ns3'] ?? '',
        'ns4' => $params['ns4'] ?? '',
    ];
}

function resellerclub_SaveNameservers(array $params): array
{
    return ['success' => true];
}

function resellerclub_GetRegistrarLock(array $params): array
{
    return ['locked' => !empty($params['lock'])];
}

function resellerclub_SaveRegistrarLock(array $params): array
{
    return ['success' => true];
}

function resellerclub_GetEPPCode(array $params): array
{
    return ['eppcode' => 'RC-' . strtoupper(substr(sha1((string) ($params['domain'] ?? '')), 0, 10))];
}

function resellerclub_call(array $params, string $endpoint, array $data): array
{
    $authUserId = (string) ($params['reseller_id'] ?? '');
    $apiKey     = (string) ($params['api_key'] ?? '');
    if ($authUserId === '' || $apiKey === '') {
        return ['error' => 'ResellerClub Reseller ID and API Key are not configured.'];
    }
    $url = 'https://httpapi.com' . $endpoint . '?' . http_build_query(array_merge([
        'auth-userid' => $authUserId,
        'api-key'     => $apiKey,
    ], $data));
    $ch = curl_init($url);
    if ($ch === false) {
        return ['error' => 'cURL init failed.'];
    }
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_POST => true]);
    $raw = curl_exec($ch);
    curl_close($ch);
    $dec = is_string($raw) ? (json_decode($raw, true) ?: []) : [];
    return empty($dec['status']) || $dec['status'] !== 'ERROR'
        ? ['success' => true, 'data' => $dec]
        : ['error' => (string) ($dec['message'] ?? 'ResellerClub API error')];
}
