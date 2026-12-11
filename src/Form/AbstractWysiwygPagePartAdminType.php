<?php

namespace Hgabka\PagePartBundle\Form;

use Hgabka\UtilsBundle\Form\WysiwygType;
use Symfony\Component\Form\FormBuilderInterface;

/**
 * The common part of the admin types of the pageparts with one wysiwyg content.
 */
abstract class AbstractWysiwygPagePartAdminType extends AbstractPagePartAdminType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        parent::buildForm($builder, $options);

        $params = [
            'label' => $this->getContentLabel(),
            'required' => false,
            'attr' => [
                'class' => 'form-control',
            ],
        ];
        if (isset($options['config']['editorCss'])) {
            $params['config'] = [
                'contentsCss' => $options['config']['editorCss'],
            ];
        }

        if (isset($options['config']['editor_mode'])) {
            $params['attr']['type'] = $options['config']['editor_mode'];
        }

        $builder->add('content', WysiwygType::class, $params);
    }

    /**
     * The translation key of the label of the content field.
     */
    abstract protected function getContentLabel(): string;
}
