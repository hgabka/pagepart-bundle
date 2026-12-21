<?php

namespace Hgabka\PagePartBundle\Maker;

use function in_array;

/**
 * The kinds of field a generated pagepart (or page) can have: how it is mapped, typed, edited and shown.
 */
enum FieldType: string
{
    case String = 'string';
    case Text = 'text';
    case Wysiwyg = 'wysiwyg';
    case Integer = 'integer';
    case Boolean = 'boolean';
    case Decimal = 'decimal';
    case Datetime = 'datetime';
    case Url = 'url';
    case Media = 'media';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }

    /** The PHP type of the property, without the nullable "?" */
    public function phpType(): string
    {
        return match ($this) {
            self::Integer => 'int',
            self::Boolean => 'bool',
            self::Datetime => '\DateTimeImmutable',
            self::Media => 'Media',
            default => 'string',
        };
    }

    /** Only the text fields can be translated by the auto translation bundle */
    public function isTranslatable(): bool
    {
        return in_array($this, [self::String, self::Text, self::Wysiwyg], true);
    }

    /** The form type class and the extra options of the field in the admin form */
    public function formType(): string
    {
        return match ($this) {
            self::String => 'Symfony\Component\Form\Extension\Core\Type\TextType',
            self::Text => 'Symfony\Component\Form\Extension\Core\Type\TextareaType',
            self::Wysiwyg => 'Hgabka\UtilsBundle\Form\WysiwygType',
            self::Integer => 'Symfony\Component\Form\Extension\Core\Type\IntegerType',
            self::Boolean => 'Symfony\Component\Form\Extension\Core\Type\CheckboxType',
            self::Decimal => 'Symfony\Component\Form\Extension\Core\Type\NumberType',
            self::Datetime => 'Symfony\Component\Form\Extension\Core\Type\DateTimeType',
            self::Url => 'Hgabka\NodeBundle\Form\Type\URLChooserType',
            self::Media => 'Hgabka\MediaBundle\Form\Type\MediaType',
        };
    }

    /**
     * @return array<string, string> option => PHP code of the value
     */
    public function formOptions(): array
    {
        return match ($this) {
            self::Decimal => ['input' => "'string'"],
            self::Datetime => ['widget' => "'single_text'", 'input' => "'datetime_immutable'"],
            self::Media => ['mediatype' => "'image'"],
            default => [],
        };
    }
}
