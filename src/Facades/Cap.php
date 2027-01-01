<?php

namespace LaravelCap\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static bool verify(string $token, ?string $action = null)
 * @method static void verifyOrFail(string $token, ?string $action = null)
 * @method static array verifyDetailed(string $token, ?string $action = null, ?array $account = null, ?string $remoteip = null)
 *
 * @see \LaravelCap\Cap
 */
class Cap extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \LaravelCap\Cap::class;
    }
}
