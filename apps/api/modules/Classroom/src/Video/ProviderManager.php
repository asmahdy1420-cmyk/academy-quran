<?php

namespace Modules\Classroom\Video;

use InvalidArgumentException;

/** The video provider (lite: each teacher's outside meeting link only). */
final class ProviderManager
{
    public function get(string $provider): VideoProvider
    {
        return match ($provider) {
            'external' => new ExternalLinkProvider,
            default => throw new InvalidArgumentException("Unknown video provider [{$provider}]."),
        };
    }

    /** @return list<string> the providers an academy may choose */
    public function available(): array
    {
        return ['external'];
    }

    public function effective(?string $chosen): string
    {
        return 'external';
    }
}
