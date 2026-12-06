<?php

declare(strict_types=1);

namespace Padam87\SymfonyFormVueBundle\Serializer;

use JMS\Serializer\Context;
use JMS\Serializer\GraphNavigator;
use JMS\Serializer\Handler\SubscribingHandlerInterface;
use JMS\Serializer\JsonSerializationVisitor;
use Symfony\Component\Form\FormView;

/**
 * Serializes form views as {vars, children} with the JMS Serializer (see FormViewConverter).
 *
 * The form_data: false attribute of the context serializes no data (FormViewConverter::DATA_ATTRIBUTE).
 */
class FormViewHandler implements SubscribingHandlerInterface
{
    public const string DATA_ATTRIBUTE = FormViewConverter::DATA_ATTRIBUTE;

    public function __construct(
        private readonly FormViewConverter $converter = new FormViewConverter(),
    ) {
    }

    /**
     * @return list<array<string, int|string>>
     */
    public static function getSubscribingMethods(): array
    {
        return [
            [
                'direction' => GraphNavigator::DIRECTION_SERIALIZATION,
                'format' => 'json',
                'type' => FormView::class,
                'method' => 'serializeFormView',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $type
     *
     * @return array{vars: mixed, children: mixed}
     */
    public function serializeFormView(JsonSerializationVisitor $visitor, FormView $view, array $type, Context $context): array
    {
        $withData = !$context->hasAttribute(self::DATA_ATTRIBUTE) || false !== $context->getAttribute(self::DATA_ATTRIBUTE);
        $converted = $this->converter->convert($view, $withData);

        return [
            'vars' => $visitor->visitArray($converted['vars'], ['name' => 'array', 'params' => []]),
            'children' => $visitor->visitArray($converted['children'], ['name' => 'array', 'params' => [['name' => 'string'], ['name' => FormView::class]]]),
        ];
    }
}
