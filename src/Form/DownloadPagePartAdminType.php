<?php

namespace Hgabka\PagePartBundle\Form;

use Hgabka\MediaBundle\Form\Type\MediaType;
use Hgabka\PagePartBundle\Entity\DownloadPagePart;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\Exception\AccessException;
use Symfony\Component\OptionsResolver\OptionsResolver;

class DownloadPagePartAdminType extends AbstractPagePartAdminType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        parent::buildForm($builder, $options);

        $builder->add('media', MediaType::class, [
            'label' => 'mediapagepart.download.choosefile',
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'downloadpageparttype';
    }

    /**
     * @throws AccessException
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);
        $resolver->setDefaults([
            'data_class' => DownloadPagePart::class,
        ]);
    }
}
