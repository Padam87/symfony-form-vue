<?php

declare(strict_types=1);

namespace Padam87\SymfonyFormVueBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('padam87_symfony_form_vue');

        $treeBuilder->getRootNode()
            ->children()
                ->arrayNode('excluded_vars')
                    ->info('Form view vars not serialized (not used by the Vue components).')
                    ->scalarPrototype()->end()
                    ->defaultValue(['form', 'cache_key'])
                ->end()
                ->booleanNode('choices_as_list')
                    ->info('Serialize the choices as lists (keyed objects are reordered by javascript: integer keys first).')
                    ->defaultTrue()
                ->end()
                ->booleanNode('compound_data')
                    ->info('Serialize the data and value of compound forms with children (the whole data, eg. an entity graph; the Vue components build the model from the children).')
                    ->defaultFalse()
                ->end()
                ->booleanNode('server_side_translation')
                    ->info('Translate the labels, helps, placeholders and choices on the server (in their translation domains, like the form theme), the Vue components do not translate them. Needs the translator.')
                    ->defaultFalse()
                ->end()
                ->enumNode('serializer')
                    ->info('The serializer of the FormResponder: jms, symfony, or auto (jms when JMSSerializerBundle is enabled).')
                    ->values(['auto', 'jms', 'symfony'])
                    ->defaultValue('auto')
                ->end()
                ->booleanNode('resolve_labels')
                    ->info('Resolve the labels of the fields without a label: their label_format or humanized name (done by the form theme in twig).')
                    ->defaultTrue()
                ->end()
                ->arrayNode('translation_extractor')
                    ->info('Extract the labels of the form types (translation:extract), needs symfony/translation.')
                    ->canBeEnabled()
                    ->children()
                        ->arrayNode('excluded_types')
                            ->info('Form types (class names) not extracted, eg. types that can not be created without data.')
                            ->scalarPrototype()->end()
                        ->end()
                    ->end()
                ->end()
            ->end()
        ;

        return $treeBuilder;
    }
}
