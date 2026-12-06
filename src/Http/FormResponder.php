<?php

declare(strict_types=1);

namespace Padam87\SymfonyFormVueBundle\Http;

use JMS\Serializer\SerializationContext;
use JMS\Serializer\SerializerInterface as JmsSerializerInterface;
use Padam87\SymfonyFormVueBundle\Serializer\FormViewConverter;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Serializer\SerializerInterface;

/**
 * The json response of a form for the Vue components:
 *
 *   if ($responder->wantsJson($request)) {
 *       return $responder->respond($form, ['title' => 'Edit']);
 *   }
 *
 * The body is {form, ...extra}, the status is 422 for a submitted, invalid form (200 otherwise). The response varies
 * by Accept: the same url serves the html page, a browser must not reuse one for the other.
 */
class FormResponder
{
    public function __construct(
        private readonly JmsSerializerInterface|SerializerInterface $serializer,
    ) {
    }

    /**
     * The request asks for json (Accept, or the _format of the route), eg. the requests of the Vue app.
     */
    public function wantsJson(Request $request): bool
    {
        return 'json' === $request->getPreferredFormat();
    }

    /**
     * @param array<string, mixed> $extra more keys of the body, serialized with the form
     * @param array<string, string|string[]> $headers
     * @param bool $data false: no data of the form (see FormViewConverter), eg. the model is in the app already
     */
    public function respond(FormInterface|FormView $form, array $extra = [], ?int $status = null, array $headers = [], bool $data = true): JsonResponse
    {
        $view = $form instanceof FormInterface ? $form->createView() : $form;
        $status ??= ($view->vars['submitted'] ?? false) && !($view->vars['valid'] ?? true)
            ? Response::HTTP_UNPROCESSABLE_ENTITY
            : Response::HTTP_OK;

        $response = new JsonResponse($this->serialize(['form' => $view] + $extra, $data), $status, $headers, true);
        $response->setVary('Accept', false);

        return $response;
    }

    /**
     * @param array<string, mixed> $body
     */
    private function serialize(array $body, bool $data): string
    {
        if ($this->serializer instanceof JmsSerializerInterface) {
            $context = SerializationContext::create()
                ->setSerializeNull(true)
                ->setAttribute(FormViewConverter::DATA_ATTRIBUTE, $data);

            return $this->serializer->serialize($body, 'json', $context);
        }

        return $this->serializer->serialize($body, 'json', [FormViewConverter::DATA_ATTRIBUTE => $data]);
    }
}
