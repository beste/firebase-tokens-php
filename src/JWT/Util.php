<?php

declare(strict_types=1);

namespace Kreait\Firebase\JWT;

use function count;
use function explode;
use function filter_var;
use function getenv;
use function in_array;
use function is_string;
use function preg_match;
use function str_ends_with;
use function str_starts_with;
use function strlen;
use function strtolower;
use function substr;
use function trim;

use const FILTER_FLAG_IPV4;
use const FILTER_FLAG_IPV6;
use const FILTER_VALIDATE_IP;

final class Util
{
    private const array DISABLED_EMULATOR_HOSTS = [
        '0',
        'false',
        'off',
        'no',
        'null',
        'none',
        'disabled',
    ];

    /**
     * @internal
     *
     * @param non-empty-string $name
     */
    public static function getenv(string $name): ?string
    {
        $value = $_SERVER[$name] ?? $_ENV[$name] ?? getenv($name);

        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value !== '' ? $value : null;
    }

    public static function authEmulatorHost(): string
    {
        $emulatorHost = self::getenv('FIREBASE_AUTH_EMULATOR_HOST');

        if ($emulatorHost === null) {
            return '';
        }

        if (in_array(strtolower($emulatorHost), self::DISABLED_EMULATOR_HOSTS, true)) {
            return '';
        }

        return self::isValidEmulatorHost($emulatorHost) ? $emulatorHost : '';
    }

    private static function isValidEmulatorHost(string $value): bool
    {
        if (str_starts_with($value, '[')) {
            if (preg_match('/^\[(?<host>[^\]]+)\](?::(?<port>.*))?$/D', $value, $matches) !== 1) {
                return false;
            }

            if (filter_var($matches['host'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false) {
                return false;
            }

            return !isset($matches['port']) || self::isValidPort($matches['port']);
        }

        $parts = explode(':', $value);
        $partCount = count($parts);

        if ($partCount > 2) {
            return false;
        }

        $host = $parts[0];

        if ($partCount === 2 && !self::isValidPort($parts[1])) {
            return false;
        }

        if ($host === '') {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return true;
        }

        return self::isValidHostname($host);
    }

    private static function isValidPort(string $port): bool
    {
        if (preg_match('/^[0-9]{1,5}$/D', $port) !== 1) {
            return false;
        }

        $portNumber = (int) $port;

        return $portNumber >= 1 && $portNumber <= 65535;
    }

    private static function isValidHostname(string $host): bool
    {
        $normalized = str_ends_with($host, '.') ? substr($host, 0, -1) : $host;

        if ($normalized === '' || strlen($normalized) > 253) {
            return false;
        }

        $labels = explode('.', $normalized);

        foreach ($labels as $label) {
            if (preg_match('/^[a-zA-Z0-9](?:[a-zA-Z0-9_-]{0,61}[a-zA-Z0-9])?$/D', $label) !== 1) {
                return false;
            }
        }

        $lastLabel = $labels[count($labels) - 1];

        return preg_match('/^[0-9]+$/D', $lastLabel) !== 1;
    }
}
