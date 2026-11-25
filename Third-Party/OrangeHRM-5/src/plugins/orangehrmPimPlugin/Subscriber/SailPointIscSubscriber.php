<?php

/**
 * OrangeHRM is a comprehensive Human Resource Management (HRM) System that captures
 * all the essential functionalities required for any enterprise.
 * Copyright (C) 2006 OrangeHRM Inc., http://www.orangehrm.com
 *
 * OrangeHRM is free software: you can redistribute it and/or modify it under the terms of
 * the GNU General Public License as published by the Free Software Foundation, either
 * version 3 of the License, or (at your option) any later version.
 *
 * OrangeHRM is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY;
 * without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 * See the GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License along with OrangeHRM.
 * If not, see <https://www.gnu.org/licenses/>.
 */

namespace OrangeHRM\Pim\Subscriber;

use Exception;
use OrangeHRM\Framework\Event\AbstractEventSubscriber;
use OrangeHRM\Pim\Event\EmployeeEvents;

class SailPointIscSubscriber extends AbstractEventSubscriber
{
    /**
     * @inheritDoc
     */
    public static function getSubscribedEvents(): array
    {
        return [
            EmployeeEvents::EMPLOYEE_SAVED => [
                ['onEmployeeChange', 0]
            ],
            EmployeeEvents::EMPLOYEE_ADDED => [
                ['onEmployeeChange', 0]
            ],
            EmployeeEvents::EMPLOYEES_DELETED => [
                ['onEmployeeChange', 0]
            ],
        ];
    }

    /**
     * Handle employee modification/addition/deletion events.
     *
     * @param object $event
     * @return void
     */
    public function onEmployeeChange(object $event): void
    {
        try {
            self::executeIIQ();
        } catch (Exception $e) {
            error_log('[SailPoint-ISC] Event handling failed: ' . $e->getMessage());
        }
    }

    /**
     * Resolves the path to orangeIIQ.ini configuration file.
     *
     * @return string|null
     */
    public static function getIniPath(): ?string
    {
        $envPath = getenv('ORANGE_IIQ_INI');
        if (!empty($envPath) && file_exists($envPath)) {
            return $envPath;
        }

        $candidates = [
            'C:\\Users\\Administrator.SERI\\Documents\\orangeIIQ.ini',
            realpath(__DIR__ . '/../../../../orangeIIQ.ini'),
            realpath(__DIR__ . '/../../../../../orangeIIQ.ini'),
            sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'orangeIIQ.ini',
        ];

        foreach ($candidates as $candidate) {
            if ($candidate && file_exists($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Executes the integration call to Identity Security Cloud (ISC) or IdentityIQ.
     *
     * @return void
     */
    public static function executeIIQ(): void
    {
        $iniPath = self::getIniPath();
        if (!$iniPath) {
            error_log('[SailPoint-ISC] orangeIIQ.ini configuration file not found.');
            return;
        }

        $ini = parse_ini_file($iniPath);
        if (!$ini) {
            error_log('[SailPoint-ISC] Failed to parse ' . $iniPath);
            return;
        }

        if (isset($ini['enabled']) && !filter_var($ini['enabled'], FILTER_VALIDATE_BOOLEAN)) {
            error_log('[SailPoint-ISC] Integration disabled in INI.');
            return;
        }

        $mode = strtoupper($ini['mode'] ?? 'IDN');

        if ($mode === 'IDN' || $mode === 'ISC') {
            self::triggerIscAggregation($ini);
        } else {
            self::triggerIiqWorkflow($ini);
        }
    }

    /**
     * Triggers account aggregation on SailPoint Identity Security Cloud (ISC / IDN).
     *
     * @param array $ini
     * @return void
     */
    private static function triggerIscAggregation(array $ini): void
    {
        $domain = trim($ini['domain'] ?? '');
        $clientId = trim($ini['client_id'] ?? '');
        $clientSecret = trim($ini['client_secret'] ?? '');
        $sourceId = trim($ini['source_id'] ?? '');

        if (empty($domain) || empty($clientId) || empty($clientSecret) || empty($sourceId)) {
            error_log('[SailPoint-ISC] Missing required configuration parameters for ISC (domain, client_id, client_secret, source_id).');
            return;
        }

        $baseUrl = isset($ini['base_url']) && !empty($ini['base_url'])
            ? rtrim($ini['base_url'], '/')
            : (strpos($domain, '.') !== false ? "https://{$domain}" : "https://{$domain}.api.identitynow-demo.com");

        // 1. Request OAuth Token
        $tokenUrl = "{$baseUrl}/oauth/token";
        $authParams = [
            'grant_type'    => 'client_credentials',
            'client_id'     => $clientId,
            'client_secret' => $clientSecret,
        ];

        $ch = curl_init($tokenUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($authParams));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'X-CSRF-Token: nocheck',
        ]);

        $tokenResponse = curl_exec($ch);
        $curlErr = curl_errno($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($curlErr) {
            error_log("[SailPoint-ISC] Token request cURL error ({$curlErr}) to {$tokenUrl}");
            return;
        }

        $tokenData = json_decode($tokenResponse, true);
        if (!empty($tokenData['error']) || empty($tokenData['access_token'])) {
            $err = $tokenData['error_description'] ?? ($tokenData['error'] ?? 'HTTP ' . $httpCode);
            error_log("[SailPoint-ISC] OAuth authentication failed: {$err}");
            return;
        }

        $accessToken = $tokenData['access_token'];

        // 2. Trigger Source Aggregation (/v3/sources/{source_id}/load-accounts)
        $aggUrl = "{$baseUrl}/v3/sources/{$sourceId}/load-accounts";
        $ch = curl_init($aggUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $accessToken,
            'X-CSRF-Token: nocheck',
            'X-SailPoint-Experimental: true',
            'Content-Length: 0',
        ]);

        $aggResponse = curl_exec($ch);
        $aggErr = curl_errno($ch);
        $aggHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($aggErr) {
            error_log("[SailPoint-ISC] Aggregation trigger cURL error ({$aggErr}) to {$aggUrl}");
            return;
        }

        if ($aggHttpCode >= 200 && $aggHttpCode < 300) {
            error_log("[SailPoint-ISC] Successfully triggered aggregation for source {$sourceId} (HTTP {$aggHttpCode})");
        } else {
            error_log("[SailPoint-ISC] Aggregation trigger returned HTTP {$aggHttpCode}: {$aggResponse}");
        }
    }

    /**
     * Triggers a workflow on IdentityIQ.
     *
     * @param array $ini
     * @return void
     */
    private static function triggerIiqWorkflow(array $ini): void
    {
        $url = rtrim($ini['url'] ?? '', '/');
        $username = $ini['username'] ?? '';
        $password = $ini['password'] ?? '';

        if (empty($url)) {
            error_log('[SailPoint-ISC] Missing url for IIQ mode in orangeIIQ.ini');
            return;
        }

        $endpoint = "{$url}/rest/workflows/Trigger%20HR%20Processing/launch";
        $payload = json_encode([
            'workflowArgs' => [
                'background' => 'false',
                'source'     => 'OrangeHRM',
            ]
        ]);

        $ch = curl_init($endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_USERPWD, "{$username}:{$password}");
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($payload),
        ]);

        $response = curl_exec($ch);
        $err = curl_errno($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($err) {
            error_log("[SailPoint-ISC] IIQ workflow trigger cURL error ({$err}) to {$endpoint}");
            return;
        }

        error_log("[SailPoint-ISC] IIQ workflow triggered (HTTP {$httpCode}): {$response}");
    }
}
