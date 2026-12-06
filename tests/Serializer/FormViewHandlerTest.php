<?php

declare(strict_types=1);

namespace Padam87\SymfonyFormVueBundle\Tests\Serializer;

use JMS\Serializer\Handler\HandlerRegistryInterface;
use JMS\Serializer\SerializationContext;
use JMS\Serializer\SerializerBuilder;
use Padam87\SymfonyFormVueBundle\Serializer\FormViewConverter;
use Padam87\SymfonyFormVueBundle\Serializer\FormViewHandler;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\Form\FormView;

class FormViewHandlerTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function serialize(FormInterface|FormView $form, FormViewHandler $handler = new FormViewHandler(), ?SerializationContext $context = null): array
    {
        $serializer = SerializerBuilder::create()
            ->addDefaultHandlers()
            ->configureHandlers(function (HandlerRegistryInterface $registry) use ($handler): void {
                $registry->registerSubscribingHandler($handler);
            })
            ->build();

        return $serializer->toArray($form instanceof FormView ? $form : $form->createView(), ($context ?? SerializationContext::create())->setSerializeNull(true));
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

        $data = $this->serialize($this->form(), new FormViewHandler(new FormViewConverter(['block_prefixes'])));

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
        $choices = $this->serialize($this->form(), new FormViewHandler(new FormViewConverter(choicesAsList: false)))['children']['kind']['vars']['choices'];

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

    private function compoundForm(): FormInterface
    {
        $data = ['name' => 'Bob', 'secret' => 'hidden', 'tags' => ['a'], 'kinds' => ['x'], 'at' => new \DateTime('2026-01-02 03:04:05')];

        return Forms::createFormFactory()->createNamedBuilder('form', FormType::class, $data)
            ->add('name', TextType::class)
            ->add('tags', CollectionType::class, ['entry_type' => TextType::class])
            ->add('kinds', ChoiceType::class, ['choices' => ['x' => 'x', 'y' => 'y'], 'multiple' => true, 'expanded' => true])
            ->add('at', DateTimeType::class, ['input' => 'datetime', 'date_widget' => 'single_text', 'time_widget' => 'single_text'])
            ->add('agree', CheckboxType::class, ['mapped' => false, 'data' => true])
            ->getForm();
    }

    public function testCompoundDataIsNotSerialized(): void
    {
        $data = $this->serialize($this->compoundForm());

        // the root form and the collection: the model is built from the children
        $this->assertArrayNotHasKey('data', $data['vars']);
        $this->assertArrayNotHasKey('value', $data['vars']);
        $this->assertArrayNotHasKey('data', $data['children']['tags']['vars']);
        $this->assertArrayNotHasKey('value', $data['children']['tags']['vars']);

        // fields and expanded choices keep them
        $this->assertSame('Bob', $data['children']['name']['vars']['value']);
        $this->assertSame('a', $data['children']['tags']['children'][0]['vars']['data']);
        $this->assertSame(['x'], $data['children']['kinds']['vars']['value']);
        // date times too: the model is built from the date and the time
        $this->assertArrayNotHasKey('data', $data['children']['at']['vars']);
        $this->assertSame('2026-01-02', $data['children']['at']['children']['date']['vars']['value']);
    }

    public function testCompoundDataOfEmptyAndCustomForms(): void
    {
        $empty = Forms::createFormFactory()->createNamed('tags', CollectionType::class, []);
        $this->assertSame([], $this->serialize($empty)['vars']['data']);

        $view = $this->compoundForm()->createView();
        $view->vars['vue_component'] = 'MyWidget';
        $this->assertArrayHasKey('data', $this->serialize($view)['vars']);

        $view = $this->compoundForm()->createView();
        $view['tags']->vars['vue_data'] = true;
        $data = $this->serialize($view);
        $this->assertSame(['a'], $data['children']['tags']['vars']['data']);
        $this->assertArrayNotHasKey('vue_data', $data['children']['tags']['vars']);
        $this->assertArrayNotHasKey('data', $data['vars']);
    }

    public function testCompoundData(): void
    {
        $data = $this->serialize($this->compoundForm(), new FormViewHandler(new FormViewConverter(compoundData: true)));

        $this->assertSame('hidden', $data['vars']['data']['secret']);
    }

    /**
     * @param array<string, mixed> $view
     */
    private function assertNoData(array $view): void
    {
        $this->assertArrayNotHasKey('data', $view['vars']);

        foreach ($view['children'] as $name => $child) {
            $this->assertArrayNotHasKey('data', $child['vars'], (string) $name);
            $this->assertNoData($child);
        }
    }

    public function testWithoutDataContextAttribute(): void
    {
        $context = SerializationContext::create()->setAttribute(FormViewHandler::DATA_ATTRIBUTE, false);
        $data = $this->serialize($this->compoundForm(), context: $context);

        $this->assertNoData($data);
        $this->assertArrayNotHasKey('value', $data['children']['name']['vars']);
        $this->assertArrayNotHasKey('value', $data['children']['kinds']['vars']);
        $this->assertArrayNotHasKey('value', $data['children']['at']['vars']);
        // the submitted values of checkboxes and radios
        $this->assertSame('1', $data['children']['agree']['vars']['value']);
        $this->assertSame('x', $data['children']['kinds']['children'][0]['vars']['value']);
    }

    public function testWithoutDataOption(): void
    {
        $view = $this->compoundForm()->createView();
        $view['tags']->vars['vue_data'] = false;
        $data = $this->serialize($view);

        $this->assertNoData($data['children']['tags']);
        $this->assertArrayNotHasKey('value', $data['children']['tags']['children'][0]['vars']);
        $this->assertArrayNotHasKey('vue_data', $data['children']['tags']['vars']);
        $this->assertSame('Bob', $data['children']['name']['vars']['value']);
    }
}
