<?php

namespace Hgabka\PagePartBundle\Maker;

use InvalidArgumentException;
use Symfony\Component\Console\Style\SymfonyStyle;

use function in_array;

/**
 * Asks for the fields of a new entity one by one, like make:entity does. Shared by the pagepart and the page maker.
 */
final readonly class FieldPrompter
{
    /**
     * @param list<string> $taken     field names that cannot be used (the ones of the entity already)
     * @param bool         $translate whether a text field can be translated (the auto translation bundle is there)
     *
     * @throws InvalidArgumentException
     *
     * @return list<FieldDefinition>
     */
    public function prompt(SymfonyStyle $io, array $taken = [], bool $translate = false): array
    {
        $fields = [];
        $names = $taken;

        $io->writeln('');
        $io->writeln('Add the fields of the entity. Types: ' . implode(', ', FieldType::values()) . '.');

        while (true) {
            $name = $io->ask('New field name (press <return> to stop adding fields)', null, static function (?string $value) use (&$names): ?string {
                if (null === $value || '' === trim($value)) {
                    return null;
                }

                $value = trim($value);
                $error = FieldDefinition::validateName($value);
                if (null !== $error) {
                    throw new InvalidArgumentException($error);
                }
                if (in_array($value, $names, true)) {
                    throw new InvalidArgumentException(sprintf('The field "%s" is there already.', $value));
                }

                return $value;
            });

            if (null === $name) {
                return $fields;
            }

            $type = FieldType::from((string) $io->choice('Field type', FieldType::values(), FieldType::String->value));
            $required = $io->confirm('Is it required?', false);
            $translated = $translate && $type->isTranslatable() && $io->confirm('Translate it with the auto translation?', false);

            $fields[] = new FieldDefinition($name, $type, !$required, $translated);
            $names[] = $name;
            $io->writeln('');
        }
    }
}
