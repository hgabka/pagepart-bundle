<?php

namespace Hgabka\PagePartBundle\Maker;

use InvalidArgumentException;

use function array_slice;
use function in_array;

/**
 * A field of a generated entity.
 */
final readonly class FieldDefinition
{
    /** names that would break the generated class */
    private const array RESERVED = ['id', 'class', 'new', 'list', 'array', 'default', 'function', 'public', 'private', 'protected', 'static', 'abstract', 'final', 'echo', 'print', 'return', 'switch', 'match', 'fn', 'null', 'true', 'false',
        // they are column names too
        'order', 'group', 'key', 'index', 'table', 'select', 'from', 'where', 'limit', 'desc', 'asc', 'column', 'primary', 'references', 'check'];

    /**
     * @throws InvalidArgumentException
     */
    public function __construct(
        public string $name,
        public FieldType $type,
        public bool $nullable = true,
        public bool $translate = false,
    ) {
        $error = self::validateName($name);
        if (null !== $error) {
            throw new InvalidArgumentException($error);
        }

        if ($translate && !$type->isTranslatable()) {
            throw new InvalidArgumentException(sprintf('The field "%s" is %s: only string, text and wysiwyg fields can be translated.', $name, $type->value));
        }
    }

    /**
     * "heading:string", "heading:string:required", "heading:text:translate", "photo:media:required".
     * Flags: "required" (not nullable), "translate".
     *
     * @throws InvalidArgumentException
     */
    public static function parse(string $definition): self
    {
        $parts = array_map('trim', explode(':', $definition));
        $name = $parts[0];
        $type = FieldType::tryFrom($parts[1] ?? 'string');
        if (null === $type) {
            throw new InvalidArgumentException(sprintf('Unknown field type "%s" in "%s". Types: %s.', $parts[1], $definition, implode(', ', FieldType::values())));
        }

        $flags = array_slice($parts, 2);
        $unknown = array_diff($flags, ['required', 'translate']);
        if ([] !== $unknown) {
            throw new InvalidArgumentException(sprintf('Unknown flag "%s" in "%s". Flags: required, translate.', reset($unknown), $definition));
        }

        return new self($name, $type, !in_array('required', $flags, true), in_array('translate', $flags, true));
    }

    /**
     * @return null|string the problem with the name, null when it is fine
     */
    public static function validateName(string $name): ?string
    {
        if (1 !== preg_match('/^[a-z][a-zA-Z0-9]*$/', $name)) {
            return sprintf('"%s" is not a field name: use lowerCamelCase letters and digits, e.g. "buttonLabel".', $name);
        }

        if (in_array(strtolower($name), self::RESERVED, true)) {
            return sprintf('"%s" cannot be a field name.', $name);
        }

        return null;
    }

    public function snake(): string
    {
        return strtolower((string) preg_replace('/(?<=[a-z0-9])([A-Z])/', '_$1', $this->name));
    }

    public function studly(): string
    {
        return ucfirst($this->name);
    }

    /** "heading", "isFeatured" -> getter name */
    public function getter(): string
    {
        return (FieldType::Boolean === $this->type ? 'is' : 'get') . $this->studly();
    }

    public function setter(): string
    {
        return 'set' . $this->studly();
    }
}
