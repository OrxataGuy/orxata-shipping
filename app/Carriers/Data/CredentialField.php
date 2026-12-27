<?php

namespace App\Carriers\Data;

final readonly class CredentialField
{
    /**
     * @param  bool  $secret  Whether to hide it while typing, like a password
     */
    public function __construct(
        public string $name,
        public bool $secret = true,
    ) {}
}
