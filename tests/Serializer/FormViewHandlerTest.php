<?php

namespace Padam87\SymfonyFormVueBundle\Tests\Serializer;

use JMS\Serializer\Handler\HandlerRegistryInterface;
use JMS\Serializer\SerializationContext;
use JMS\Serializer\SerializerBuilder;
use Padam87\SymfonyFormVueBundle\Serializer\FormViewHandler;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;

class FormViewHandlerTest extends TestCase
{
    private function serialize(FormInterface $form, FormViewHandler $handler = new FormViewHandler()): array
    {
        $serializer = SerializerBuilder::create()
            ->addDefaultHandlers()
            ->configureHandlers(function (HandlerRegistryInterface $registry) use ($handler): void {
                $registry->registerSubscribingHandler($handler);
            })
            ->build();

        return $serializer->toArray($form->createView(), SerializationContext::create()->setSerializeNull(true));
    }

    private function form(): FormInterface
    {
        return Forms::createFormFactory()->createNamedBuilder('form', FormType::class, ['name' => 'Bob'])
            ->add('name', TextType::class)
            ->add('kind', ChoiceType::class, ['choices' => ['Group' => ['x' => 'x'], 'z' => 'z', 'y' => 'y']])
            ->add('items', CollectionType::class, ['entry_type' => TextType::class, 'allow_add' => true])
            ->getForm();
    }

    public function testVarsAndChildren(): void
    {
        $data = $this->serialize($this->form());

        $this->assertSame(['name', 'kind', 'items'], array_keys($data['children']));
        $this->assertSame('form[name]', $data['children']['name']['vars']['full_name']);
        $this->assertSame('Bob', $data['children']['name']['vars']['value']);
        $this->assertSame(['vars', 'children'], array_keys($data['children']['items']['vars']['prototype']));
    }

    public function testExcludedVars(): void
    {
        $data = $this->serialize($this->form());

        $this->assertArrayNotHasKey('form', $data['vars']);
        $this->assertArrayNotHasKey('cache_key', $data['vars']);
        $this->assertArrayHasKey('block_prefixes', $data['vars']);

        $data = $this->serialize($this->form(), new FormViewHandler(['block_prefixes']));

        $this->assertArrayNotHasKey('block_prefixes', $data['vars']);
    }

    public function testChoicesAreOrderedLists(): void
    {
        $choices = $this->serialize($this->form())['children']['kind']['vars']['choices'];

        $this->assertTrue(array_is_list($choices));
        $this->assertSame('Group', $choices[0]['label']);
        $this->assertSame([['value' => 'x', 'label' => 'x', 'attr' => [], 'label_translation_parameters' => []]], $choices[0]['choices']);
        $this->assertSame(['z', 'y'], [$choices[1]['value'], $choices[2]['value']]);
    }

    public function testKeyedChoices(): void
    {
        $choices = $this->serialize($this->form(), new FormViewHandler(choicesAsList: false))['children']['kind']['vars']['choices'];

        $this->assertArrayHasKey('Group', $choices);
    }

    public function testOwnErrorsOnly(): void
    {
        $form = $this->form();
        $form->addError(new FormError('Global'));
        $form->get('name')->addError(new FormError('Too short'));

        $data = $this->serialize($form);

        $this->assertSame(['errors' => ['Global']], $data['vars']['errors']);
        $this->assertSame(['errors' => ['Too short']], $data['children']['name']['vars']['errors']);
        $this->assertSame(['errors' => []], $data['children']['kind']['vars']['errors']);
    }
}
