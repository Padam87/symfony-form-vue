<?php

namespace Padam87\SymfonyFormVueBundle\Form\Extension;

use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;

/**
 * The prototype_name var of the collections: the placeholder of the prototype, replaced by the name of the added entries
 * (the SymfonyCollection Vue component).
 */
class CollectionTypeExtension extends AbstractTypeExtension
{
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['prototype_name'] = $options['prototype_name'];
    }

    public static function getExtendedTypes(): iterable
    {
        return [CollectionType::class];
    }
}
