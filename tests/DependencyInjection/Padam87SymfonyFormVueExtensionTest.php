<?php

namespace Padam87\SymfonyFormVueBundle\Tests\DependencyInjection;

use Padam87\SymfonyFormVueBundle\DependencyInjection\Padam87SymfonyFormVueExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class Padam87SymfonyFormVueExtensionTest extends TestCase
{
    private function load(array $config = []): ContainerBuilder
    {
        $container = new ContainerBuilder();
        (new Padam87SymfonyFormVueExtension())->load([$config], $container);

        return $container;
    }

    public function testDefaults(): void
    {
        $container = $this->load();

        $handler = $container->getDefinition('padam87_symfony_form_vue.serializer.form_view_handler');
        $this->assertTrue($handler->hasTag('jms_serializer.subscribing_handler'));
        $this->assertSame(['form', 'cache_key'], $handler->getArgument('$excludedVars'));
        $this->assertTrue($handler->getArgument('$choicesAsList'));
        $this->assertFalse($handler->getArgument('$compoundData'));

        $this->assertTrue($container->hasDefinition('padam87_symfony_form_vue.form.label_format_extension'));
        $this->assertTrue($container->getDefinition('padam87_symfony_form_vue.form.vue_component_extension')->hasTag('form.type_extension'));
        $this->assertFalse($container->hasDefinition('padam87_symfony_form_vue.translation.form_view_extractor'));
    }

    public function testConfig(): void
    {
        $container = $this->load([
            'excluded_vars' => ['form'],
            'choices_as_list' => false,
            'compound_data' => true,
            'resolve_labels' => false,
            'translation_extractor' => ['excluded_types' => ['App\Form\FooType']],
        ]);

        $handler = $container->getDefinition('padam87_symfony_form_vue.serializer.form_view_handler');
        $this->assertSame(['form'], $handler->getArgument('$excludedVars'));
        $this->assertFalse($handler->getArgument('$choicesAsList'));
        $this->assertTrue($handler->getArgument('$compoundData'));
        $this->assertFalse($container->hasDefinition('padam87_symfony_form_vue.form.label_format_extension'));

        $extractor = $container->getDefinition('padam87_symfony_form_vue.translation.form_view_extractor');
        $this->assertTrue($extractor->hasTag('translation.extractor'));
        $this->assertSame(['App\Form\FooType'], $extractor->getArgument(2));
    }
}
