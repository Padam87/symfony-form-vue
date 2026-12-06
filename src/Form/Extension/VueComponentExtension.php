<?php

namespace Padam87\SymfonyFormVueBundle\Form\Extension;

use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * The vue_component option: the name of the (globally registered) Vue component rendering the field, instead of the one
 * resolved from the block prefixes (vars.vue_component).
 *
 * A form type may set the var in its buildView too, eg. a form with its own layout component.
 */
class VueComponentExtension extends AbstractTypeExtension
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefault('vue_component', null)
            ->setAllowedTypes('vue_component', ['null', 'string'])
        ;
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        if ($options['vue_component'] !== null) {
            $view->vars['vue_component'] = $options['vue_component'];
        }
    }

    public static function getExtendedTypes(): iterable
    {
        return [FormType::class];
    }
}
