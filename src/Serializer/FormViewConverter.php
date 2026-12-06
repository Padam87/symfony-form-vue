<?php

declare(strict_types=1);

namespace Padam87\SymfonyFormVueBundle\Serializer;

use Symfony\Component\Form\ChoiceList\View\ChoiceGroupView;
use Symfony\Component\Form\ChoiceList\View\ChoiceView;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormErrorIterator;
use Symfony\Component\Form\FormView;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Converts a form view to {vars, children} for the Vue components, shared by the serializers (FormViewHandler of JMS,
 * FormViewNormalizer of the Symfony Serializer): the vars are plain values (except the data), the children are form
 * views (serialized by the serializer).
 *
 * - choices: lists of {value, label, attr, label_translation_parameters}, groups (group_by) as {label, choices}
 * - errors: {errors: [messages]}, the field's own errors only
 * - data: the data and value of compound forms with children (the root form, embedded forms, collections) are not
 *   converted: they are the whole data (eg. an entity graph), a big payload that may expose fields that are not in the
 *   form; the model is built from the children. Choices (the value of an expanded choice), forms with a vue_component
 *   (a custom component may read them) and forms with the vue_data option keep them.
 * - without data (the vue_data: false option of a form, for the form and its children, or the form_data: false
 *   attribute of the serialization context, for every form) no data and value is converted, eg. when the model of the
 *   form is already in the app (a store). The value of checkboxes and radios is kept: it is the submitted value.
 * - translatable texts (labels, helps, placeholders, choices; TranslatableInterface): {message, parameters, domain}
 *   translated by the Vue components, other translatables (eg. enums) translated here ({message, domain: false}).
 * - server side translation: the texts are translated here, in their translation domains (like the form theme), and the translation
 *   domains are false (the Vue components do not translate them again).
 */
class FormViewConverter
{
    /**
     * The serialization context attribute: false converts no data, see the class doc.
     */
    public const string DATA_ATTRIBUTE = 'form_data';

    /**
     * @param string[] $excludedVars vars not converted, eg. the view itself (form) or the twig block cache key
     * @param bool $choicesAsList choices as lists: a json object of mixed or unordered integer keys (groups, entity ids)
     *                            would be reordered by javascript (integer keys first, ascending)
     * @param bool $compoundData convert the data and value of every compound form
     * @param bool $serverSideTranslation translate the texts here (needs the translator)
     */
    public function __construct(
        private readonly array $excludedVars = ['form', 'cache_key'],
        private readonly bool $choicesAsList = true,
        private readonly bool $compoundData = false,
        private readonly ?TranslatorInterface $translator = null,
        private readonly bool $serverSideTranslation = false,
    ) {
        if ($this->serverSideTranslation && !$this->translator instanceof TranslatorInterface) {
            throw new \LogicException('Translating the forms needs the translator (composer require symfony/translation).');
        }
    }

    /**
     * @param bool $withData false: no data at all (the form_data context attribute)
     *
     * @return array{vars: array<string, mixed>, children: array<string, FormView>}
     */
    public function convert(FormView $view, bool $withData = true): array
    {
        $vars = array_diff_key($view->vars, array_flip($this->excludedVars));

        if (!$withData || $this->isWithoutData($view)) {
            unset($vars['data']);

            $prefixes = $vars['block_prefixes'] ?? [];

            if (!\in_array('checkbox', $prefixes, true) && !\in_array('radio', $prefixes, true)) {
                unset($vars['value']);
            }
        } elseif (!$this->compoundData && empty($vars['vue_data']) && $this->isModelOfChildren($view)) {
            unset($vars['data'], $vars['value']);
        }

        unset($vars['vue_data']);

        if (($vars['errors'] ?? null) instanceof FormErrorIterator) {
            $vars['errors'] = ['errors' => array_map(
                fn (FormError $error): string => $error->getMessage(),
                iterator_to_array($vars['errors'], false)
            )];
        }

        $vars = $this->convertTexts($vars);

        return [
            'vars' => $vars,
            'children' => $view->children,
        ];
    }

    /**
     * The labels, helps, placeholders and choices: translatables converted, or everything translated (server side translation).
     *
     * @param array<string, mixed> $vars
     *
     * @return array<string, mixed>
     */
    private function convertTexts(array $vars): array
    {
        $domain = $vars['translation_domain'] ?? null;

        foreach (['label' => 'label_translation_parameters', 'help' => 'help_translation_parameters'] as $name => $parameters) {
            if (\array_key_exists($name, $vars)) {
                $vars[$name] = $this->text($vars[$name], $domain, $vars[$parameters] ?? []);
            }
        }

        if (\is_array($vars['attr'] ?? null)) {
            foreach (['placeholder', 'title'] as $name) {
                if (\array_key_exists($name, $vars['attr'])) {
                    $vars['attr'][$name] = $this->text($vars['attr'][$name], $domain, $vars['attr_translation_parameters'] ?? []);
                }
            }
        }

        // the empty choice (a string, the placeholders of the date choice widgets are arrays)
        if (\array_key_exists('placeholder', $vars) && !\is_array($vars['placeholder'])) {
            $vars['placeholder'] = $this->text($vars['placeholder'], $domain, []);
        }

        $choiceDomain = \array_key_exists('choice_translation_domain', $vars) ? $vars['choice_translation_domain'] : $domain;

        foreach (['choices', 'preferred_choices'] as $name) {
            if (\is_array($vars[$name] ?? null)) {
                $vars[$name] = $this->choices($vars[$name], $choiceDomain);
            }
        }

        if ($this->serverSideTranslation) {
            $vars['translation_domain'] = false;

            if (\array_key_exists('choice_translation_domain', $vars)) {
                $vars['choice_translation_domain'] = false;
            }
        }

        return $vars;
    }

    /**
     * @param array<ChoiceView|ChoiceGroupView> $choices
     *
     * @return array<array<string, mixed>>
     */
    private function choices(array $choices, string|false|null $domain): array
    {
        $converted = [];

        foreach ($choices as $key => $choice) {
            if ($choice instanceof ChoiceGroupView) {
                $converted[$key] = [
                    'label' => $this->text($choice->label, $domain, []),
                    'choices' => $this->choices($choice->choices, $domain),
                ];
            } else {
                $converted[$key] = [
                    'value' => $choice->value,
                    'label' => $this->text($choice->label, $domain, $choice->labelTranslationParameters),
                    'attr' => $choice->attr,
                    'label_translation_parameters' => $choice->labelTranslationParameters,
                ];
            }
        }

        return $this->choicesAsList ? array_values($converted) : $converted;
    }

    /**
     * A text of the form, like the form theme: a translatable is always translated (its own domain), a string in the
     * translation domain of the form (not when it is false).
     *
     * @param array<string, mixed> $parameters
     */
    private function text(mixed $text, string|false|null $domain, array $parameters): mixed
    {
        if ($this->serverSideTranslation) {
            if ($text instanceof TranslatableInterface) {
                return $text->trans($this->translator);
            }

            if (\is_string($text) && $text !== '' && $domain !== false) {
                return $this->translator->trans($text, $parameters, $domain);
            }

            return $text;
        }

        if ($text instanceof TranslatableMessage) {
            return [
                'message' => $text->getMessage(),
                'parameters' => $text->getParameters(),
                'domain' => $text->getDomain(),
            ];
        }

        if ($text instanceof TranslatableInterface) {
            return [
                'message' => $this->translator instanceof TranslatorInterface ? $text->trans($this->translator) : ($text instanceof \Stringable ? (string) $text : null),
                'parameters' => [],
                'domain' => false,
            ];
        }

        return $text;
    }

    /**
     * vue_data: false on the form or one of its parents.
     */
    private function isWithoutData(FormView $view): bool
    {
        for ($current = $view; $current instanceof FormView; $current = $current->parent) {
            if (false === ($current->vars['vue_data'] ?? null)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The model of the form is built from its children (createModel of the Vue package), its data is not read.
     */
    private function isModelOfChildren(FormView $view): bool
    {
        $prefixes = $view->vars['block_prefixes'] ?? [];

        return ($view->vars['compound'] ?? false)
            && \count($view->children) > 0
            && !\in_array('choice', $prefixes, true)
            && empty($view->vars['vue_component']);
    }
}
