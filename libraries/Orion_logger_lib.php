<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Orion_logger_lib
{
    private string  $baseUrl;
    private string  $apiKey;
    private ?string $environment;
    private int     $minLevel;

    // Numeric weight used for min-level filtering (internal only)
    private const LEVELS = [
        'trace'       => 0,
        'debug'       => 1,
        'info'        => 2,
        'information' => 2,
        'warning'     => 3,
        'error'       => 4,
        'critical'    => 5,
    ];

    // Maps our internal keys to the exact strings the Orion API accepts
    private const API_LEVEL_MAP = [
        'trace'       => 'Trace',
        'debug'       => 'Debug',
        'info'        => 'Information',
        'information' => 'Information',
        'warning'     => 'Warning',
        'error'       => 'Error',
        'critical'    => 'Critical',
    ];

    // Exact values the Orion API accepts for the Environment field
    private const VALID_ENVIRONMENTS = ['production', 'staging', 'development', 'frontend', 'system'];

    public function __construct()
    {
        $this->baseUrl  = rtrim((string) get_option('orion_logger_base_url'), '/');
        $this->apiKey   = (string) get_option('orion_logger_api_key');

        $env = strtolower(trim((string) get_option('orion_logger_environment')));
        $this->environment = in_array($env, self::VALID_ENVIRONMENTS, true) ? $env : null;

        $minLabel       = strtolower((string) get_option('orion_logger_min_level') ?: 'warning');
        $this->minLevel = self::LEVELS[$minLabel] ?? self::LEVELS['warning'];
    }

    public function log(
        string $message,
        string $level = 'Error',
        string $sourceContext = 'Perfex',
        ?string $exception = null
    ): bool {
        if (empty($this->baseUrl) || empty($this->apiKey)) {
            return false;
        }

        $levelKey = strtolower($level);

        if (!isset(self::API_LEVEL_MAP[$levelKey])) {
            return false;
        }

        if (self::LEVELS[$levelKey] < $this->minLevel) {
            return false;
        }

        $payload = json_encode([
            'level'         => self::API_LEVEL_MAP[$levelKey],
            'message'       => $message,
            'exception'     => $exception,
            'environment'   => $this->environment,
            'sourceContext' => $sourceContext,
        ]);

        return $this->send($payload);
    }

    private function send(string $payload): bool
    {
        $ch = curl_init($this->baseUrl . '/api/logs');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'X-Api-Key: ' . $this->apiKey,
            ],
        ]);

        curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $httpCode >= 200 && $httpCode < 300;
    }

    public static function phpErrnoToLevel(int $errno): string
    {
        return match (true) {
            in_array($errno, [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)  => 'Critical',
            in_array($errno, [E_WARNING, E_CORE_WARNING, E_COMPILE_WARNING, E_USER_WARNING], true)    => 'Warning',
            in_array($errno, [E_NOTICE, E_USER_NOTICE, E_DEPRECATED, E_USER_DEPRECATED], true)        => 'Information',
            default                                                                                     => 'Error',
        };
    }
}
