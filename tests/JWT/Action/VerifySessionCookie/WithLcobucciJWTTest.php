<?php

declare(strict_types=1);

namespace Kreait\Firebase\JWT\Tests\Action\VerifySessionCookie;

use Kreait\Firebase\JWT\Action\VerifySessionCookie;
use Kreait\Firebase\JWT\Action\VerifySessionCookie\Handler;
use Kreait\Firebase\JWT\Action\VerifySessionCookie\WithLcobucciJWT;
use Kreait\Firebase\JWT\Error\SessionCookieVerificationFailed;
use Kreait\Firebase\JWT\SecureToken;
use PHPUnit\Framework\Attributes\BackupGlobals;

use function explode;

/**
 * @internal
 */
final class WithLcobucciJWTTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->skipIfEmulated();
    }

    public function testItRejectsAnUnsignedToken(): void
    {
        $this->expectException(SessionCookieVerificationFailed::class);
        $this->createHandler()->handle(VerifySessionCookie::withSessionCookie($this->token->withoutSignature()->sessionCookie()));
    }

    public function testItRejectsATokenWithoutAKeyId(): void
    {
        $this->expectException(SessionCookieVerificationFailed::class);
        $this->createHandler()->handle(VerifySessionCookie::withSessionCookie($this->token->withoutHeader('kid')->sessionCookie()));
    }

    public function testItRejectsATokenWithANonMatchingKeyId(): void
    {
        $this->expectException(SessionCookieVerificationFailed::class);
        $this->createHandler()->handle(VerifySessionCookie::withSessionCookie($this->token->withChangedHeader('kid', 'unknown')->sessionCookie()));
    }

    #[BackupGlobals(true)]
    public function testItKeepsVerifyingSignaturesWhenEmulatorModeIsEnabledAfterConstruction(): void
    {
        $handler = $this->createHandler();
        $_SERVER['FIREBASE_AUTH_EMULATOR_HOST'] = 'localhost:9099';

        $validCookie = $this->token->sessionCookie();
        $verifiedToken = $handler->handle(VerifySessionCookie::withSessionCookie($validCookie));
        $this->assertInstanceOf(SecureToken::class, $verifiedToken);

        [$header, $payload] = explode('.', $validCookie, 3);
        $tamperedCookie = $header.'.'.$payload.'.AAAA';

        $this->expectException(SessionCookieVerificationFailed::class);
        $this->expectExceptionMessageMatches('/signature/i');
        $handler->handle(VerifySessionCookie::withSessionCookie($tamperedCookie));
    }

    protected function createHandler(): Handler
    {
        return new WithLcobucciJWT($this->projectId, $this->keys, $this->clock);
    }
}
