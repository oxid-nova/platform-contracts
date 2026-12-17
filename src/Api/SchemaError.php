<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Api;

/**
 * One place where a request or a response does not agree with its schema.
 *
 * @api The callers are in other packages: the kernel and the tests of the runtime image.
 */
final readonly class SchemaError
{
    /**
     * @param string $pointer JSON pointer to the value in the checked data; "/" is the document itself
     */
    public function __construct(public string $pointer, public string $message)
    {
    }
}
