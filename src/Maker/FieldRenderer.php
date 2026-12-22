<?php

namespace Hgabka\PagePartBundle\Maker;

/**
 * The code of one field in the generated classes and templates: the property, the accessors, the form field and
 * the markup. Shared by the pagepart maker and the page maker (node-bundle), so the two make the same code.
 */
final readonly class FieldRenderer
{
    /**
     * The mapped property with its attributes, indented for a class body.
     */
    public function property(FieldDefinition $field): string
    {
        $lines = [];
        if ($field->translate) {
            $lines[] = '#[Translate]';
        }

        $column = $field->snake();
        $nullable = $field->nullable ? 'true' : 'false';
        $lines[] = match ($field->type) {
            FieldType::String, FieldType::Url => "#[ORM\\Column(name: '$column', type: 'string', length: 255, nullable: $nullable)]",
            FieldType::Text, FieldType::Wysiwyg => "#[ORM\\Column(name: '$column', type: 'text', nullable: $nullable)]",
            FieldType::Integer => "#[ORM\\Column(name: '$column', type: 'integer', nullable: $nullable)]",
            FieldType::Boolean => "#[ORM\\Column(name: '$column', type: 'boolean', nullable: $nullable)]",
            FieldType::Decimal => "#[ORM\\Column(name: '$column', type: 'decimal', precision: 10, scale: 2, nullable: $nullable)]",
            FieldType::Datetime => "#[ORM\\Column(name: '$column', type: 'datetime_immutable', nullable: $nullable)]",
            FieldType::Media => "#[ORM\\ManyToOne(targetEntity: Media::class)]\n#[ORM\\JoinColumn(name: '{$column}_id', referencedColumnName: 'id', nullable: $nullable" . ($field->nullable ? ", onDelete: 'SET NULL'" : '') . ')]',
        };
        $lines[] = 'private ?' . $field->type->phpType() . ' $' . $field->name . ' = null;';

        return implode("\n", array_map(static fn (string $line): string => '    ' . str_replace("\n", "\n    ", $line), $lines));
    }

    /**
     * The getter and the setter.
     */
    public function accessors(FieldDefinition $field): string
    {
        $type = '?' . $field->type->phpType();

        return "    public function {$field->getter()}(): $type\n    {\n        return \$this->{$field->name};\n    }\n\n"
            . "    public function {$field->setter()}($type \${$field->name}): self\n    {\n        \$this->{$field->name} = \${$field->name};\n\n        return \$this;\n    }";
    }

    /**
     * The "$builder->add(...)" call of the field in an admin form.
     */
    public function formField(FieldDefinition $field, string $labelKey): string
    {
        $out = '        $builder->add(\'' . $field->name . '\', ' . $this->shortName($field->type->formType()) . "::class, [\n";
        $out .= "            'label' => '" . $labelKey . "',\n";
        $out .= "            'required' => " . ($field->nullable || FieldType::Boolean === $field->type ? 'false' : 'true') . ",\n";
        foreach ($field->type->formOptions() as $option => $code) {
            $out .= "            '$option' => $code,\n";
        }

        return $out . "        ]);\n";
    }

    /**
     * The lines of the template that show the field. "resource" is the variable of the pagepart, "page" that of a page.
     *
     * @return list<string>
     */
    public function markup(FieldDefinition $field, string $variable, string $blockClass): array
    {
        $element = $blockClass . '__' . str_replace('_', '-', $field->snake());
        $value = $variable . '.' . $field->name;
        $show = match ($field->type) {
            FieldType::Wysiwyg => '<div class="' . $element . '">{{ ' . $value . '|raw }}</div>',
            FieldType::Text => '<p class="' . $element . '">{{ ' . $value . '|nl2br }}</p>',
            FieldType::Datetime => '<time class="' . $element . '">{{ ' . $value . "|date('Y-m-d H:i') }}</time>",
            FieldType::Url => '<a class="' . $element . '" href="{{ ' . $value . ' }}">{{ ' . $value . ' }}</a>',
            FieldType::Media => '<img class="' . $element . '" src="{{ ' . $value . '.url }}" alt="">',
            FieldType::Boolean => '{# ' . $field->name . ' is on #}',
            default => '<p class="' . $element . '">{{ ' . $value . ' }}</p>',
        };

        if ($field->nullable || FieldType::Boolean === $field->type) {
            return ['    {% if ' . $value . ' %}', '        ' . $show, '    {% endif %}'];
        }

        return ['    ' . $show];
    }

    /**
     * The use statements the property of the field needs in the entity.
     *
     * @return list<string>
     */
    public function entityUses(FieldDefinition $field): array
    {
        $uses = [];
        if ($field->translate) {
            $uses[] = 'Hgabka\AutoTranslationBundle\Attribute\Translate';
        }
        if (FieldType::Media === $field->type) {
            $uses[] = 'Hgabka\MediaBundle\Entity\Media';
        }

        return $uses;
    }

    /**
     * @param list<string> $uses fully qualified names, "Name as Alias" allowed
     */
    public function uses(array $uses): string
    {
        $uses = array_values(array_unique($uses));
        usort($uses, static fn (string $a, string $b): int => strcasecmp($a, $b));

        return implode('', array_map(static fn (string $use): string => 'use ' . $use . ";\n", $uses));
    }

    public function namespaceOf(string $class): string
    {
        return substr($class, 0, (int) strrpos($class, '\\'));
    }

    public function shortName(string $class): string
    {
        return substr($class, (int) strrpos($class, '\\') + 1);
    }

    /** "buttonLabel" -> "Button label" */
    public function humanize(string $name): string
    {
        return ucfirst(strtolower((string) preg_replace('/(?<=[a-z0-9])([A-Z])/', ' $1', $name)));
    }
}
