<?php

declare(strict_types=1);

namespace OxidNova\PlatformContracts\Api;

use stdClass;

/**
 * One parameter that the contract declares for an operation.
 */
final readonly class RequestParameter
{
    /**
     * @param string $place "path", "query" or "header"
     * @param string|null $type the "type" of its schema
     */
    private function __construct(
        public string $name,
        public string $place,
        private bool $required,
        private ?string $type,
    ) {
    }

    public static function fromContract(stdClass $parameter): self
    {
        $name = $parameter->name ?? null;
        $place = $parameter->in ?? null;
        if (!is_string($name) || !is_string($place)) {
            throw new ContractMismatch('A parameter of the contract has no "name" or no "in".');
        }
        $schema = $parameter->schema ?? null;
        $type = $schema instanceof stdClass ? ($schema->type ?? null) : null;

        return new self($name, $place, ($parameter->required ?? false) === true, is_string($type) ? $type : null);
    }

    /**
     * @return string|null null when the request can leave the parameter out
     */
    public function errorWhenAbsent(): ?string
    {
        return $this->required && $this->place !== 'header' ? 'The parameter is required.' : null;
    }

    /**
     * @return int|float|bool|string the text as a value of the type of the schema; the text itself when it is
     *                               not a value of that type, so that the schema refuses it
     */
    public function typed(string $text): int|float|bool|string
    {
        return match (true) {
            $this->type === 'integer' && preg_match('/^-?(0|[1-9][0-9]{0,17})$/', $text) === 1 => (int) $text,
            $this->type === 'number' && is_numeric($text) => (float) $text,
            $this->type === 'boolean' && in_array($text, ['true', 'false'], true) => $text === 'true',
            default => $text,
        };
    }
}
