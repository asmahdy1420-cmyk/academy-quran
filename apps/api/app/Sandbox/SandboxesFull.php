<?php

namespace App\Sandbox;

use RuntimeException;

/** No room for one more sandbox (sandbox.max_live, pending requests counted): EmailClaims rolls the claim back. */
final class SandboxesFull extends RuntimeException {}
