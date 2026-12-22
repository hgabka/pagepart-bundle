<?php

namespace Hgabka\PagePartBundle\Form;

use Hgabka\PagePartBundle\Entity\HeaderPagePart;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\Exception\AccessException;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * HeaderPagePartAdminType.
 */
class HeaderPagePartAdminType extends AbstractPagePartAdminType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add(
            'niv',
            ChoiceType::class,
            [
                'label' => 'pagepart.header.type',
                'choices' => ['Header 1' => '1', 'Header 2' => '2', 'Header 3' => '3', 'Header 4' => '4', 'Header 5' => '5', 'Header 6' => '6'],
                'required' => true,
            ]
        );
        $builder->add('title', TextType::class, [
            'label' => 'pagepart.header.title',
            'required' => true,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'hgabka_pagepartbundle_headerpageparttype';
    }

    /**
     * @throws AccessException
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);
        $resolver->setDefaults(
            [
                'data_class' => HeaderPagePart::class,
            ]
        );
    }
}
