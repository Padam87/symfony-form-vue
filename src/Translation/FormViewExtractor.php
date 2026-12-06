<?php

declare(strict_types=1);

namespace Padam87\SymfonyFormVueBundle\Translation;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\Form\ChoiceList\View\ChoiceGroupView;
use Symfony\Component\Form\ChoiceList\View\ChoiceView;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\Translation\Extractor\ExtractorInterface;
use Symfony\Component\Translation\MessageCatalogue;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * Extracts the labels, helps, placeholders and choice labels of the form types (translation:extract):
 * the forms rendered by Vue are not in the twig templates.
 *
 * Every form type (form.type tagged service) is created with the default options, types that can not be created
 * (eg. required options) are skipped: they are logged (notice, shown by translation:extract -v), exclude them or
 * extract their texts otherwise. Translatable texts (TranslatableMessage) are extracted in their own domains.
 */
class FormViewExtractor implements ExtractorInterface
{
    private bool $extracted = false;

    private string $prefix = '';

    private readonly LoggerInterface $logger;

    /**
     * @param iterable<FormTypeInterface> $types
     * @param string[] $excludedTypes class names of the types not extracted (nor their subclasses)
     */
    public function __construct(
        private readonly iterable $types,
        private readonly FormFactoryInterface $factory,
        private readonly array $excludedTypes = [],
        ?LoggerInterface $logger = null,
    ) {
        $this->logger = $logger ?? new NullLogger();
    }

    public function extract(string|iterable $resource, MessageCatalogue $catalogue): void
    {
        // the forms are not in the resources (directories), extracted once
        if ($this->extracted) {
            return;
        }

        $this->extracted = true;

        foreach ($this->types as $type) {
            foreach ($this->excludedTypes as $excluded) {
                if ($type instanceof $excluded) {
                    continue 2;
                }
            }

            if (!($view = $this->createView($type)) instanceof FormView) {
                continue;
            }

            foreach ($this->extractView($view) as [$id, $translation, $domain]) {
                if (!$catalogue->has($id, $domain)) {
                    $catalogue->set($id, $this->prefix.$translation, $domain);
                }
            }
        }
    }

    private function createView(FormTypeInterface $type): ?FormView
    {
        $error = null;

        // without the csrf extension (csrf disabled) the option does not exist
        foreach ([['csrf_protection' => false], []] as $options) {
            try {
                return $this->factory->create($type::class, null, $options)->createView();
            } catch (\Throwable $e) {
                // the error without the csrf option is about the option, the first one is the reason
                $error ??= $e;
            }
        }

        $this->logger->notice('The texts of the form type "{type}" are not extracted, it can not be created with the default options: {error}', [
            'type' => $type::class,
            'error' => $error->getMessage(),
        ]);

        return null;
    }

    public function setPrefix(string $prefix): void
    {
        $this->prefix = $prefix;
    }

    /**
     * @return iterable<array{string, string, string}> id, translation, domain
     */
    protected function extractView(FormView $view, string $parentDomain = 'messages'): iterable
    {
        foreach ($view->children as $field) {
            $vars = $field->vars;

            if (($vars['name'] ?? null) === '_token') {
                continue;
            }

            $domain = $vars['translation_domain'] ?? $parentDomain;

            foreach ([$vars['label'] ?? null, $vars['help'] ?? null, $vars['attr']['placeholder'] ?? null, $vars['placeholder'] ?? null] as $text) {
                yield from $this->translatable($text);
            }

            if ($domain !== false) {
                foreach ([$vars['help'] ?? null, $vars['attr']['placeholder'] ?? null, \is_string($vars['placeholder'] ?? null) ? $vars['placeholder'] : null] as $text) {
                    if (\is_string($text) && $text !== '') {
                        yield [$text, $text, $domain];
                    }
                }

                if (null !== $label = $this->label($vars)) {
                    yield [$label, is_numeric($vars['name']) ? $label : (string) $vars['name'], $domain];
                }
            }

            if (\array_key_exists('choices', $vars)) {
                $choiceDomain = $vars['choice_translation_domain'] ?? $domain;

                if ($choiceDomain !== false && \is_string($choiceDomain)) {
                    yield from $this->extractChoices($vars['choices'], $choiceDomain);
                }

                // the children of an expanded choice are its choices
                continue;
            }

            if (\is_string($domain)) {
                yield from $this->extractView($field, $domain);
            }
        }
    }

    /**
     * @param array<ChoiceView|ChoiceGroupView> $choices
     *
     * @return iterable<array{string, string, string}>
     */
    private function extractChoices(array $choices, string $domain): iterable
    {
        foreach ($choices as $choice) {
            if ($choice instanceof ChoiceGroupView) {
                yield [$choice->label, $choice->label, $domain];
                yield from $this->extractChoices($choice->choices, $domain);
            } elseif (\is_string($choice->label) && $choice->label !== '') {
                yield [$choice->label, $choice->label, $domain];
            } else {
                yield from $this->translatable($choice->label);
            }
        }
    }

    /**
     * A TranslatableMessage, in its own domain (other translatables, eg. enums, are not messages).
     *
     * @return iterable<array{string, string, string}>
     */
    private function translatable(mixed $text): iterable
    {
        if ($text instanceof TranslatableMessage && $text->getMessage() !== '') {
            yield [$text->getMessage(), $text->getMessage(), $text->getDomain() ?? 'messages'];
        }
    }

    /**
     * The label, or the resolved label format (see LabelFormatExtension).
     */
    /**
     * @param array<string, mixed> $vars
     */
    private function label(array $vars): ?string
    {
        $label = $vars['label'] ?? null;

        if ($label === false) {
            return null;
        }

        if ($label === null) {
            if (null === $format = $vars['label_format'] ?? null) {
                return null;
            }

            $label = strtr((string) $format, [
                '%name%' => (string) $vars['name'],
                '%id%' => $vars['id'],
            ]);
        }

        return \is_string($label) && $label !== '' ? $label : null;
    }
}
