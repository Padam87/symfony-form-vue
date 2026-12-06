<?php

declare(strict_types=1);

namespace Padam87\SymfonyFormVueBundle\Tests\Serializer;

use JMS\Serializer\Handler\HandlerRegistryInterface;
use JMS\Serializer\SerializationContext;
use JMS\Serializer\SerializerBuilder;
use Padam87\SymfonyFormVueBundle\Serializer\FormViewConverter;
use Padam87\SymfonyFormVueBundle\Serializer\FormViewHandler;
use Padam87\SymfonyFormVueBundle\Serializer\FormViewNormalizer;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormView;
use Symfony\Component\Form\Forms;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Serializer;

class FormViewNormalizerTest extends TestCase
{
    private function view(): FormView
    {
        $data = ['name' => 'Bob', 'tags' => ['a'], 'kind' => 'y', 'at' => new \DateTimeImmutable('2026-01-02 03:04:05', new \DateTimeZone('UTC'))];

        $form = Forms::createFormFactory()->createNamedBuilder('form', FormType::class, $data)
            ->add('name', TextType::class)
            ->add('tags', CollectionType::class, ['entry_type' => TextType::class, 'allow_add' => true])
            ->add('kind', ChoiceType::class, ['choices' => ['Group' => ['x' => 'x'], 'y' => 'y'], 'expanded' => true])
            ->add('at', DateTimeType::class, ['input' => 'datetime_immutable', 'widget' => 'single_text', 'model_timezone' => 'UTC', 'view_timezone' => 'UTC'])
            ->getForm();
        $form->get('name')->addError(new FormError('Too short'));

        return $form->createView();
    }

    /**
     * @param array<string, mixed> $attributes
     *
     * @return array<string, mixed>
     */
    private function jms(FormView $view, array $attributes = []): array
    {
        $serializer = SerializerBuilder::create()
            ->addDefaultHandlers()
            ->configureHandlers(fn (HandlerRegistryInterface $registry) => $registry->registerSubscribingHandler(new FormViewHandler()))
            ->build();
        $context = SerializationContext::create()->setSerializeNull(true);

        foreach ($attributes as $name => $value) {
            $context->setAttribute($name, $value);
        }

        return json_decode($serializer->serialize($view, 'json', $context), true);
    }

    /**
     * @param array<string, mixed> $context
     *
     * @return array<string, mixed>
     */
    private function symfony(FormView $view, array $context = []): array
    {
        $serializer = new Serializer([new FormViewNormalizer(new FormViewConverter()), new DateTimeNormalizer(), new ObjectNormalizer()], [new JsonEncoder()]);

        return json_decode($serializer->serialize($view, 'json', $context), true);
    }

    public function testSameAsJms(): void
    {
        $data = $this->symfony($this->view());

        $this->assertSame($this->jms($this->view()), $data);
        $this->assertSame(['errors' => ['Too short']], $data['children']['name']['vars']['errors']);
        $this->assertSame('2026-01-02T03:04:05+00:00', $data['children']['at']['vars']['data']);
        $this->assertSame(['vars', 'children'], array_keys($data['children']['tags']['vars']['prototype']));
    }

    public function testWithoutData(): void
    {
        $data = $this->symfony($this->view(), [FormViewConverter::DATA_ATTRIBUTE => false]);

        $this->assertSame($this->jms($this->view(), [FormViewHandler::DATA_ATTRIBUTE => false]), $data);
        $this->assertArrayNotHasKey('value', $data['children']['name']['vars']);
    }
}
