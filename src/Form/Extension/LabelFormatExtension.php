<?php

declare(strict_types=1);

namespace Padam87\SymfonyFormVueBundle\Form\Extension;

use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\ButtonType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;

/**
 * The label of a field without a label is resolved by the form theme in twig (form_label_content): its label_format
 * (%name% and %id% replaced), or its humanized name. The Vue components get the resolved label instead.
 */
class LabelFormatExtension extends AbstractTypeExtension
{
    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $label = $view->vars['label'] ?? null;

        if ($label !== null && $label !== '') {
            return;
        }

        $name = (string) $view->vars['name'];

        if (null !== $format = $view->vars['label_format'] ?? null) {
            $view->vars['label'] = strtr((string) $format, [
                '%name%' => $name,
                '%id%' => $view->vars['id'],
            ]);

            return;
        }

        $view->vars['label'] = self::humanize($name);
    }

    /**
     * The humanize filter of the twig bridge (FormExtension::humanize).
     */
    public static function humanize(string $text): string
    {
        return ucfirst(strtolower(trim((string) preg_replace(['/([A-Z])/', '/[_\s]+/'], ['_$1', ' '], $text))));
    }

    public static function getExtendedTypes(): iterable
    {
        return [FormType::class, ButtonType::class];
    }
}
