<?php

namespace Hgabka\PagePartBundle\Tests\Maker;

use DateTimeImmutable;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\Driver\AttributeDriver;
use Doctrine\Persistence\Mapping\RuntimeReflectionService;
use FilesystemIterator;
use Hgabka\MediaBundle\Entity\Media;
use Hgabka\PagePartBundle\Api\FallbackPagePartNormalizer;
use Hgabka\PagePartBundle\Maker\FieldDefinition;
use Hgabka\PagePartBundle\Maker\GeneratedFile;
use Hgabka\PagePartBundle\Maker\PagePartScaffolder;
use Hgabka\PagePartBundle\Maker\PagePartSpec;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Symfony\Component\Form\FormBuilderInterface;

use function dirname;

use const PHP_BINARY;

/**
 * The files of a new pagepart. The content is compared with the files in tests/Maker/snapshots: a failing test
 * means the generated code changed. If it is deliberate, regenerate and commit them with the change:
 *
 *     UPDATE_SNAPSHOTS=1 vendor/bin/phpunit tests/Maker
 *
 * @coversNothing
 */
class PagePartScaffolderTest extends TestCase
{
    private static int $counter = 0;

    /** @var list<string> */
    private array $directories = [];

    protected function tearDown(): void
    {
        foreach ($this->directories as $directory) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $file) {
                $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
            }
            rmdir($directory);
        }
    }

    public function testTheFilesAndTheirPaths(): void
    {
        $files = new PagePartScaffolder()->scaffold(new PagePartSpec('App', 'ProjectHero', $this->fields(), api: true));

        $this->assertSame(
            ['src/Entity/PageParts/ProjectHeroPagePart.php', 'src/Form/PageParts/ProjectHeroPagePartAdminType.php', 'templates/PageParts/ProjectHero/view.html.twig', 'src/Api/ProjectHeroPagePartNormalizer.php'],
            array_map(static fn (GeneratedFile $file): string => $file->path, $files)
        );
    }

    public function testTheContentIsAsTheSnapshots(): void
    {
        $spec = new PagePartSpec('App', 'ProjectHero', $this->fields(), api: true);
        $files = $this->scaffold($spec);

        $this->assertMatchesSnapshot('entity.php.txt', $files['ProjectHeroPagePart.php']->contents);
        $this->assertMatchesSnapshot('form.php.txt', $files['ProjectHeroPagePartAdminType.php']->contents);
        $this->assertMatchesSnapshot('view.twig.txt', $files['view.html.twig']->contents);
        $this->assertMatchesSnapshot('normalizer.php.txt', $files['ProjectHeroPagePartNormalizer.php']->contents);
        $this->assertMatchesSnapshot('translations.yaml.txt', new PagePartScaffolder()->translations($spec));
    }

    public function testThereIsNoNormalizerWithoutApiOrWithoutMedia(): void
    {
        $this->assertArrayNotHasKey('ProjectHeroPagePartNormalizer.php', $this->scaffold(new PagePartSpec('App', 'ProjectHero', $this->fields())));
        $this->assertArrayNotHasKey('NotePagePartNormalizer.php', $this->scaffold(new PagePartSpec('App', 'Note', [FieldDefinition::parse('text:text')], api: true)), 'the fallback normalizer covers the scalar fields');
    }

    public function testThePagePartWithoutFieldsIsValid(): void
    {
        $files = $this->scaffold(new PagePartSpec('App', 'Divider', []));

        $this->assertStringContainsString('class DividerPagePart extends AbstractPagePart', $files['DividerPagePart.php']->contents);
        $this->assertSame("<section class=\"divider\">\n</section>\n", $files['view.html.twig']->contents);
        $this->assertSame(0, $this->lint($files['DividerPagePart.php']->contents));
        $this->assertSame(0, $this->lint($files['DividerPagePartAdminType.php']->contents));
    }

    public function testEveryGeneratedPhpFileIsValid(): void
    {
        foreach ($this->scaffold(new PagePartSpec('App', 'ProjectHero', $this->fields(), api: true)) as $name => $file) {
            if (str_ends_with($name, '.php')) {
                $this->assertSame(0, $this->lint($file->contents), $name . ' has a syntax error');
            }
        }
    }

    public function testTheEntityIsMappedAndWorks(): void
    {
        [$namespace, $directory] = $this->load(new PagePartSpec('App', 'Hero', $this->fields(), api: true));
        $class = $namespace . '\Entity\PageParts\HeroPagePart';

        $metadata = new ClassMetadata($class);
        $metadata->initializeReflection(new RuntimeReflectionService());
        new AttributeDriver([$directory . '/src/Entity/PageParts'])->loadMetadataForClass($class, $metadata);

        $this->assertSame('app_page_part_hero_page_parts', $metadata->getTableName());
        $this->assertEqualsCanonicalizing(
            ['id', 'heading', 'body', 'summary', 'link', 'featured', 'publishedAt', 'price', 'count'],
            array_keys(array_intersect_key($metadata->fieldMappings, array_flip(['heading', 'body', 'summary', 'link', 'featured', 'publishedAt', 'price', 'count', 'id'])))
        );
        $this->assertFalse($metadata->fieldMappings['heading']->nullable);
        $this->assertTrue($metadata->fieldMappings['body']->nullable);
        $this->assertSame('datetime_immutable', $metadata->fieldMappings['publishedAt']->type);
        $this->assertSame(Media::class, $metadata->associationMappings['image']->targetEntity);
        $this->assertSame(Media::class, $metadata->associationMappings['photo']->targetEntity);

        /** @var object $pagePart */
        $pagePart = new $class();
        $pagePart->setHeading('Hello')->setFeatured(true)->setPublishedAt(new DateTimeImmutable('2026-01-02'));
        $this->assertSame('Hello', $pagePart->getHeading());
        $this->assertTrue($pagePart->isFeatured());
        $this->assertSame('PageParts/Hero/view.html.twig', $pagePart->getDefaultView());
        $this->assertSame($namespace . '\Form\PageParts\HeroPagePartAdminType', $pagePart->getDefaultAdminType());
    }

    public function testTheFormHasTheFieldsOfTheEntity(): void
    {
        [$namespace] = $this->load(new PagePartSpec('App', 'Hero', $this->fields()));
        $class = $namespace . '\Form\PageParts\HeroPagePartAdminType';

        $added = [];
        $builder = $this->createStub(FormBuilderInterface::class);
        $builder->method('add')->willReturnCallback(static function (string $name, string $type, array $options) use (&$added, $builder) {
            $added[$name] = [basename(str_replace('\\', '/', $type)), $options];

            return $builder;
        });

        new $class()->buildForm($builder, []);

        $this->assertSame(['heading', 'body', 'summary', 'link', 'image', 'photo', 'featured', 'publishedAt', 'price', 'count'], array_keys($added));
        $this->assertSame(['TextType', ['label' => 'pagepart.hero.heading', 'required' => true]], $added['heading']);
        $this->assertSame('WysiwygType', $added['body'][0]);
        $this->assertSame('URLChooserType', $added['link'][0]);
        $this->assertSame(['label' => 'pagepart.hero.image', 'mediatype' => 'image', 'required' => false], $this->sorted($added['image'][1]));
        $this->assertFalse($added['featured'][1]['required'], 'a checkbox is never required');
        $this->assertSame('single_text', $added['publishedAt'][1]['widget']);
    }

    public function testTheNormalizerAddsTheUrlOfTheMedia(): void
    {
        [$namespace] = $this->load(new PagePartSpec('App', 'Hero', [FieldDefinition::parse('heading:string'), FieldDefinition::parse('image:media')], api: true));
        $entity = $namespace . '\Entity\PageParts\HeroPagePart';
        $normalizer = $namespace . '\Api\HeroPagePartNormalizer';

        $media = $this->createStub(Media::class);
        $media->method('getUrl')->willReturn('/uploads/hero.jpg');
        $pagePart = new $entity();
        $pagePart->setHeading('Hello')->setImage($media);

        $normalizer = new $normalizer(new FallbackPagePartNormalizer());

        $this->assertTrue($normalizer->supports($pagePart));
        $this->assertSame(['heading' => 'Hello', 'image' => ['url' => '/uploads/hero.jpg']], $normalizer->normalize($pagePart, 'hu'));
        $this->assertSame(['heading' => null, 'image' => null], $normalizer->normalize(new $entity(), 'hu'), 'no media: null');
    }

    public function testTheNameAndTheTablePrefixAreChecked(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PagePartSpec('App', 'hero', []);
    }

    public function testAFieldTwiceIsAnError(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('twice');

        new PagePartSpec('App', 'Hero', [FieldDefinition::parse('a:string'), FieldDefinition::parse('a:text')]);
    }

    public function testTheTablePrefixIsConfigurable(): void
    {
        $files = $this->scaffold(new PagePartSpec('App', 'ProjectHero', [], tablePrefix: 'site_part_'));

        $this->assertStringContainsString("name: 'site_part_project_hero_page_parts'", $files['ProjectHeroPagePart.php']->contents);
    }

    /**
     * @return list<FieldDefinition>
     */
    private function fields(): array
    {
        return array_map(FieldDefinition::parse(...), [
            'heading:string:required:translate',
            'body:wysiwyg:translate',
            'summary:text',
            'link:url',
            'image:media',
            'photo:media:required',
            'featured:boolean',
            'publishedAt:datetime',
            'price:decimal',
            'count:integer:required',
        ]);
    }

    /**
     * @return array<string, GeneratedFile> by the end of the path
     */
    private function scaffold(PagePartSpec $spec): array
    {
        $files = [];
        foreach (new PagePartScaffolder()->scaffold($spec) as $file) {
            $files[basename($file->path)] = $file;
        }

        return $files;
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private function sorted(array $options): array
    {
        ksort($options);

        return $options;
    }

    /**
     * Writes the files into a temporary project and loads the classes, in a namespace of their own.
     *
     * @return array{string, string} the root namespace, the directory
     */
    private function load(PagePartSpec $spec): array
    {
        $namespace = 'HgMakerTest' . ++self::$counter;
        $spec = new PagePartSpec($namespace, $spec->name, $spec->fields, $spec->tablePrefix, $spec->api);
        $directory = sys_get_temp_dir() . '/hg_maker_' . bin2hex(random_bytes(4));
        $this->directories[] = $directory;

        $paths = [];
        foreach (new PagePartScaffolder()->scaffold($spec) as $file) {
            @mkdir(dirname($directory . '/' . $file->path), 0o777, true);
            file_put_contents($directory . '/' . $file->path, $file->contents);
            if (str_ends_with($file->path, '.php')) {
                $paths[] = $directory . '/' . $file->path;
            }
        }
        foreach ($paths as $path) {
            require_once $path;
        }
        // the cleanup removes the files at the end: remember the directories of the classes too
        $this->directories = array_values(array_unique($this->directories));

        return [$namespace, $directory];
    }

    private function lint(string $contents): int
    {
        $file = tempnam(sys_get_temp_dir(), 'hg_lint');
        file_put_contents($file, $contents);
        exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $output, $code);
        unlink($file);

        return $code;
    }

    private function assertMatchesSnapshot(string $name, string $actual): void
    {
        $file = __DIR__ . '/snapshots/' . $name;

        if ('' !== (string) getenv('UPDATE_SNAPSHOTS')) {
            file_put_contents($file, $actual);
            $this->addToAssertionCount(1);

            return;
        }

        $this->assertFileExists($file, 'Missing snapshot, generate it with UPDATE_SNAPSHOTS=1');
        $this->assertSame(file_get_contents($file), $actual, 'The generated ' . $name . ' changed (see the class comment).');
    }
}
