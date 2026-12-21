<?php

namespace Hgabka\PagePartBundle\Maker;

use function count;
use function strlen;

/**
 * The files of a new pagepart: the entity, its admin form, its template and, for a pagepart with media, the API
 * normalizer. It only builds the content (nothing is written here), so it can be tested without a project.
 */
final readonly class PagePartScaffolder
{
    public function __construct(private FieldRenderer $renderer = new FieldRenderer())
    {
    }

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
            $lines[] = '        ' . $field->snake() . ': ' . $this->renderer->humanize($field->name);
        }

        return implode("\n", $lines) . "\n";
    }

    private function classPath(PagePartSpec $spec, string $class): string
    {
        // App\Entity\PageParts\HeroPagePart -> src/Entity/PageParts/HeroPagePart.php
        return $spec->srcDir . '/' . str_replace('\\', '/', substr($class, strlen($spec->rootNamespace) + 1)) . '.php';
    }

    private function entity(PagePartSpec $spec): string
    {
        $uses = [
            $spec->formClass(),
            'Doctrine\ORM\Mapping as ORM',
            'Hgabka\PagePartBundle\Entity\AbstractPagePart',
        ];
        foreach ($spec->fields as $field) {
            $uses = [...$uses, ...$this->renderer->entityUses($field)];
        }

        $name = $spec->name . 'PagePart';
        $out = "<?php\n\nnamespace " . $this->renderer->namespaceOf($spec->entityClass()) . ";\n\n" . $this->renderer->uses($uses) . "\n";
        $out .= "#[ORM\\Entity]\n#[ORM\\Table(name: '" . $spec->table() . "')]\nclass " . $name . " extends AbstractPagePart\n{\n";

        $members = [];
        foreach ($spec->fields as $field) {
            $members[] = $this->renderer->property($field);
        }
        foreach ($spec->fields as $field) {
            $members[] = $this->renderer->accessors($field);
        }
        $members[] = "    public function getDefaultView(): string\n    {\n        return '" . $spec->view() . "';\n    }";
        $members[] = "    public function getDefaultAdminType(): string\n    {\n        return " . $spec->name . "PagePartAdminType::class;\n    }";

        // the properties follow each other, the methods have an empty line between
        $properties = array_slice($members, 0, count($spec->fields));
        $methods = array_slice($members, count($spec->fields));
        $out .= ([] === $properties ? '' : implode("\n\n", $properties) . "\n\n") . implode("\n\n", $methods) . "\n}\n";

        return $out;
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
        $out = "<?php\n\nnamespace " . $this->renderer->namespaceOf($spec->formClass()) . ";\n\n" . $this->renderer->uses($uses) . "\n";
        $out .= 'class ' . $name . "AdminType extends AbstractPagePartAdminType\n{\n";
        $out .= "    public function buildForm(FormBuilderInterface \$builder, array \$options): void\n    {\n";
        foreach ($spec->fields as $field) {
            $out .= $this->renderer->formField($field, $spec->translationKey($field));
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
            $lines = [...$lines, ...$this->renderer->markup($field, 'resource', $block)];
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

        $out = "<?php\n\nnamespace " . $this->renderer->namespaceOf($spec->normalizerClass()) . ";\n\n" . $this->renderer->uses($uses) . "\n";
        $out .= "/**\n * The scalar fields of the pagepart come from the fallback normalizer; the media fields are added as {url}.\n */\n";
        $out .= 'class ' . $name . "Normalizer implements PagePartNormalizerInterface\n{\n";
        $out .= "    public function __construct(private readonly FallbackPagePartNormalizer \$fallback)\n    {\n    }\n\n";
        $out .= "    public function supports(PagePartInterface \$pagePart): bool\n    {\n        return \$pagePart instanceof " . $name . ";\n    }\n\n";
        $out .= "    public function getType(PagePartInterface \$pagePart): ?string\n    {\n        return null;\n    }\n\n";
        $out .= "    public function normalize(PagePartInterface \$pagePart, string \$locale, ?HasPagePartsInterface \$page = null): array\n    {\n";
        $out .= '        /** @var ' . $name . " \$pagePart */\n";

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
}
