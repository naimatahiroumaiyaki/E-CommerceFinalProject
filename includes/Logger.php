
<?php

class Logger
{
    private static function writeLog($file, $level, $event, $context = [])
    {
        $logDirectory = dirname(__DIR__) . '/logs';
        $requestPath = parse_url(
            $_SERVER['REQUEST_URI'] ?? '',
            PHP_URL_PATH
        );

        if (!is_dir($logDirectory)) {
            error_log("Logging directory does not exist.");
            return;
        }

        $allowedFiles = [
            'activity.log',
            'security.log',
            'error.log',
            'payment.log'
        ];

        if (!in_array($file, $allowedFiles, true)) {
            return;
        }

        $entry = [
            'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
            'level' => $level,
            'event' => $event,
            'user_id' => $_SESSION['user_id'] ?? null,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'unknown',
            'request' => is_string($requestPath) ? $requestPath : 'unknown',
            'context' => $context
        ];

        $logFile = $logDirectory . '/' . $file;

        $result = file_put_contents(
            $logFile,
            json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );

        if ($result === false) {
            error_log("Failed to write application log.");
        }
    }

    public static function activity($event, $context = [])
    {
        self::writeLog('activity.log', 'INFO', $event, $context);
    }

    public static function security($event, $context = [])
    {
        self::writeLog('security.log', 'WARNING', $event, $context);
    }

    public static function error($event, $context = [])
    {
        self::writeLog('error.log', 'ERROR', $event, $context);
    }

    public static function payment($event, $context = [])
    {
        self::writeLog('payment.log', 'INFO', $event, $context);
    }
}
