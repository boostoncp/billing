<?php

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

/**
 * Define module configuration options.
 *
 * @return array
 */
function porkbun_getConfigArray()
{
    return [
        'FriendlyName' => [
            'Type' => 'System',
            'Value' => 'Porkbun Nameserver Module',
        ],
        'apikey' => [
            'Type' => 'text',
            'Size' => '25',
            'Default' => '',
            'Description' => 'Enter your Porkbun API Key here',
        ],
        'secretapikey' => [
            'Type' => 'password',
            'Size' => '25',
            'Default' => '',
            'Description' => 'Enter your Porkbun Secret API Key here',
        ],
        'testmode' => [
            'Type' => 'yesno',
            'Description' => 'Tick to enable test mode',
        ],
    ];
}

function porkbun_apiCall($params, $endpoint, $data = []) {
    $apiUrl = 'https://api.porkbun.com/api/json/v3/' . $endpoint;

    if ($params['testmode'] == 'on') {
        $apiUrl = 'https://api-staging.porkbun.com/api/json/v3/' . $endpoint;
    }

    $postData = [
        'secretapikey' => $params['secretapikey'],
        'apikey' => $params['apikey'],
    ];

    // Merge additional data for the specific endpoint
    $postData = array_merge($postData, $data);

    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json',
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    // Log raw response and cURL info to a file
    $logContent = "Timestamp: " . date('Y-m-d H:i:s') . "\n";
    $logContent .= "Endpoint: " . $endpoint . "\n";
    $logContent .= "Request Data: " . json_encode($postData) . "\n";
    $logContent .= "cURL Error: " . $error . "\n";
    $logContent .= "HTTP Code: " . $httpCode . "\n";
    $logContent .= "Raw Response: " . $response . "\n\n";
    file_put_contents(__DIR__ . '/porkbun_api_response.log', $logContent, FILE_APPEND);

    if ($response === false) {
        return ['status' => 'ERROR', 'message' => 'cURL Error: ' . $error];
    }

    $decodedResponse = json_decode($response, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        return ['status' => 'ERROR', 'message' => 'JSON Decode Error: ' . json_last_error_msg() . ' Response: ' . $response];
    }

    // Basic check for API-level errors
    if (isset($decodedResponse['status']) && $decodedResponse['status'] === 'ERROR') {
        return ['status' => 'ERROR', 'message' => $decodedResponse['message'] ?? 'Porkbun API Error'];
    }

    return $decodedResponse;
}

/**
 * Get nameserver values for a domain.
 *
 * @param array $params Common module parameters.
 * @return array
 */
function porkbun_GetNameservers($params)
{
    $domain = $params['domain'];

    $response = porkbun_apiCall($params, 'domain/getNs/' . $domain);

    if (isset($response['status']) && $response['status'] === 'SUCCESS') {
        $nameservers = $response['ns'];
        // Ensure nameservers array always has 5 elements
        $ns1 = $nameservers[0] ?? '';
        $ns2 = $nameservers[1] ?? '';
        $ns3 = $nameservers[2] ?? '';
        $ns4 = $nameservers[3] ?? '';
        $ns5 = $nameservers[4] ?? '';

        $returnedData = [
            'ns1' => $ns1,
            'ns2' => $ns2,
            'ns3' => $ns3,
            'ns4' => $ns4,
            'ns5' => $ns5,
        ];
        error_log("porkbun_GetNameservers returned: " . print_r($returnedData, true));
        return $returnedData;
    } else {
        logModuleCall(
            'porkbun',
            'GetNameservers',
            $params,
            $response,
            $response,
            ['secretapikey' => $params['secretapikey']]
        );
        $returnedError = ['error' => $response['message'] ?? 'Failed to retrieve nameservers'];
        error_log("porkbun_GetNameservers error: " . print_r($returnedError, true));
        return $returnedError;
    }
}

/**
 * Save nameserver values for a domain.
 *
 * @param array $params Common module parameters.
 * @return array
 */
function porkbun_SaveNameservers($params)
{
    $domain = $params['domain'];
    $ns1 = $params['ns1'];
    $ns2 = $params['ns2'];
    $ns3 = $params['ns3'];
    $ns4 = $params['ns4'];
    $ns5 = $params['ns5'];

    $nameservers = array_filter([$ns1, $ns2, $ns3, $ns4, $ns5]); // Filter out empty ones

    $response = porkbun_apiCall($params, 'domain/updateNs/' . $domain, [
        'ns' => $nameservers, // Porkbun expects an array of nameservers
    ]);

    if (isset($response['status']) && $response['status'] === 'SUCCESS') {
        $returnedData = ['success' => true];
        error_log("porkbun_SaveNameservers returned: " . print_r($returnedData, true));
        return $returnedData;
    } else {
        logModuleCall(
            'porkbun',
            'SaveNameservers',
            $params,
            $response,
            $response,
            ['secretapikey' => $params['secretapikey']]
        );
        $returnedError = ['error' => $response['message'] ?? 'Failed to save nameservers'];
        error_log("porkbun_SaveNameservers error: " . print_r($returnedError, true));
        return $returnedError;
    }
}

function porkbun_SaveDNS($params) {
    $domain = $params['domain'];
    $nameservers = $params['nameservers'];

    // First, get the existing records
    $existingRecordsResponse = porkbun_apiCall($params, 'dns/retrieve/' . $domain);
    if (!isset($existingRecordsResponse['status']) || $existingRecordsResponse['status'] !== 'SUCCESS') {
        return ['error' => $existingRecordsResponse['message'] ?? 'Failed to retrieve existing DNS records'];
    }
    $existingRecords = $existingRecordsResponse['records'];

    // Get the records from WHMCS
    $whmcsRecords = $params['dnsrecords'];

    // Loop through the WHMCS records and create/update them
    foreach ($whmcsRecords as $whmcsRecord) {
        $recordExists = false;
        foreach ($existingRecords as $existingRecord) {
            if ($existingRecord['name'] == ($whmcsRecord['hostname'] ?? '') && $existingRecord['type'] == $whmcsRecord['type']) {
                // Record exists, so we need to update it
                $recordExists = true;
                if ($existingRecord['content'] != ($whmcsRecord['address'] ?? '') || $existingRecord['prio'] != ($whmcsRecord['priority'] ?? null)) {
                    $updateData = [
                        'name' => $whmcsRecord['hostname'] ?? '',
                        'type' => $whmcsRecord['type'],
                        'content' => $whmcsRecord['address'] ?? '',
                        'prio' => $whmcsRecord['priority'] ?? null,
                    ];
                    porkbun_apiCall($params, 'dns/edit/' . $domain . '/' . $existingRecord['id'], $updateData);
                }
                break;
            }
        }

        if (!$recordExists) {
            // Record does not exist, so we need to create it
            $createData = [
                'name' => $whmcsRecord['hostname'] ?? '',
                'type' => $whmcsRecord['type'],
                'content' => $whmcsRecord['address'] ?? '',
                'prio' => $whmcsRecord['priority'] ?? null,
            ];
            porkbun_apiCall($params, 'dns/create/' . $domain, $createData);
        }
    }

    // Loop through the existing records and delete any that are not in the WHMCS records
    foreach ($existingRecords as $existingRecord) {
        $recordFound = false;
        foreach ($whmcsRecords as $whmcsRecord) {
            if ($existingRecord['name'] == $whmcsRecord['hostname'] && $existingRecord['type'] == $whmcsRecord['type']) {
                $recordFound = true;
                break;
            }
        }

        if (!$recordFound) {
            porkbun_apiCall($params, 'dns/delete/' . $domain . '/' . $existingRecord['id']);
        }
    }

    return ['success' => 'success'];
}

function porkbun_GetDNS($params) {
    $domain = $params['domain'];

    $response = porkbun_apiCall($params, 'dns/retrieve/' . $domain);

    if (isset($response['status']) && $response['status'] === 'SUCCESS') {
        $records = [];
        foreach ($response['records'] as $record) {
            $records[] = [
                'hostname' => $record['name'],
                'type' => $record['type'],
                'address' => $record['content'],
                'priority' => $record['prio'],
            ];
        }
        return $records;
    } else {
        logModuleCall(
            'porkbun',
            'GetDNS',
            $params,
            $response,
            $response,
            ['secretapikey' => $params['secretapikey']]
        );
        return ['error' => $response['message'] ?? 'Failed to get DNS records'];
    }
}

function porkbun_GetEppCode($params) {
    $domain = $params['domain'];

    $response = porkbun_apiCall($params, 'domain/getAuthCode/' . $domain);

    if (isset($response['status']) && $response['status'] === 'SUCCESS') {
        return ['eppcode' => $response['authCode']];
    } else {
        logModuleCall(
            'porkbun',
            'GetEppCode',
            $params,
            $response,
            $response,
            ['secretapikey' => $params['secretapikey']]
        );
        return ['error' => $response['message'] ?? 'Failed to get EPP code'];
    }
}

function porkbun_SaveRegistrarLock($params) {
    $domain = $params['domain'];
    $lockStatus = $params['lockenabled'];

    if ($lockStatus == 'locked') {
        $response = porkbun_apiCall($params, 'domain/lock/' . $domain);
    } else {
        $response = porkbun_apiCall($params, 'domain/unlock/' . $domain);
    }

    if (isset($response['status']) && $response['status'] === 'SUCCESS') {
        return ['success' => 'success'];
    } else {
        logModuleCall(
            'porkbun',
            'SaveRegistrarLock',
            $params,
            $response,
            $response,
            ['secretapikey' => $params['secretapikey']]
        );
        return ['error' => $response['message'] ?? 'Failed to save registrar lock status'];
    }
}

function porkbun_GetRegistrarLock($params) {
    $domain = $params['domain'];

    $response = porkbun_apiCall($params, 'domain/getLockStatus/' . $domain);

    if (isset($response['status']) && $response['status'] === 'SUCCESS') {
        $lockStatus = $response['lock'];
        if ($lockStatus == '1') {
            return 'locked';
        } else {
            return 'unlocked';
        }
    } else {
        logModuleCall(
            'porkbun',
            'GetRegistrarLock',
            $params,
            $response,
            $response,
            ['secretapikey' => $params['secretapikey']]
        );
        return ['error' => $response['message'] ?? 'Failed to get registrar lock status'];
    }
}

function porkbun_extractSubdomain(string $nameserver, string $domain): string
{
    $ns = strtolower(trim($nameserver));
    $dom = strtolower(trim($domain));
    $suffix = '.' . $dom;
    if ($dom !== '' && str_ends_with($ns, $suffix)) {
        return substr($ns, 0, -strlen($suffix));
    }
    return explode('.', $ns)[0] ?? $ns;
}

function porkbun_RegisterNameserver($params)
{
    $domain = (string) ($params['domain'] ?? '');
    $sub = porkbun_extractSubdomain((string) ($params['nameserver'] ?? ''), $domain);
    $ip = trim((string) ($params['ipaddress'] ?? ''));
    if ($sub === '' || $ip === '') {
        return ['error' => 'Subdomain and IP address are required for Glue Record.'];
    }
    $response = porkbun_apiCall($params, 'domain/createGlue/' . $domain . '/' . $sub, ['ips' => [$ip]]);
    if (isset($response['status']) && $response['status'] === 'SUCCESS') {
        return ['success' => true];
    }
    return ['error' => (string) ($response['message'] ?? 'Failed to register Porkbun glue record.')];
}

function porkbun_ModifyNameserver($params)
{
    $domain = (string) ($params['domain'] ?? '');
    $sub = porkbun_extractSubdomain((string) ($params['nameserver'] ?? ''), $domain);
    $newIp = trim((string) ($params['newipaddress'] ?? ''));
    if ($sub === '' || $newIp === '') {
        return ['error' => 'Subdomain and new IP address are required.'];
    }
    $response = porkbun_apiCall($params, 'domain/updateGlue/' . $domain . '/' . $sub, ['ips' => [$newIp]]);
    if (isset($response['status']) && $response['status'] === 'SUCCESS') {
        return ['success' => true];
    }
    return ['error' => (string) ($response['message'] ?? 'Failed to modify Porkbun glue record.')];
}

function porkbun_DeleteNameserver($params)
{
    $domain = (string) ($params['domain'] ?? '');
    $sub = porkbun_extractSubdomain((string) ($params['nameserver'] ?? ''), $domain);
    if ($sub === '') {
        return ['error' => 'Subdomain is required to delete Glue Record.'];
    }
    $response = porkbun_apiCall($params, 'domain/deleteGlue/' . $domain . '/' . $sub);
    if (isset($response['status']) && $response['status'] === 'SUCCESS') {
        return ['success' => true];
    }
    return ['error' => (string) ($response['message'] ?? 'Failed to delete Porkbun glue record.')];
}

function porkbun_GetEmailForwarding($params)
{
    $domain = (string) ($params['domain'] ?? '');
    $response = porkbun_apiCall($params, 'email/getForwards/' . $domain);
    if (isset($response['status']) && $response['status'] === 'SUCCESS') {
        $list = $response['forwards'] ?? $response['records'] ?? [];
        $out = [];
        foreach ((array) $list as $row) {
            if (!is_array($row)) {
                continue;
            }
            $prefix = (string) ($row['prefix'] ?? $row['mailbox'] ?? '');
            if ($prefix === '' && !empty($row['address'])) {
                $prefix = explode('@', (string) $row['address'], 2)[0];
            }
            $target = (string) ($row['forwardTo'] ?? $row['forwardto'] ?? $row['destination'] ?? '');
            if ($prefix !== '' || $target !== '') {
                $out[] = ['prefix' => $prefix, 'forwardto' => $target];
            }
        }
        return $out;
    }
    return ['error' => (string) ($response['message'] ?? 'Failed to retrieve Porkbun email forwards.')];
}

function porkbun_SaveEmailForwarding($params)
{
    $domain = (string) ($params['domain'] ?? '');
    $existingRes = porkbun_GetEmailForwarding($params);
    if (isset($existingRes['error'])) {
        return $existingRes;
    }
    $existingMap = [];
    foreach ($existingRes as $er) {
        if (!empty($er['prefix'])) {
            $existingMap[strtolower((string) $er['prefix'])] = (string) ($er['forwardto'] ?? '');
        }
    }

    $prefixes = (array) ($params['prefix'] ?? []);
    $targets  = (array) ($params['forwardto'] ?? []);
    $desired  = [];
    foreach ($prefixes as $idx => $p) {
        $pClean = strtolower(trim((string) $p));
        $tClean = trim((string) ($targets[$idx] ?? ''));
        if ($pClean !== '' && $tClean !== '') {
            $desired[$pClean] = $tClean;
        }
    }

    foreach ($existingMap as $oldPrefix => $oldTarget) {
        if (!isset($desired[$oldPrefix]) || $desired[$oldPrefix] !== $oldTarget) {
            porkbun_apiCall($params, 'email/deleteForward/' . $domain, ['prefix' => $oldPrefix]);
        }
    }
    foreach ($desired as $newPrefix => $newTarget) {
        if (!isset($existingMap[$newPrefix]) || $existingMap[$newPrefix] !== $newTarget) {
            $addRes = porkbun_apiCall($params, 'email/addForward/' . $domain, [
                'prefix'            => $newPrefix,
                'forwardTo'         => $newTarget,
                'confirmDnsChanges' => true,
            ]);
            if (($addRes['status'] ?? '') === 'ERROR') {
                return ['error' => (string) ($addRes['message'] ?? 'Failed adding Porkbun email forward.')];
            }
        }
    }
    return ['success' => true];
}

