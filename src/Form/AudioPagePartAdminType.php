<?php

namespace Hgabka\PagePartBundle\Form;

use Hgabka\MediaBundle\Form\Type\MediaType;
use Hgabka\PagePartBundle\Entity\AudioPagePart;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\Exception\AccessException;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AudioPagePartAdminType extends AbstractPagePartAdminType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        parent::buildForm($builder, $options);

        $builder->add('media', MediaType::class, [
            'mediatype' => 'audio',
            'label' => 'mediapagepart.audio.choose',
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'audiopageparttype';
    }

    /**
     * @throws AccessException
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);
        $resolver->setDefaults([
            'data_class' => AudioPagePart::class,
        ]);
    }
}
