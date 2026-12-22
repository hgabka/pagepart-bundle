<?php

namespace Hgabka\PagePartBundle\Form;

use Hgabka\PagePartBundle\Entity\RawHTMLPagePart;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\Exception\AccessException;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * class to add content to a raw html pagepart.
 */
class RawHTMLPagePartAdminType extends AbstractPagePartAdminType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('content', TextareaType::class, [
            'label' => 'pagepart.html.content',
            'required' => false,
            'attr' => [
                'style' => 'width: 600px',
                'rows' => 32,
            ],
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'hgabka_pagepartbundle_rawhtmlpageparttype';
    }

    /**
     * @throws AccessException
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);
        $resolver->setDefaults([
            'data_class' => RawHTMLPagePart::class,
        ]);
    }
}
