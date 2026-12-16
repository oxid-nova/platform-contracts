<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Compatibility;

use Stringable;

/**
 * One change of a released schema file that the compatibility check does not accept.
 */
final readonly class Violation implements Stringable
{
    /**
     * @param string $location the file, and the JSON pointer of the subschema after "#"
     */
    public function __construct(
        public string $location,
        public string $rule,
        public string $message,
    ) {
    }

    public function __toString(): string
    {
        return $this->location . ': ' . $this->rule . ': ' . $this->message;
    }
}
