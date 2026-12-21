<?php

namespace Hgabka\PagePartBundle\Maker;

/**
 * The files of a new pagepart: the entity, its admin form, its template and, for a pagepart with media, the API
 * normalizer. It only builds the content (nothing is written here), so it can be tested without a project.
 */
final class PagePartScaffolder
{
    /**
     * @return list<GeneratedFile>
     */
    public function scaffold(PagePartSpec $spec): array
    {
        $files = [
            new GeneratedFile($this->classPath($spec, $spec->entityClass()), $this->entity($spec)),
            new GeneratedFile($this->classPath($spec, $spec->formClass()), $this->form($spec)),
            new GeneratedFile($spec->templatesDir . '/' . $spec->view(), $this->view($spec)),
        ];

        if ($spec->api && $spec->hasMedia()) {
            $files[] = new GeneratedFile($this->classPath($spec, $spec->normalizerClass()), $this->normalizer($spec));
        }

        return $files;
    }

    /**
     * The labels of the form as a block for the translation file ("pagepart: hero: heading: Heading").
     */
    public function translations(PagePartSpec $spec): string
    {
        $lines = ['pagepart:', '    ' . $spec->snake() . ':'];
        foreach ($spec->fields as $field) {
            $lines[] = '        ' . $field->snake() . ': ' . $this->humanize($field->name);
        }

        return implode("\n", $lines) . "\n";
    }

    private function classPath(PagePartSpec $spec, string $class): string
    {
        // App\Entity\PageParts\HeroPagePart -> src/Entity/PageParts/HeroPagePart.php
        return $spec->srcDir . '/' . str_replace('\\', '/', substr($class, \strlen($spec->rootNamespace) + 1)) . '.php';
    }

    private function entity(PagePartSpec $spec): string
    {
        $uses = [
            $spec->formClass(),
            'Doctrine\ORM\Mapping as ORM',
            'Hgabka\PagePartBundle\Entity\AbstractPagePart',
        ];
        foreach ($spec->fields as $field) {
            if ($field->translate) {
                $uses[] = 'Hgabka\AutoTranslationBundle\Attribute\Translate';
            }
            if (FieldType::Media === $field->type) {
                $uses[] = 'Hgabka\MediaBundle\Entity\Media';
            }
        }

        $name = $spec->name . 'PagePart';
        $out = "<?php\n\nnamespace " . $this->namespaceOf($spec->entityClass()) . ";\n\n" . $this->uses($uses) . "\n";
        $out .= "#[ORM\\Entity]\n#[ORM\\Table(name: '" . $spec->table() . "')]\nclass " . $name . " extends AbstractPagePart\n{\n";

        $members = [];
        foreach ($spec->fields as $field) {
            $members[] = $this->property($field);
        }
        foreach ($spec->fields as $field) {
            $members[] = $this->accessors($field);
        }
        $members[] = "    public function getDefaultView(): string\n    {\n        return '" . $spec->view() . "';\n    }";
        $members[] = "    public function getDefaultAdminType(): string\n    {\n        return " . $spec->name . "PagePartAdminType::class;\n    }";

        // the properties follow each other, the methods have an empty line between
        $properties = array_slice($members, 0, \count($spec->fields));
        $methods = array_slice($members, \count($spec->fields));
        $out .= ([] === $properties ? '' : implode("\n\n", $properties) . "\n\n") . implode("\n\n", $methods) . "\n}\n";

        return $out;
    }

    private function property(FieldDefinition $field): string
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

    private function accessors(FieldDefinition $field): string
    {
        $type = '?' . $field->type->phpType();

        return "    public function {$field->getter()}(): $type\n    {\n        return \$this->{$field->name};\n    }\n\n"
            . "    public function {$field->setter()}($type \${$field->name}): self\n    {\n        \$this->{$field->name} = \${$field->name};\n\n        return \$this;\n    }";
    }

    private function form(PagePartSpec $spec): string
    {
        $uses = [
            $spec->entityClass(),
            'Hgabka\PagePartBundle\Form\AbstractPagePartAdminType',
            'Symfony\Component\Form\FormBuilderInterface',
            'Symfony\Component\OptionsResolver\OptionsResolver',
        ];
        foreach ($spec->fields as $field) {
            $uses[] = $field->type->formType();
        }

        $name = $spec->name . 'PagePart';
        $out = "<?php\n\nnamespace " . $this->namespaceOf($spec->formClass()) . ";\n\n" . $this->uses($uses) . "\n";
        $out .= 'class ' . $name . "AdminType extends AbstractPagePartAdminType\n{\n";
        $out .= "    public function buildForm(FormBuilderInterface \$builder, array \$options): void\n    {\n";
        foreach ($spec->fields as $field) {
            $out .= '        $builder->add(\'' . $field->name . '\', ' . $this->shortName($field->type->formType()) . "::class, [\n";
            $out .= "            'label' => '" . $spec->translationKey($field) . "',\n";
            $out .= "            'required' => " . ($field->nullable || FieldType::Boolean === $field->type ? 'false' : 'true') . ",\n";
            foreach ($field->type->formOptions() as $option => $code) {
                $out .= "            '$option' => $code,\n";
            }
            $out .= "        ]);\n";
        }
        $out .= "    }\n\n";
        $out .= "    public function getBlockPrefix(): string\n    {\n        return 'app_pagepart_" . str_replace('_', '', $spec->snake()) . "type';\n    }\n\n";
        $out .= "    public function configureOptions(OptionsResolver \$resolver): void\n    {\n        parent::configureOptions(\$resolver);\n        \$resolver->setDefaults([\n            'data_class' => " . $name . "::class,\n        ]);\n    }\n}\n";

        return $out;
    }

    private function view(PagePartSpec $spec): string
    {
        $block = str_replace('_', '-', $spec->snake());
        $lines = ['<section class="' . $block . '">'];
        foreach ($spec->fields as $field) {
            $element = $block . '__' . str_replace('_', '-', $field->snake());
            $value = 'resource.' . $field->name;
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
                $lines[] = '    {% if ' . $value . ' %}';
                $lines[] = '        ' . $show;
                $lines[] = '    {% endif %}';
            } else {
                $lines[] = '    ' . $show;
            }
        }
        $lines[] = '</section>';

        return implode("\n", $lines) . "\n";
    }

    private function normalizer(PagePartSpec $spec): string
    {
        $name = $spec->name . 'PagePart';
        $uses = [
            $spec->entityClass(),
            'Hgabka\PagePartBundle\Api\FallbackPagePartNormalizer',
            'Hgabka\PagePartBundle\Api\PagePartNormalizerInterface',
            'Hgabka\PagePartBundle\Helper\HasPagePartsInterface',
            'Hgabka\PagePartBundle\Helper\PagePartInterface',
        ];

        $out = "<?php\n\nnamespace " . $this->namespaceOf($spec->normalizerClass()) . ";\n\n" . $this->uses($uses) . "\n";
        $out .= "/**\n * The scalar fields of the pagepart come from the fallback normalizer; the media fields are added as {url}.\n */\n";
        $out .= 'class ' . $name . "Normalizer implements PagePartNormalizerInterface\n{\n";
        $out .= "    public function __construct(private readonly FallbackPagePartNormalizer \$fallback)\n    {\n    }\n\n";
        $out .= "    public function supports(PagePartInterface \$pagePart): bool\n    {\n        return \$pagePart instanceof " . $name . ";\n    }\n\n";
        $out .= "    public function getType(PagePartInterface \$pagePart): ?string\n    {\n        return null;\n    }\n\n";
        $out .= "    public function normalize(PagePartInterface \$pagePart, string \$locale, ?HasPagePartsInterface \$page = null): array\n    {\n";
        $out .= "        /** @var " . $name . " \$pagePart */\n";

        $media = array_values(array_filter($spec->fields, static fn (FieldDefinition $field): bool => FieldType::Media === $field->type));
        foreach ($media as $field) {
            $out .= '        $' . $field->name . ' = $pagePart->' . $field->getter() . "();\n";
        }
        $out .= "\n        return \$this->fallback->normalize(\$pagePart, \$locale, \$page) + [\n";
        foreach ($media as $field) {
            $out .= "            '" . $field->name . "' => null === \$" . $field->name . ' ? null : [\'url\' => $' . $field->name . "->getUrl()],\n";
        }
        $out .= "        ];\n    }\n}\n";

        return $out;
    }

    /**
     * @param list<string> $uses fully qualified names, "Name as Alias" allowed
     */
    private function uses(array $uses): string
    {
        $uses = array_values(array_unique($uses));
        usort($uses, static fn (string $a, string $b): int => strcasecmp($a, $b));

        return implode('', array_map(static fn (string $use): string => 'use ' . $use . ";\n", $uses));
    }

    private function namespaceOf(string $class): string
    {
        return substr($class, 0, (int) strrpos($class, '\\'));
    }

    private function shortName(string $class): string
    {
        return substr($class, (int) strrpos($class, '\\') + 1);
    }

    /** "buttonLabel" -> "Button label" */
    private function humanize(string $name): string
    {
        return ucfirst(strtolower((string) preg_replace('/(?<=[a-z0-9])([A-Z])/', ' $1', $name)));
    }
}
