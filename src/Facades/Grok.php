<?php

declare(strict_types=1);

namespace TiborSrc\XaiSdkLaravel\Facades;

use Illuminate\Support\Facades\Facade;
use TiborSrc\XaiSdkPhp\Grok as GrokClient;

/**
 * @see GrokClient
 */
final class Grok extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return GrokClient::class;
    }
}
