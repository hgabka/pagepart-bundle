<?php

namespace Hgabka\PagePartBundle\Maker;

use InvalidArgumentException;

/**
 * What the maker is asked to make: a pagepart and its fields.
 */
final readonly class PagePartSpec
{
    /** @var list<FieldDefinition> */
    public array $fields;

    /**
     * @param string                $name        the name without the "PagePart" ending, e.g. "Hero", "ProjectHero"
     * @param list<FieldDefinition> $fields
     * @param string                $tablePrefix the table is "<prefix><snake name>_page_parts"
     *
     * @throws InvalidArgumentException
     */
    public function __construct(
        public string $rootNamespace,
        public string $name,
        array $fields,
        public string $tablePrefix = 'app_page_part_',
        public bool $api = false,
        public string $srcDir = 'src',
        public string $templatesDir = 'templates',
    ) {
        if (1 !== preg_match('/^[A-Z][A-Za-z0-9]*$/', $name)) {
            throw new InvalidArgumentException(sprintf('"%s" is not a pagepart name: use UpperCamelCase, e.g. "Hero" or "ProjectHero".', $name));
        }

        $names = [];
        foreach ($fields as $field) {
            if (isset($names[$field->name])) {
                throw new InvalidArgumentException(sprintf('The field "%s" is there twice.', $field->name));
            }
            $names[$field->name] = true;
        }
        $this->fields = $fields;
    }

    /** "Hero" -> "hero", "ProjectHero" -> "project_hero" */
    public function snake(): string
    {
        return strtolower((string) preg_replace('/(?<=[a-z0-9])([A-Z])/', '_$1', $this->name));
    }

    public function entityClass(): string
    {
        return $this->rootNamespace . '\Entity\PageParts\\' . $this->name . 'PagePart';
    }

    public function formClass(): string
    {
        return $this->rootNamespace . '\Form\PageParts\\' . $this->name . 'PagePartAdminType';
    }

    public function normalizerClass(): string
    {
        return $this->rootNamespace . '\Api\\' . $this->name . 'PagePartNormalizer';
    }

    /** the template, as the pagepart names it */
    public function view(): string
    {
        return 'PageParts/' . $this->name . '/view.html.twig';
    }

    public function table(): string
    {
        return $this->tablePrefix . $this->snake() . '_page_parts';
    }

    /** "pagepart.hero.heading" */
    public function translationKey(FieldDefinition $field): string
    {
        return 'pagepart.' . $this->snake() . '.' . $field->snake();
    }

    public function hasMedia(): bool
    {
        return [] !== array_filter($this->fields, static fn (FieldDefinition $field): bool => FieldType::Media === $field->type);
    }
}
