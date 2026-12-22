<?php

namespace Hgabka\PagePartBundle\Form;

use Hgabka\NodeBundle\Form\Type\URLChooserType;
use Hgabka\PagePartBundle\Entity\ButtonPagePart;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\Exception\AccessException;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ButtonPagePartAdminType extends AbstractPagePartAdminType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        parent::buildForm($builder, $options);

        $builder
            ->add('linkUrl', URLChooserType::class, [
                'label' => 'hg_pagepart.button.link_url',
                'required' => true,
            ])
            ->add('linkText', TextType::class, [
                'label' => 'hg_pagepart.button.link_text',
                'required' => true,
            ])
            ->add('linkNewWindow', CheckboxType::class, [
                'label' => 'hg_pagepart.button.link_new_window',
                'required' => false,
            ])
            ->add('type', ChoiceType::class, [
                'label' => 'hg_pagepart.button.type.label',
                'choices' => $this->choices(ButtonPagePart::TYPES, 'type'),
                'placeholder' => false,
                'required' => true,
            ])
            ->add('size', ChoiceType::class, [
                'label' => 'hg_pagepart.button.size.label',
                'choices' => $this->choices(ButtonPagePart::SIZES, 'size'),
                'placeholder' => false,
                'required' => true,
            ])
            ->add('position', ChoiceType::class, [
                'label' => 'hg_pagepart.button.position.label',
                'choices' => $this->choices(ButtonPagePart::POSITIONS, 'position'),
                'placeholder' => false,
                'required' => true,
            ]);
    }

    public function getBlockPrefix(): string
    {
        return 'buttonpageparttype';
    }

    /**
     * @throws AccessException
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);
        $resolver->setDefaults([
            'data_class' => ButtonPagePart::class,
        ]);
    }

    /**
     * Translation key => value choices.
     *
     * @param list<string> $values
     *
     * @return array<string, string>
     */
    private function choices(array $values, string $group): array
    {
        $choices = [];
        foreach ($values as $value) {
            $choices['hg_pagepart.button.' . $group . '.' . $value] = $value;
        }

        return $choices;
    }
}
