<?php

declare(strict_types=1);

namespace Padam87\SymfonyFormVueBundle\Form\Extension;

use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Collections for the SymfonyCollection Vue component.
 *
 * - prototype_name var: the placeholder of the prototype, replaced by the name of the added entries
 * - allow_clone: the entries can be cloned (with allow_add)
 * - batch_edit: a batch row (vars.batch, an entry of the entry type, not required), its values can be copied to every
 *   entry; it is not submitted as an entry
 */
class CollectionTypeExtension extends AbstractTypeExtension
{
    public const string BATCH_NAME = '__batch__';

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'allow_clone' => false,
                'batch_edit' => false,
            ])
            ->setAllowedTypes('allow_clone', 'bool')
            ->setAllowedTypes('batch_edit', 'bool')
        ;
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if (!$options['batch_edit']) {
            return;
        }

        // the batch row is sent with the form data, it is removed before the ResizeFormListener would add it as an entry
        $builder->addEventListener(
            FormEvents::PRE_SUBMIT,
            function (FormEvent $event): void {
                $data = $event->getData();

                if (\is_array($data) && \array_key_exists(self::BATCH_NAME, $data)) {
                    unset($data[self::BATCH_NAME]);

                    $event->setData($data);
                }
            },
            1
        );
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['prototype_name'] = $options['prototype_name'];
        $view->vars['allow_clone'] = $options['allow_clone'] && $options['allow_add'];
        $view->vars['batch_edit'] = $options['batch_edit'];

        if ($options['batch_edit']) {
            $view->vars['batch'] = $this->createBatchView($view, $form, $options);
        }
    }

    /**
     * An entry of the entry type, not required (none of its fields), not mapped to the data of the collection.
     *
     * @param array<string, mixed> $options
     */
    private function createBatchView(FormView $view, FormInterface $form, array $options): FormView
    {
        $entryOptions = array_replace($options['entry_options'], $options['prototype_options'] ?? [], ['required' => false]);

        if (null !== $options['prototype_data']) {
            $entryOptions['data'] = $options['prototype_data'];
        }

        // created as a root form: without a csrf token of its own
        if ($form->getRoot()->getConfig()->hasOption('csrf_protection')) {
            $entryOptions['csrf_protection'] = false;
        }

        $batch = $form->getConfig()->getFormFactory()
            ->createNamed(self::BATCH_NAME, $options['entry_type'], null, $entryOptions)
            ->createView($view);

        $this->notRequired($batch);

        return $batch;
    }

    /**
     * The fields of a not required form are not required (FormInterface::isRequired), but their options were resolved
     * as required: the choices get the empty option of the not required choices.
     */
    private function notRequired(FormView $view): void
    {
        $vars = &$view->vars;

        if (\array_key_exists('placeholder', $vars) && $vars['placeholder'] === null && !($vars['multiple'] ?? false) && !($vars['expanded'] ?? false)) {
            $vars['placeholder'] = '';
        }

        foreach ($view->children as $child) {
            $this->notRequired($child);
        }
    }

    public static function getExtendedTypes(): iterable
    {
        return [CollectionType::class];
    }
}
