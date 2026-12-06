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
 *
 * The vue_data option: serialize the data and value of the form (vars.vue_data) when it is compound, eg. for a custom
 * component that reads its data (see FormViewHandler).
 */
class VueComponentExtension extends AbstractTypeExtension
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefault('vue_component', null)
            ->setAllowedTypes('vue_component', ['null', 'string'])
            ->setDefault('vue_data', false)
            ->setAllowedTypes('vue_data', 'bool')
        ;
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        if ($options['vue_component'] !== null) {
            $view->vars['vue_component'] = $options['vue_component'];
        }

        if ($options['vue_data']) {
            $view->vars['vue_data'] = true;
        }
    }

    public static function getExtendedTypes(): iterable
    {
        return [FormType::class];
    }
}
