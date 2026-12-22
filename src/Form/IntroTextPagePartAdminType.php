<?php

namespace Hgabka\PagePartBundle\Form;

use Hgabka\PagePartBundle\Entity\IntroTextPagePart;
use Symfony\Component\OptionsResolver\Exception\AccessException;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * IntroTextPagePartAdminType.
 */
class IntroTextPagePartAdminType extends AbstractWysiwygPagePartAdminType
{
    public function getBlockPrefix(): string
    {
        return 'introtextpageparttype';
    }

    /**
     * @throws AccessException
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);
        $resolver->setDefaults([
            'data_class' => IntroTextPagePart::class,
        ]);
    }

    protected function getContentLabel(): string
    {
        return 'hg_pagepart.intro_text.content';
    }
}
