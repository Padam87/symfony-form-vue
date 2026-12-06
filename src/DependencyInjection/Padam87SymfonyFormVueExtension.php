<?php

declare(strict_types=1);

namespace Padam87\SymfonyFormVueBundle\DependencyInjection;

use JMS\SerializerBundle\JMSSerializerBundle;
use Padam87\SymfonyFormVueBundle\Translation\FormViewExtractor;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Translation\Extractor\ExtractorInterface;

class Padam87SymfonyFormVueExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $config = $this->processConfiguration(new Configuration(), $configs);

        $loader = new PhpFileLoader($container, new FileLocator(\dirname(__DIR__, 2).'/config'));
        $loader->load('services.php');

        $container->getDefinition('padam87_symfony_form_vue.serializer.form_view_converter')
            ->setArgument('$excludedVars', $config['excluded_vars'])
            ->setArgument('$choicesAsList', $config['choices_as_list'])
            ->setArgument('$compoundData', $config['compound_data'])
            ->setArgument('$serverSideTranslation', $config['server_side_translation']);

        $serializer = $config['serializer'];

        if ('auto' === $serializer) {
            $bundles = $container->hasParameter('kernel.bundles') ? $container->getParameter('kernel.bundles') : [];
            $serializer = \in_array(JMSSerializerBundle::class, $bundles, true) ? 'jms' : 'symfony';
        }

        $container->getDefinition('padam87_symfony_form_vue.http.form_responder')
            ->setArgument('$serializer', new Reference('jms' === $serializer ? 'jms_serializer' : 'serializer'));

        if ($config['translation_extractor']['enabled']) {
            if (!interface_exists(ExtractorInterface::class)) {
                throw new LogicException('The translation extractor needs symfony/translation (composer require symfony/translation).');
            }

            $container->register('padam87_symfony_form_vue.translation.form_view_extractor', FormViewExtractor::class)
                ->setArguments([
                    new TaggedIteratorArgument('form.type'),
                    new Reference('form.factory'),
                    $config['translation_extractor']['excluded_types'],
                    new Reference('logger', ContainerInterface::NULL_ON_INVALID_REFERENCE),
                ])
                ->addTag('monolog.logger', ['channel' => 'translation'])
                ->addTag('translation.extractor', ['alias' => 'symfony_form_vue']);
        }

        if (!$config['resolve_labels']) {
            $container->removeDefinition('padam87_symfony_form_vue.form.label_format_extension');
        }
    }
}
