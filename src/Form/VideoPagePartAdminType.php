<?php

namespace Hgabka\PagePartBundle\Form;

use Hgabka\MediaBundle\Form\Type\MediaType;
use Hgabka\PagePartBundle\Entity\VideoPagePart;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\Exception\AccessException;
use Symfony\Component\OptionsResolver\OptionsResolver;

class VideoPagePartAdminType extends AbstractPagePartAdminType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        parent::buildForm($builder, $options);

        $builder->add('media', MediaType::class, [
            'mediatype' => 'video',
            'label' => 'mediapagepart.video.choose',
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'videopageparttype';
    }

    /**
     * @throws AccessException
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);
        $resolver->setDefaults([
            'data_class' => VideoPagePart::class,
        ]);
    }
}
