<?php

declare(strict_types=1);

namespace Padam87\SymfonyFormVueBundle\Tests\DependencyInjection;

use JMS\SerializerBundle\JMSSerializerBundle;
use Padam87\SymfonyFormVueBundle\DependencyInjection\Padam87SymfonyFormVueExtension;
use Padam87\SymfonyFormVueBundle\Http\FormResponder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class Padam87SymfonyFormVueExtensionTest extends TestCase
{
    /**
     * @param array<string, mixed> $config
     * @param array<string, class-string> $bundles
     */
    private function load(array $config = [], array $bundles = []): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles', $bundles);
        new Padam87SymfonyFormVueExtension()->load([$config], $container);

        return $container;
    }

    public function testDefaults(): void
    {
        $container = $this->load();

        $this->assertTrue($container->getDefinition('padam87_symfony_form_vue.serializer.form_view_handler')->hasTag('jms_serializer.subscribing_handler'));
        $this->assertTrue($container->getDefinition('padam87_symfony_form_vue.serializer.form_view_normalizer')->hasTag('serializer.normalizer'));

        $converter = $container->getDefinition('padam87_symfony_form_vue.serializer.form_view_converter');
        $this->assertSame(['form', 'cache_key'], $converter->getArgument('$excludedVars'));
        $this->assertTrue($converter->getArgument('$choicesAsList'));
        $this->assertFalse($converter->getArgument('$compoundData'));
        $this->assertFalse($converter->getArgument('$serverSideTranslation'));
        $this->assertSame('translator', (string) $converter->getArgument('$translator'));

        // without JMSSerializerBundle the responder uses the Symfony Serializer
        $this->assertSame('serializer', (string) $container->getDefinition('padam87_symfony_form_vue.http.form_responder')->getArgument('$serializer'));
        $this->assertTrue($container->hasAlias(FormResponder::class));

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
            'server_side_translation' => true,
            'serializer' => 'symfony',
            'resolve_labels' => false,
            'translation_extractor' => ['excluded_types' => ['App\Form\FooType']],
        ]);

        $converter = $container->getDefinition('padam87_symfony_form_vue.serializer.form_view_converter');
        $this->assertSame(['form'], $converter->getArgument('$excludedVars'));
        $this->assertFalse($converter->getArgument('$choicesAsList'));
        $this->assertTrue($converter->getArgument('$compoundData'));
        $this->assertTrue($converter->getArgument('$serverSideTranslation'));
        $this->assertSame('serializer', (string) $container->getDefinition('padam87_symfony_form_vue.http.form_responder')->getArgument('$serializer'));
        $this->assertFalse($container->hasDefinition('padam87_symfony_form_vue.form.label_format_extension'));

        $extractor = $container->getDefinition('padam87_symfony_form_vue.translation.form_view_extractor');
        $this->assertTrue($extractor->hasTag('translation.extractor'));
        $this->assertSame(['App\Form\FooType'], $extractor->getArgument(2));
        $this->assertSame('logger', (string) $extractor->getArgument(3));
    }

    public function testJmsResponder(): void
    {
        $container = $this->load([], ['JMSSerializerBundle' => JMSSerializerBundle::class]);

        $this->assertSame('jms_serializer', (string) $container->getDefinition('padam87_symfony_form_vue.http.form_responder')->getArgument('$serializer'));
    }
}
