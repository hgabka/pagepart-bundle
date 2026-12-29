<?php

namespace Hgabka\PagePartBundle\Tests\Maker;

use DateTimeImmutable;
use FilesystemIterator;
use Hgabka\PagePartBundle\Maker\MakePagePart;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Symfony\Bundle\MakerBundle\ConsoleStyle;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;
use Symfony\Bundle\MakerBundle\Generator;
use Symfony\Bundle\MakerBundle\InputConfiguration;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

/**
 * @coversNothing
 */
class MakePagePartTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/hg_make_' . bin2hex(random_bytes(4));
        mkdir($this->root . '/config/pageparts', 0o777, true);
    }

    protected function tearDown(): void
    {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->root);
    }

    public function testItMakesTheFilesFromTheOptions(): void
    {
        $result = $this->make(['name' => 'hero', '--field' => ['heading:string:required', 'image:media'], '--api' => true]);

        $this->assertSame(
            ['src/Entity/PageParts/HeroPagePart.php', 'src/Form/PageParts/HeroPagePartAdminType.php', 'templates/PageParts/Hero/view.html.twig', 'src/Api/HeroPagePartNormalizer.php'],
            array_keys($result['files'])
        );
        $this->assertStringContainsString('class HeroPagePart extends AbstractPagePart', $result['files']['src/Entity/PageParts/HeroPagePart.php']);
        // the next steps
        $this->assertStringContainsString('Add this line to the types: list', $result['output']);
        $this->assertStringContainsString('- { name: Hero, class: App\Entity\PageParts\HeroPagePart }', $result['output']);
        $this->assertStringContainsString('make:migration', $result['output']);
        $this->assertStringContainsString("pagepart:\n    hero:\n        heading: Heading", $result['output']);
    }

    public function testTheNameIsNormalized(): void
    {
        $this->assertSame('Hero', MakePagePart::normalizeName('hero'));
        $this->assertSame('Hero', MakePagePart::normalizeName('HeroPagePart'));
        $this->assertSame('ProjectHero', MakePagePart::normalizeName('project hero'));
        $this->assertSame('ProjectHero', MakePagePart::normalizeName('project_hero'));
        $this->assertSame('ProjectHero', MakePagePart::normalizeName('  ProjectHero '));
        $this->assertSame('', MakePagePart::normalizeName('PagePart'));
    }

    public function testTheTypeIsAddedToTheConfigurationWhenAsked(): void
    {
        file_put_contents($this->root . '/config/pageparts/main.yml', "name: Main\ntypes:\n    - { name: Text, class: Hgabka\\PagePartBundle\\Entity\\TextPagePart }\n");

        $result = $this->make(['name' => 'Hero', '--config' => 'config/pageparts/main.yml', '--title' => 'Hero blokk']);

        $this->assertSame(
            "name: Main\ntypes:\n    - { name: Text, class: Hgabka\\PagePartBundle\\Entity\\TextPagePart }\n    - { name: 'Hero blokk', class: App\\Entity\\PageParts\\HeroPagePart }\n",
            $result['files']['config/pageparts/main.yml']
        );
        $this->assertStringNotContainsString('Add this line', $result['output'], 'it is done, no need to tell');
    }

    public function testWhenTheConfigurationCannotBeEditedTheLineIsShown(): void
    {
        file_put_contents($this->root . '/config/pageparts/main.yml', "name: Main\n");

        $result = $this->make(['name' => 'Hero', '--config' => 'config/pageparts/main.yml']);

        $this->assertArrayNotHasKey('config/pageparts/main.yml', $result['files']);
        $this->assertArrayHasKey('src/Entity/PageParts/HeroPagePart.php', $result['files'], 'the pagepart is made anyway');
        $this->assertStringContainsString('Could not add the type', $result['output']);
        $this->assertStringContainsString('Add this line to the types: list', $result['output']);
    }

    public function testItDoesNotOverwriteAnything(): void
    {
        mkdir($this->root . '/src/Entity/PageParts', 0o777, true);
        file_put_contents($this->root . '/src/Entity/PageParts/HeroPagePart.php', '<?php // mine');

        $this->expectException(RuntimeCommandException::class);
        $this->expectExceptionMessage('is there already');

        $this->make(['name' => 'Hero']);
    }

    public function testABadFieldIsAnErrorBeforeAnythingIsWritten(): void
    {
        $this->expectException(RuntimeCommandException::class);
        $this->expectExceptionMessage('Unknown field type "varchar"');

        $this->make(['name' => 'Hero', '--field' => ['heading:varchar']]);
    }

    public function testTheFieldsAreAskedLikeMakeEntityDoes(): void
    {
        // the name, then fields: name, type (empty: the default string), required; at last an empty name
        $result = $this->make([], ['project hero', 'heading', '', 'yes', 'image', 'media', 'no', '']);

        $entity = $result['files']['src/Entity/PageParts/ProjectHeroPagePart.php'];
        $this->assertStringContainsString("#[ORM\\Column(name: 'heading', type: 'string', length: 255, nullable: false)]", $entity);
        $this->assertStringContainsString('#[ORM\ManyToOne(targetEntity: Media::class)]', $entity);
        $this->assertStringContainsString("nullable: true, onDelete: 'SET NULL'", $entity);
    }

    public function testThePagePartWithoutFieldsIsMadeToo(): void
    {
        $result = $this->make(['name' => 'Divider']);

        $this->assertCount(3, $result['files']);
    }

    public function testTheGeneratedTemplateIsValidTwig(): void
    {
        if (!class_exists(Environment::class)) {
            $this->markTestSkipped('Twig is not installed.');
        }

        $result = $this->make(['name' => 'Hero', '--field' => ['heading:string:required', 'body:wysiwyg', 'summary:text', 'link:url', 'image:media', 'featured:boolean', 'at:datetime']]);
        $twig = new Environment(new ArrayLoader(['view' => $result['files']['templates/PageParts/Hero/view.html.twig']]));

        $html = $twig->render('view', ['resource' => new class {
            public string $heading = 'Hi <b>';

            public string $body = '<p>Body</p>';

            public string $summary = "a\nb";

            public string $link = '/x';

            public ?object $image = null;

            public bool $featured = true;

            public ?DateTimeImmutable $at = null;
        }]);

        $this->assertStringContainsString('<p class="hero__heading">Hi &lt;b&gt;</p>', $html, 'text is escaped');
        $this->assertStringContainsString('<div class="hero__body"><p>Body</p></div>', $html, 'the wysiwyg is not');
        $this->assertStringContainsString('a<br />' . "\nb", $html);
        $this->assertStringNotContainsString('<img', $html, 'no image, no tag');
    }

    /**
     * Runs the maker as the make command does (interact, then generate) with a generator that only records.
     *
     * @param array<string, mixed> $arguments the arguments and options, as for the command line
     * @param null|list<string>    $answers   the answers to the questions; null: not interactive
     *
     * @return array{files: array<string, string>, output: string}
     */
    private function make(array $arguments, ?array $answers = null): array
    {
        $maker = new MakePagePart();
        $command = new Command(MakePagePart::getCommandName());
        $maker->configureCommand($command, new InputConfiguration());

        $input = new ArrayInput($arguments, $command->getDefinition());
        $output = new BufferedOutput();
        if (null !== $answers) {
            $stream = fopen('php://memory', 'r+');
            fwrite($stream, implode("\n", $answers) . "\n");
            rewind($stream);
            $input->setStream($stream);
        }
        $input->setInteractive(null !== $answers);
        $io = new ConsoleStyle($input, $output);

        $files = [];
        $generator = $this->createStub(Generator::class);
        $generator->method('getRootNamespace')->willReturn('App');
        $generator->method('getRootDirectory')->willReturn($this->root);
        $generator->method('dumpFile')->willReturnCallback(static function (string $path, string $contents) use (&$files): void {
            $files[$path] = $contents;
        });

        if (null !== $answers) {
            $maker->interact($input, $io, $command);
        }
        $maker->generate($input, $io, $generator);

        return ['files' => $files, 'output' => $output->fetch()];
    }
}
