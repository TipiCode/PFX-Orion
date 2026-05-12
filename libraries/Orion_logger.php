<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Sends log entries to the Orion centralized logging API via cURL.
 *
 * Usage (outside a controller/model):
 *   $CI = &get_instance();
 *   $CI->load->library('orion_logger/Orion_logger');
 *   $CI->orion_logger->log('Payment failed', 'Error', 'PaymentController');
 *
 * Or use the global helper:
 *   orion_log('Something happened', 'Warning', 'MyModule');
 */
class Orion_logger
{
    private string $baseUrl;
    private string $apiKey;
    private string $environment;
    private int    $minLevel;

    private const LEVELS = [
        'debug'    => 0,
        'info'     => 1,
        'warning'  => 2,
        'error'    => 3,
        'critical' => 4,
    ];

    public function __construct()
    {
        $this->baseUrl     = rtrim((string) get_option('orion_logger_base_url'), '/');
        $this->apiKey      = (string) get_option('orion_logger_api_key');
        $this->environment = (string) get_option('orion_logger_environment') ?: 'production';
        $minLabel          = strtolower((string) get_option('orion_logger_min_level') ?: 'warning');
        $this->minLevel    = self::LEVELS[$minLabel] ?? self::LEVELS['warning'];
    }

    /**
     * Send a log entry to Orion.
     *
     * @param string      $message       Human-readable description
     * @param string      $level         Debug | Info | Warning | Error | Critical
     * @param string      $sourceContext Dot-notation origin (e.g. "Perfex.Clients")
     * @param string|null $exception     Stack trace or extra detail (optional)
     */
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
        if ((self::LEVELS[$levelKey] ?? 0) < $this->minLevel) {
            return false;
        }

        $payload = json_encode([
            'level'         => ucfirst($levelKey),
            'message'       => $message,
            'exception'     => $exception,
            'environment'   => $this->environment,
            'sourceContext' => $sourceContext,
        ]);

        return $this->send($payload);
    }

    /**
     * Fire-and-forget cURL POST. Returns true on HTTP 2xx/204.
     */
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

    /**
     * Map a PHP error constant to an Orion level string.
     */
    public static function phpErrnoToLevel(int $errno): string
    {
        return match (true) {
            in_array($errno, [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)   => 'Critical',
            in_array($errno, [E_WARNING, E_CORE_WARNING, E_COMPILE_WARNING, E_USER_WARNING], true)     => 'Warning',
            in_array($errno, [E_NOTICE, E_USER_NOTICE, E_DEPRECATED, E_USER_DEPRECATED], true)         => 'Info',
            default                                                                                      => 'Error',
        };
    }
}
