<?php

namespace Hgabka\PagePartBundle\Form;

use Hgabka\PagePartBundle\Entity\TextPagePart;
use Symfony\Component\OptionsResolver\Exception\AccessException;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * TextPagePartAdminType.
 */
class TextPagePartAdminType extends AbstractWysiwygPagePartAdminType
{
    public function getBlockPrefix(): string
    {
        return 'hgabka_pagepartbundle_textpageparttype';
    }

    /**
     * @throws AccessException
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);
        $resolver->setDefaults([
            'data_class' => TextPagePart::class,
        ]);
    }

    protected function getContentLabel(): string
    {
        return 'pagepart.text.content';
    }
}
