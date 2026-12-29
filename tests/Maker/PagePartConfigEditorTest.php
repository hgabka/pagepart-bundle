<?php

namespace Hgabka\PagePartBundle\Tests\Maker;

use Hgabka\PagePartBundle\Maker\PagePartConfigEditor;
use PHPUnit\Framework\TestCase;

/**
 * @coversNothing
 */
class PagePartConfigEditorTest extends TestCase
{
    private const string INLINE = <<<'YAML'
        name: Main
        context: main
        config: {viewCss: ['build/main.css'], editor_mode: parfum }
        types:
            - { name: 'Hero blokk', class: App\Entity\PageParts\HeroPagePart, preview: images/pageparts/hero.svg }
            - { name: Szöveg, class: Hgabka\PagePartBundle\Entity\TextPagePart }
            # the last one
            - { name: Videó, class: Hgabka\PagePartBundle\Entity\VideoPagePart }

        presets:
            - keep
        YAML;

    public function testAnItemIsAddedAfterTheLastOneInTheStyleOfTheFile(): void
    {
        $result = new PagePartConfigEditor()->addType(self::INLINE, 'Project hero', 'App\Entity\PageParts\ProjectHeroPagePart');

        $this->assertSame(
            str_replace(
                "VideoPagePart }\n",
                "VideoPagePart }\n    - { name: 'Project hero', class: App\\Entity\\PageParts\\ProjectHeroPagePart }\n",
                self::INLINE
            ),
            $result,
            'one line is new, nothing else changes (the comment, the blank line, the other keys)'
        );
    }

    public function testBlockStyleItems(): void
    {
        $yaml = "types:\n  - name: Hero\n    class: App\\Hero\n  - name: Text\n    class: App\\Text\nother: 1\n";

        $result = new PagePartConfigEditor()->addType($yaml, 'Video', 'App\Video');

        $this->assertSame("types:\n  - name: Hero\n    class: App\\Hero\n  - name: Text\n    class: App\\Text\n  - name: Video\n    class: App\\Video\nother: 1\n", $result);
    }

    public function testTheTypesAtTheEndOfTheFile(): void
    {
        $result = new PagePartConfigEditor()->addType("types:\n    - { name: A, class: App\\A }", 'B', 'App\B');

        $this->assertSame("types:\n    - { name: A, class: App\\A }\n    - { name: B, class: App\\B }", $result);
    }

    public function testAnExistingTypeIsLeftAlone(): void
    {
        $this->assertSame(self::INLINE, new PagePartConfigEditor()->addType(self::INLINE, 'Hero again', 'App\Entity\PageParts\HeroPagePart'));
    }

    public function testNoListMeansNoEdit(): void
    {
        $editor = new PagePartConfigEditor();

        $this->assertNull($editor->addType("name: Main\ncontext: main\n", 'A', 'App\A'));
        $this->assertNull($editor->addType("types:\n", 'A', 'App\A'), 'an empty list: there is no style to follow');
        $this->assertNull($editor->addType("types: []\n", 'A', 'App\A'));
    }

    public function testTheTitleIsQuotedWhenNeeded(): void
    {
        $editor = new PagePartConfigEditor();

        $this->assertSame("- { name: 'It''s: a title', class: App\\A }", $editor->line("It's: a title", 'App\A'));
        $this->assertSame('- { name: Hero, class: App\A }', $editor->line('Hero', 'App\A'));
    }
}
