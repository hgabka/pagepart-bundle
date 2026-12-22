<?php

namespace Hgabka\PagePartBundle\Maker;

use Hgabka\AutoTranslationBundle\Attribute\Translate;
use InvalidArgumentException;
use Symfony\Bundle\MakerBundle\ConsoleStyle;
use Symfony\Bundle\MakerBundle\DependencyBuilder;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;
use Symfony\Bundle\MakerBundle\Generator;
use Symfony\Bundle\MakerBundle\InputConfiguration;
use Symfony\Bundle\MakerBundle\Maker\AbstractMaker;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

use function is_string;

use const PREG_SPLIT_NO_EMPTY;

/**
 * bin/console make:hgabka:pagepart Hero
 *
 * Makes a pagepart: the entity, the admin form and the template (and with --api the normalizer of the headless API),
 * and can add it to the list of a pagepart configuration. It never changes an existing class: the rest is for
 * the developer (the migration, the labels), and the maker says what.
 */
final class MakePagePart extends AbstractMaker
{
    /** @var null|list<FieldDefinition> the fields asked in interact() */
    private ?array $fields = null;

    public function __construct(
        private readonly PagePartScaffolder $scaffolder = new PagePartScaffolder(),
        private readonly PagePartConfigEditor $configEditor = new PagePartConfigEditor(),
        private readonly FieldPrompter $prompter = new FieldPrompter(),
    ) {
    }

    public static function getCommandName(): string
    {
        return 'make:hgabka:pagepart';
    }

    public static function getCommandDescription(): string
    {
        return 'Creates a pagepart: entity, admin form and template';
    }

    /**
     * @throws \Symfony\Component\Console\Exception\InvalidArgumentException
     */
    public function configureCommand(Command $command, InputConfiguration $inputConfig): void
    {
        $command
            ->addArgument('name', InputArgument::OPTIONAL, 'The name of the pagepart, without the "PagePart" ending (e.g. <fg=yellow>Hero</>)')
            ->addOption('field', 'f', InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'A field as name:type[:required][:translate], e.g. <fg=yellow>heading:string:required:translate</> (types: ' . implode(', ', FieldType::values()) . '). Without it the fields are asked')
            ->addOption('config', null, InputOption::VALUE_REQUIRED, 'A pagepart configuration to add the type to (e.g. <fg=yellow>config/pageparts/main.yml</>)')
            ->addOption('title', null, InputOption::VALUE_REQUIRED, 'The name of the pagepart in the chooser of the admin (with --config)')
            ->addOption('api', null, InputOption::VALUE_NONE, 'Make the normalizer of the headless API too (for the media fields; the scalar ones need none)')
            ->addOption('table-prefix', null, InputOption::VALUE_REQUIRED, 'The prefix of the table name', 'app_page_part_')
            ->setHelp('Creates src/Entity/PageParts/<Name>PagePart.php, src/Form/PageParts/<Name>PagePartAdminType.php and templates/PageParts/<Name>/view.html.twig.')
        ;
    }

    public function configureDependencies(DependencyBuilder $dependencies): void
    {
    }

    /**
     * @throws \Symfony\Component\Console\Exception\InvalidArgumentException
     * @throws InvalidArgumentException
     */
    public function interact(InputInterface $input, ConsoleStyle $io, Command $command): void
    {
        if (null === $input->getArgument('name')) {
            $input->setArgument('name', $io->ask('The name of the pagepart, without the "PagePart" ending (e.g. Hero)', null, static function (?string $value): string {
                $name = self::normalizeName((string) $value);
                if ('' === $name) {
                    throw new InvalidArgumentException('Give a name.');
                }

                return $name;
            }));
        }

        if ([] === $input->getOption('field')) {
            $this->fields = $this->prompter->prompt($io, [], class_exists(Translate::class));
        }
    }

    /**
     * @throws RuntimeCommandException
     * @throws \Symfony\Component\Console\Exception\InvalidArgumentException
     */
    public function generate(InputInterface $input, ConsoleStyle $io, Generator $generator): void
    {
        try {
            $fields = $this->fields ?? array_values(array_map(FieldDefinition::parse(...), (array) $input->getOption('field')));
            $spec = new PagePartSpec(
                $generator->getRootNamespace(),
                self::normalizeName((string) $input->getArgument('name')),
                $fields,
                (string) $input->getOption('table-prefix'),
                (bool) $input->getOption('api'),
            );
        } catch (InvalidArgumentException $e) {
            throw new RuntimeCommandException($e->getMessage());
        }

        $root = $generator->getRootDirectory();
        $files = $this->scaffolder->scaffold($spec);
        foreach ($files as $file) {
            if (file_exists($root . '/' . $file->path)) {
                throw new RuntimeCommandException(sprintf('%s is there already: the maker does not overwrite files.', $file->path));
            }
        }

        $listLine = $this->configEditor->line($this->title($spec, $input), $spec->entityClass());
        $configDone = false;
        $configPath = $input->getOption('config');
        if (is_string($configPath) && '' !== $configPath) {
            $path = $root . '/' . ltrim($configPath, '/');
            $edited = is_file($path) ? $this->configEditor->addType((string) file_get_contents($path), $this->title($spec, $input), $spec->entityClass()) : null;
            if (null === $edited) {
                $io->warning(sprintf('Could not add the type to %s (no "types:" list found there).', $configPath));
            } else {
                $generator->dumpFile($configPath, $edited);
                $configDone = true;
            }
        }

        foreach ($files as $file) {
            $generator->dumpFile($file->path, $file->contents);
        }
        $generator->writeChanges();

        $this->writeSuccessMessage($io);

        $io->text('Next steps:');
        $io->listing(array_filter([
            $configDone ? null : sprintf('Add this line to the <fg=yellow>types:</> list of a config/pageparts/*.yml: <fg=yellow>%s</>', $listLine),
            'Make the migration: <fg=yellow>bin/console make:migration</> (or doctrine:migrations:diff)',
            'Add the labels to your translations:',
        ]));
        $io->writeln('');
        $io->writeln(rtrim($this->scaffolder->translations($spec)));
        $io->writeln('');
        if ($spec->api && !$spec->hasMedia()) {
            $io->note('--api: the pagepart has no media field, and the scalar fields are exposed by the fallback normalizer already, so there is no normalizer to make.');
        }
        $io->text('The template is a start: write its markup and style.');
    }

    /** "hero", "Hero", "HeroPagePart", "project hero" -> "Hero", "ProjectHero" */
    public static function normalizeName(string $value): string
    {
        $value = preg_replace('/PagePart$/', '', trim($value)) ?? '';
        $parts = preg_split('/[\s_\-]+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return implode('', array_map(static fn (string $part): string => ucfirst($part), $parts));
    }

    /**
     * @throws \Symfony\Component\Console\Exception\InvalidArgumentException
     */
    private function title(PagePartSpec $spec, InputInterface $input): string
    {
        $title = $input->getOption('title');
        if (is_string($title) && '' !== $title) {
            return $title;
        }

        return ucfirst(strtolower((string) preg_replace('/(?<=[a-z0-9])([A-Z])/', ' $1', $spec->name)));
    }
}
