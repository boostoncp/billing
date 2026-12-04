<?php
declare(strict_types=1);

/**
 * Built-in Manual Domain Registrar Module (allows local NS/Lock/EPP management).
 */

function manual_MetaData(): array
{
    return ['DisplayName' => 'Manual / Local Registrar', 'APIVersion' => '1.0'];
}

function manual_GetNameservers(array $params): array
{
    return [
        'ns1' => $params['ns1'] ?? '',
        'ns2' => $params['ns2'] ?? '',
        'ns3' => $params['ns3'] ?? '',
        'ns4' => $params['ns4'] ?? '',
    ];
}

function manual_SaveNameservers(array $params): array
{
    return ['success' => true];
}

function manual_GetRegistrarLock(array $params): array
{
    return ['locked' => !empty($params['lock'])];
}

function manual_SaveRegistrarLock(array $params): array
{
    return ['success' => true];
}

function manual_GetEPPCode(array $params): array
{
    return ['eppcode' => 'MAN-' . strtoupper(substr(sha1((string) ($params['domain'] ?? '')), 0, 10))];
}
