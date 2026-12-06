<?php

declare(strict_types=1);

namespace Padam87\SymfonyFormVueBundle\Serializer;

use Symfony\Component\Form\FormView;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Normalizes form views as {vars, children} with the Symfony Serializer (see FormViewConverter).
 *
 * The form_data: false context key normalizes no data (FormViewConverter::DATA_ATTRIBUTE).
 */
class FormViewNormalizer implements NormalizerInterface, NormalizerAwareInterface
{
    use NormalizerAwareTrait;

    public function __construct(
        private readonly FormViewConverter $converter = new FormViewConverter(),
    ) {
    }

    /**
     * @return array{vars: mixed, children: mixed}
     */
    public function normalize(mixed $data, ?string $format = null, array $context = []): array
    {
        $converted = $this->converter->convert($data, false !== ($context[FormViewConverter::DATA_ATTRIBUTE] ?? true));

        return [
            'vars' => $this->normalizer->normalize($converted['vars'], $format, $context),
            'children' => $this->normalizer->normalize($converted['children'], $format, $context),
        ];
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof FormView;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [FormView::class => true];
    }
}
