<?php

namespace Padam87\SymfonyFormVueBundle\Serializer;

use JMS\Serializer\Context;
use JMS\Serializer\GraphNavigator;
use JMS\Serializer\Handler\SubscribingHandlerInterface;
use JMS\Serializer\JsonSerializationVisitor;
use Symfony\Component\Form\ChoiceList\View\ChoiceGroupView;
use Symfony\Component\Form\ChoiceList\View\ChoiceView;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormErrorIterator;
use Symfony\Component\Form\FormView;

/**
 * Serializes form views as {vars, children} for the Vue components (the SymfonyForm component and its fields).
 *
 * Choices are serialized as lists of {value, label, attr, label_translation_parameters}, groups (group_by) as {label, choices}.
 * The errors of a field are serialized as {errors: [messages]}, its own errors only (the error handler of the
 * serializer would add the errors of every child, for every field).
 *
 * The data and value of compound forms with children (the root form, embedded forms, collections) are not serialized:
 * they are the whole data (eg. an entity graph), a big payload that may expose fields that are not in the form. The
 * model is built from the children. Choices (the value of an expanded choice), date times (the model of their date and
 * time children), forms with a vue_component (a custom component may read them) and forms with the vue_data option keep them.
 */
class FormViewHandler implements SubscribingHandlerInterface
{
    /**
     * @param string[] $excludedVars vars not serialized, eg. the view itself (form) or the twig block cache key
     * @param bool $choicesAsList choices as lists: a json object of mixed or unordered integer keys (groups, entity ids)
     *                            would be reordered by javascript (integer keys first, ascending)
     * @param bool $compoundData serialize the data and value of every compound form
     */
    public function __construct(
        private readonly array $excludedVars = ['form', 'cache_key'],
        private readonly bool $choicesAsList = true,
        private readonly bool $compoundData = false,
    ) {
    }

    public static function getSubscribingMethods(): array
    {
        return [
            [
                'direction' => GraphNavigator::DIRECTION_SERIALIZATION,
                'format' => 'json',
                'type' => ChoiceView::class,
                'method' => 'serializeChoiceView',
            ],
            [
                'direction' => GraphNavigator::DIRECTION_SERIALIZATION,
                'format' => 'json',
                'type' => ChoiceGroupView::class,
                'method' => 'serializeChoiceGroupView',
            ],
            [
                'direction' => GraphNavigator::DIRECTION_SERIALIZATION,
                'format' => 'json',
                'type' => FormView::class,
                'method' => 'serializeFormView',
            ],
        ];
    }

    /**
     * @return array{value: string, label: mixed, attr: mixed, label_translation_parameters: mixed}
     */
    public function serializeChoiceView(JsonSerializationVisitor $visitor, ChoiceView $view, array $type, Context $context): array
    {
        return [
            'value' => $view->value,
            'label' => $view->label,
            'attr' => $view->attr,
            'label_translation_parameters' => $view->labelTranslationParameters,
        ];
    }

    /**
     * @return array{label: string, choices: mixed}
     */
    public function serializeChoiceGroupView(JsonSerializationVisitor $visitor, ChoiceGroupView $view, array $type, Context $context): array
    {
        return [
            'label' => $view->label,
            'choices' => $visitor->visitArray($this->choicesAsList ? array_values($view->choices) : $view->choices, ['name' => 'array']),
        ];
    }

    /**
     * @return array{vars: mixed, children: mixed}
     */
    public function serializeFormView(JsonSerializationVisitor $visitor, FormView $view, array $type, Context $context): array
    {
        $vars = array_diff_key($view->vars, array_flip($this->excludedVars));

        if (!$this->compoundData && empty($vars['vue_data']) && $this->isModelOfChildren($view)) {
            unset($vars['data'], $vars['value']);
        }

        unset($vars['vue_data']);

        foreach (['choices', 'preferred_choices'] as $name) {
            if ($this->choicesAsList && \is_array($vars[$name] ?? null)) {
                $vars[$name] = array_values($vars[$name]);
            }
        }

        if (($vars['errors'] ?? null) instanceof FormErrorIterator) {
            $vars['errors'] = ['errors' => array_values(array_map(
                fn (FormError $error) => $error->getMessage(),
                iterator_to_array($vars['errors'], false)
            ))];
        }

        return [
            'vars' => $visitor->visitArray($vars, []),
            'children' => $visitor->visitArray($view->children, ['name' => 'array', 'params' => [['name' => 'string'], ['name' => FormView::class]]]),
        ];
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
            && !\in_array('datetime', $prefixes, true)
            && empty($view->vars['vue_component']);
    }
}
