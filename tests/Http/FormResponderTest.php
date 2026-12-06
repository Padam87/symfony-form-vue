<?php

declare(strict_types=1);

namespace Padam87\SymfonyFormVueBundle\Tests\Http;

use Symfony\Component\Form\FormError;
use JMS\Serializer\Handler\HandlerRegistryInterface;
use JMS\Serializer\SerializerBuilder;
use Padam87\SymfonyFormVueBundle\Http\FormResponder;
use Padam87\SymfonyFormVueBundle\Serializer\FormViewConverter;
use Padam87\SymfonyFormVueBundle\Serializer\FormViewHandler;
use Padam87\SymfonyFormVueBundle\Serializer\FormViewNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Serializer;

class FormResponderTest extends TestCase
{
    /**
     * @return array<string, array{FormResponder}>
     */
    public static function responders(): array
    {
        $jms = SerializerBuilder::create()
            ->addDefaultHandlers()
            ->configureHandlers(fn (HandlerRegistryInterface $registry) => $registry->registerSubscribingHandler(new FormViewHandler()))
            ->build();

        return [
            'jms' => [new FormResponder($jms)],
            'symfony' => [new FormResponder(new Serializer([new FormViewNormalizer(new FormViewConverter()), new ObjectNormalizer()], [new JsonEncoder()]))],
        ];
    }

    private function form(): FormInterface
    {
        return Forms::createFormFactory()->createNamedBuilder('form', FormType::class, ['name' => 'Bob'])
            ->add('name', TextType::class)
            ->getForm();
    }

    /**
     * @dataProvider responders
     */
    #[DataProvider('responders')]
    public function testRespond(FormResponder $responder): void
    {
        $response = $responder->respond($this->form(), ['title' => 'Edit']);
        $body = json_decode($response->getContent(), true);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(['Accept'], $response->getVary());
        $this->assertSame(['form', 'title'], array_keys($body));
        $this->assertSame('Edit', $body['title']);
        $this->assertSame('Bob', $body['form']['children']['name']['vars']['value']);
        // nulls are serialized
        $this->assertArrayHasKey('help', $body['form']['children']['name']['vars']);
        $this->assertNull($body['form']['children']['name']['vars']['help']);
    }

    /**
     * @dataProvider responders
     */
    #[DataProvider('responders')]
    public function testInvalid(FormResponder $responder): void
    {
        $form = $this->form();
        $form->submit(['name' => 'Alice']);
        $form->get('name')->addError(new FormError('Wrong'));

        $this->assertSame(422, $responder->respond($form)->getStatusCode());
        $this->assertSame(201, $responder->respond($form, status: 201)->getStatusCode());

        $valid = $this->form();
        $valid->submit(['name' => 'Alice']);
        $this->assertSame(200, $responder->respond($valid)->getStatusCode());
    }

    /**
     * @dataProvider responders
     */
    #[DataProvider('responders')]
    public function testWithoutData(FormResponder $responder): void
    {
        $body = json_decode($responder->respond($this->form(), data: false)->getContent(), true);

        $this->assertArrayNotHasKey('value', $body['form']['children']['name']['vars']);
    }

    public function testWantsJson(): void
    {
        $responder = self::responders()['jms'][0];

        $this->assertTrue($responder->wantsJson(new Request(server: ['HTTP_ACCEPT' => 'application/json, text/plain, */*'])));
        $this->assertFalse($responder->wantsJson(new Request(server: ['HTTP_ACCEPT' => 'text/html,application/xhtml+xml,*/*;q=0.8'])));
        $this->assertFalse($responder->wantsJson(new Request()));
    }
}
