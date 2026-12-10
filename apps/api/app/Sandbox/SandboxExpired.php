<?php

namespace App\Sandbox;

use RuntimeException;

/** A sandbox nobody used for its ttl (or already deleted): every request to it is refused (410) with a way back to the landing page. */
final class SandboxExpired extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('This sandbox has expired.');
    }
}
