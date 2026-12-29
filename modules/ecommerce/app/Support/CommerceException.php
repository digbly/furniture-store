<?php

namespace Modules\Ecommerce\Support;

use RuntimeException;

/**
 * A business rule violation whose message is already translated for the user.
 */
class CommerceException extends RuntimeException
{
    public static function make(string $key, array $replace = []): self
    {
        return new self(__('ecommerce.errors.'.$key, $replace));
    }
}
