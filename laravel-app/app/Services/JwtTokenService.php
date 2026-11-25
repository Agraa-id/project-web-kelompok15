<?php

namespace App\Services;

use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Str;
use LogicException;
use UnexpectedValueException;

class JwtTokenService
{
    private readonly string $secret;

    private readonly string $issuer;

    private readonly int $ttl;

    public function __construct()
    {
        $secret = config('jwt.secret');
        $issuer = config('jwt.issuer');
        $ttl = config('jwt.ttl');

        if (! is_string($secret) || strlen($secret) < 32) {
            throw new LogicException('JWT_SECRET must contain at least 32 characters.');
        }

        if (! is_string($issuer) || $issuer === '') {
            throw new LogicException('JWT_ISSUER must be configured.');
        }

        if (! is_int($ttl) || $ttl < 1) {
            throw new LogicException('JWT_TTL must be a positive number of seconds.');
        }

        $this->secret = $secret;
        $this->issuer = $issuer;
        $this->ttl = $ttl;
    }

    public function issue(User $user): string
    {
        $issuedAt = time();

        return JWT::encode([
            'iss' => $this->issuer,
            'sub' => (string) $user->getKey(),
            'iat' => $issuedAt,
            'exp' => $issuedAt + $this->ttl,
            'jti' => (string) Str::uuid(),
        ], $this->secret, 'HS256');
    }

    public function verify(string $token): object
    {
        $claims = JWT::decode($token, new Key($this->secret, 'HS256'));

        if (
            ! isset($claims->iss, $claims->sub, $claims->iat, $claims->exp, $claims->jti)
            || ! is_string($claims->iss)
            || ! hash_equals($this->issuer, $claims->iss)
            || ! is_string($claims->sub)
            || ! ctype_digit($claims->sub)
            || (int) $claims->sub < 1
            || ! is_int($claims->iat)
            || ! is_int($claims->exp)
            || $claims->exp <= $claims->iat
            || ! is_string($claims->jti)
            || $claims->jti === ''
        ) {
            throw new UnexpectedValueException('JWT claims are invalid.');
        }

        return $claims;
    }

    public function expiresIn(): int
    {
        return $this->ttl;
    }
}
