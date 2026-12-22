<?php

namespace Hgabka\PagePartBundle\Form;

use Hgabka\MediaBundle\Form\Type\MediaType;
use Hgabka\NodeBundle\Form\Type\URLChooserType;
use Hgabka\PagePartBundle\Entity\ImagePagePart;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\Exception\AccessException;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * ImagePagePartAdminType.
 */
class ImagePagePartAdminType extends AbstractPagePartAdminType
{
    /**
     * Builds the form.
     *
     * This method is called for each type in the hierarchy starting form the
     * top most type. Type extensions can further modify the form.
     *
     * @param FormBuilderInterface $builder The form builder
     *
     * @see FormTypeExtensionInterface::buildForm()
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        parent::buildForm($builder, $options);

        $builder->add('media', MediaType::class, [
            'label' => 'mediapagepart.image.choosefile',
            'mediatype' => 'image',
            'required' => true,
        ]);
        $builder->add('caption', TextType::class, [
            'required' => false,
            'label' => 'mediapagepart.image.caption',
        ]);
        $builder->add('altText', TextType::class, [
            'required' => false,
            'label' => 'mediapagepart.image.alttext',
        ]);
        $builder->add('link', URLChooserType::class, [
            'required' => false,
            'label' => 'mediapagepart.image.link',
        ]);
        $builder->add('openInNewWindow', CheckboxType::class, [
            'required' => false,
            'label' => 'mediapagepart.image.openinnewwindow',
            'label_attr' => [
                'style' => 'margin-left: 5px',
            ],
        ]);
    }

    /**
     * Returns the name of this type.
     *
     * @return string The name of this type
     */
    public function getBlockPrefix(): string
    {
        return 'imagepageparttype';
    }

    /**
     * Sets the default options for this type.
     *
     * @param OptionsResolver $resolver the resolver for the options
     *
     * @throws AccessException
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);
        $resolver->setDefaults([
            'data_class' => ImagePagePart::class,
        ]);
    }
}
