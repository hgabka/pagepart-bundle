<?php

namespace Hgabka\PagePartBundle\Form;

use Hgabka\NodeBundle\Form\Type\URLChooserType;
use Hgabka\PagePartBundle\Entity\LinkPagePart;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\Exception\AccessException;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * LinkPagePartAdminType.
 */
class LinkPagePartAdminType extends AbstractPagePartAdminType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('url', URLChooserType::class, [
                'label' => false,
                'required' => false,
            ])
            ->add('openinnewwindow', CheckboxType::class, [
                'label' => 'pagepart.link.openinnewwindow',
                'required' => false,
            ])
            ->add('text', TextType::class, [
                'label' => 'pagepart.link.text',
                'required' => false,
            ]);
    }

    public function getBlockPrefix(): string
    {
        return 'hgabka_pagepartbundle_linkpageparttype';
    }

    /**
     * @throws AccessException
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);
        $resolver->setDefaults([
            'data_class' => LinkPagePart::class,
        ]);
    }
}
