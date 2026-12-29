<?php

namespace Hgabka\PagePartBundle\Tests\Form;

use Hgabka\PagePartBundle\Entity\IntroTextPagePart;
use Hgabka\PagePartBundle\Entity\TextPagePart;
use Hgabka\PagePartBundle\Form\IntroTextPagePartAdminType;
use Hgabka\PagePartBundle\Form\TextPagePartAdminType;
use Hgabka\UtilsBundle\Form\WysiwygType;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Form\PreloadedExtension;
use Symfony\Component\Form\Test\TypeTestCase;

/**
 * @coversNothing
 */
#[AllowMockObjectsWithoutExpectations]
class WysiwygPagePartAdminTypesTest extends TypeTestCase
{
    /**
     * @return array<string, array{class-string, class-string, string, string}>
     */
    public static function types(): array
    {
        return [
            'text' => [TextPagePartAdminType::class, TextPagePart::class, 'pagepart.text.content', 'hgabka_pagepartbundle_textpageparttype'],
            'intro text' => [IntroTextPagePartAdminType::class, IntroTextPagePart::class, 'hg_pagepart.intro_text.content', 'introtextpageparttype'],
        ];
    }

    #[DataProvider('types')]
    public function testTheContentIsAWysiwygField(string $type, string $dataClass, string $label, string $prefix): void
    {
        $form = $this->factory->create($type);

        $this->assertSame($dataClass, $form->getConfig()->getOption('data_class'));
        $this->assertSame($prefix, $form->getConfig()->getType()->getBlockPrefix());
        $content = $form->get('content');
        $this->assertSame(WysiwygType::class, $content->getConfig()->getType()->getInnerType()::class);
        $this->assertSame($label, $content->getConfig()->getOption('label'));
        $this->assertFalse($content->isRequired());
        $this->assertSame(['class' => 'form-control'], $content->getConfig()->getOption('attr'));
        $this->assertNull($content->getConfig()->getOption('config'));
    }

    /**
     * @return array<string, array{class-string}>
     */
    public static function typeClasses(): array
    {
        return array_map(static fn (array $type): array => [$type[0]], self::types());
    }

    #[DataProvider('typeClasses')]
    public function testTheEditorSettingsAreTakenFromTheConfig(string $type): void
    {
        $form = $this->factory->create($type, null, ['config' => ['editorCss' => '/css/editor.css', 'editor_mode' => 'simple']]);

        $content = $form->get('content')->getConfig();
        $this->assertSame(['contentsCss' => '/css/editor.css'], $content->getOption('config'));
        $this->assertSame(['class' => 'form-control', 'type' => 'simple'], $content->getOption('attr'));
    }

    protected function getExtensions(): array
    {
        return [new PreloadedExtension([new WysiwygType(), new TextPagePartAdminType(), new IntroTextPagePartAdminType()], [])];
    }
}
