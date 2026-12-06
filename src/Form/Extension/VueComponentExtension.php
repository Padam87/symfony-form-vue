<?php

declare(strict_types=1);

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
 * The vue_data option (vars.vue_data, see FormViewHandler): true serializes the data and value of the form when it is
 * compound, eg. for a custom component that reads its data; false serializes no data of the form and its children, eg.
 * when the model is already in the app.
 */
class VueComponentExtension extends AbstractTypeExtension
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefault('vue_component', null)
            ->setAllowedTypes('vue_component', ['null', 'string'])
            ->setDefault('vue_data', null)
            ->setAllowedTypes('vue_data', ['null', 'bool'])
        ;
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        if ($options['vue_component'] !== null) {
            $view->vars['vue_component'] = $options['vue_component'];
        }

        if ($options['vue_data'] !== null) {
            $view->vars['vue_data'] = $options['vue_data'];
        }
    }

    public static function getExtendedTypes(): iterable
    {
        return [FormType::class];
    }
}
