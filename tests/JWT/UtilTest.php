<?php

declare(strict_types=1);

namespace Kreait\Firebase\JWT\Tests;

use Kreait\Firebase\JWT\Util;
use PHPUnit\Framework\Attributes\BackupGlobals;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[BackupGlobals(true)]
final class UtilTest extends TestCase
{
    private const string VARIABLE = 'FIREBASE_TOKENS_TEST_ENV';

    private const string AUTH_EMULATOR_HOST_VARIABLE = 'FIREBASE_AUTH_EMULATOR_HOST';

    private string|false $originalAuthEmulatorHost = false;

    protected function setUp(): void
    {
        $this->originalAuthEmulatorHost = getenv(self::AUTH_EMULATOR_HOST_VARIABLE);

        unset(
            $_SERVER[self::VARIABLE],
            $_ENV[self::VARIABLE],
            $_SERVER[self::AUTH_EMULATOR_HOST_VARIABLE],
            $_ENV[self::AUTH_EMULATOR_HOST_VARIABLE],
        );
        putenv(self::VARIABLE);
        putenv(self::AUTH_EMULATOR_HOST_VARIABLE);
    }

    protected function tearDown(): void
    {
        putenv(self::VARIABLE);

        if ($this->originalAuthEmulatorHost === false) {
            putenv(self::AUTH_EMULATOR_HOST_VARIABLE);
        } else {
            putenv(self::AUTH_EMULATOR_HOST_VARIABLE.'='.$this->originalAuthEmulatorHost);
        }
    }

    #[DataProvider('environmentValues')]
    public function testItNormalizesEnvironmentValues(mixed $value, ?string $expected): void
    {
        if ($value !== null) {
            $_SERVER[self::VARIABLE] = $value;
        }

        $this->assertSame($expected, Util::getenv(self::VARIABLE));
    }

    /**
     * @return \Iterator<string, array{mixed, ?string}>
     */
    public static function environmentValues(): \Iterator
    {
        yield 'missing' => [null, null];
        yield 'empty' => ['', null];
        yield 'spaces' => ['   ', null];
        yield 'other whitespace' => ["\t\n\r", null];
        yield 'string' => ['value', 'value'];
        yield 'string with whitespace' => [' value ', 'value'];
        yield 'zero' => ['0', '0'];
        yield 'boolean' => [false, null];
        yield 'integer' => [0, null];
        yield 'array' => [[], null];
    }

    public function testItPreservesEnvironmentSourcePrecedence(): void
    {
        putenv(self::VARIABLE.'= native ');
        $this->assertSame('native', Util::getenv(self::VARIABLE));

        $_ENV[self::VARIABLE] = ' env ';
        $this->assertSame('env', Util::getenv(self::VARIABLE));

        $_SERVER[self::VARIABLE] = ' server ';
        $this->assertSame('server', Util::getenv(self::VARIABLE));

        $_SERVER[self::VARIABLE] = '   ';
        $this->assertNull(Util::getenv(self::VARIABLE));

        $_SERVER[self::VARIABLE] = false;
        $this->assertNull(Util::getenv(self::VARIABLE));

        $_SERVER[self::VARIABLE] = null;
        $this->assertSame('env', Util::getenv(self::VARIABLE));
    }

    #[DataProvider('authEmulatorHosts')]
    public function testItValidatesAuthEmulatorHost(mixed $value, string $expected): void
    {
        if ($value !== null) {
            $_SERVER[self::AUTH_EMULATOR_HOST_VARIABLE] = $value;
        }

        $this->assertSame($expected, Util::authEmulatorHost());
    }

    /**
     * @return \Iterator<string, array{mixed, string}>
     */
    public static function authEmulatorHosts(): \Iterator
    {
        yield 'missing' => [null, ''];
        yield 'empty' => ['', ''];
        yield 'whitespace' => [" \t\n ", ''];
        yield 'zero' => ['0', ''];
        yield 'false' => ['false', ''];
        yield 'false uppercase' => ['FALSE', ''];
        yield 'off' => ['off', ''];
        yield 'no' => ['no', ''];
        yield 'null string' => ['null', ''];
        yield 'none' => ['none', ''];
        yield 'disabled' => ['disabled', ''];
        yield 'boolean false' => [false, ''];
        yield 'integer zero' => [0, ''];
        yield 'localhost with port' => ['localhost:9099', 'localhost:9099'];
        yield 'trimmed host with port' => [' localhost:9099 ', 'localhost:9099'];
        yield 'localhost without port' => ['localhost', 'localhost'];
        yield 'localhost with trailing dot' => ['localhost.:9099', 'localhost.:9099'];
        yield 'ipv4 with port' => ['127.0.0.1:9099', '127.0.0.1:9099'];
        yield 'ipv4 without port' => ['127.0.0.1', '127.0.0.1'];
        yield 'ipv6 with port' => ['[::1]:9099', '[::1]:9099'];
        yield 'ipv6 with leading zero port' => ['[::1]:09099', '[::1]:09099'];
        yield 'ipv6 without port' => ['[::1]', '[::1]'];
        yield 'ipv4-mapped ipv6 with port' => ['[::ffff:127.0.0.1]:9099', '[::ffff:127.0.0.1]:9099'];
        yield 'docker hostname with hyphen' => ['firebase-emulator:9099', 'firebase-emulator:9099'];
        yield 'docker hostname with underscore' => ['firebase_emulator:9099', 'firebase_emulator:9099'];
        yield 'fqdn with port' => ['auth.emulator.local:9099', 'auth.emulator.local:9099'];
        yield 'fqdn without port' => ['auth.emulator.local', 'auth.emulator.local'];
        yield 'port with leading zero' => ['localhost:09099', 'localhost:09099'];
        yield 'numeric host' => ['9099', ''];
        yield 'zero with port' => ['0:9099', ''];
        yield 'invalid ipv4' => ['999.999.999.999:9099', ''];
        yield 'ipv4 with leading zero octet' => ['0177.0.0.1:9099', ''];
        yield 'ipv4 with null byte' => ["127.0.0.1\0:9099", ''];
        yield 'unbracketed ipv6' => ['::1', ''];
        yield 'invalid bracketed ipv6' => ['[invalid]:9099', ''];
        yield 'bracketed ipv4' => ['[127.0.0.1]:9099', ''];
        yield 'bracketed ipv6 with zone id' => ['[::1%25eth0]:9099', ''];
        yield 'bracketed ipv6 with raw zone id' => ['[fe80::1%eth0]:9099', ''];
        yield 'bracketed ipv6 with null byte' => ["[::1\0]:9099", ''];
        yield 'bracketed ipv6 with overlong group' => ['[::00001]:9099', ''];
        yield 'bracketed ipv4-mapped ipv6 with leading zero octet' => ['[::ffff:0177.0.0.1]:9099', ''];
        yield 'bracketed ipv6 with empty port' => ['[::1]:', ''];
        yield 'bracketed ipv6 with port out of range' => ['[::1]:65536', ''];
        yield 'scheme included' => ['http://localhost:9099', ''];
        yield 'userinfo included' => ['user@localhost:9099', ''];
        yield 'path included' => ['localhost:9099/path', ''];
        yield 'query included' => ['localhost:9099?foo=bar', ''];
        yield 'fragment included' => ['localhost:9099#section', ''];
        yield 'port zero' => ['localhost:0', ''];
        yield 'port all zeros' => ['localhost:00000', ''];
        yield 'port too many digits' => ['localhost:009099', ''];
        yield 'port out of range' => ['localhost:65536', ''];
        yield 'negative port' => ['localhost:-1', ''];
        yield 'non-numeric port' => ['localhost:abc', ''];
        yield 'empty port' => ['localhost:', ''];
        yield 'missing host' => [':9099', ''];
        yield 'multiple colons' => ['localhost:9099:8080', ''];
        yield 'internal space' => ['local host:9099', ''];
        yield 'embedded newline before colon' => ["localhost\n:9099", ''];
        yield 'placeholder' => ['${FIREBASE_AUTH_EMULATOR_HOST}', ''];
        yield 'literal quotes' => ['""', ''];
        yield 'leading hyphen' => ['-localhost:9099', ''];
        yield 'trailing hyphen' => ['localhost-:9099', ''];
        yield 'empty label' => ['local..host:9099', ''];
        yield 'only dot' => ['.', ''];
        yield 'overlong label' => [str_repeat('a', 64).':9099', ''];
        yield 'overlong hostname' => [implode('.', array_fill(0, 5, str_repeat('a', 60))).':9099', ''];
    }
}
