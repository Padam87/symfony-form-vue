<?php

declare(strict_types=1);

namespace Padam87\SymfonyFormVueBundle\Tests\Serializer;

use Padam87\SymfonyFormVueBundle\Serializer\FormViewConverter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormView;
use Symfony\Component\Form\Forms;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Component\Translation\Translator;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class FormViewConverterTest extends TestCase
{
    private function view(): FormView
    {
        return Forms::createFormFactory()->createNamedBuilder('form', FormType::class, null, ['translation_domain' => 'forms'])
            ->add('name', TextType::class, ['label' => 'label.name', 'help' => 'help.name', 'attr' => ['placeholder' => 'ph.name', 'title' => 'title.name']])
            ->add('note', TextType::class, ['label' => new TranslatableMessage('label.note', ['%n%' => 1], 'notes'), 'help' => Status::Open])
            ->add('raw', TextType::class, ['label' => 'raw', 'translation_domain' => false])
            ->add('kind', ChoiceType::class, [
                'label' => 'label.kind',
                'placeholder' => 'choose',
                'required' => false,
                'choices' => ['group' => ['choice.x' => 'x'], 'choice.y' => 'y'],
                'choice_translation_domain' => 'choices',
            ])
            ->add('status', ChoiceType::class, ['choices' => [Status::Open], 'choice_label' => fn (Status $status): Status => $status, 'choice_value' => fn (?Status $status) => $status?->name])
            ->getForm()
            ->createView();
    }

    private function translator(): Translator
    {
        $translator = new Translator('en');
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['label.name' => 'Name', 'help.name' => 'Your name', 'ph.name' => 'John', 'title.name' => 'The name', 'label.kind' => 'Kind', 'choose' => 'Choose'], 'en', 'forms');
        $translator->addResource('array', ['group' => 'Group', 'choice.x' => 'X', 'choice.y' => 'Y'], 'en', 'choices');
        $translator->addResource('array', ['label.note' => 'Note %n%'], 'en', 'notes');
        $translator->addResource('array', ['raw' => 'Translated raw'], 'en', 'messages');

        return $translator;
    }

    public function testTranslatables(): void
    {
        $converter = new FormViewConverter(translator: $this->translator());
        $view = $this->view();

        // a TranslatableMessage is translated by the Vue components, in its own domain
        $this->assertSame(['message' => 'label.note', 'parameters' => ['%n%' => 1], 'domain' => 'notes'], $converter->convert($view['note'])['vars']['label']);
        // other translatables are translated here
        $this->assertSame(['message' => 'status.open', 'parameters' => [], 'domain' => false], $converter->convert($view['note'])['vars']['help']);
        $this->assertSame(['message' => 'status.open', 'parameters' => [], 'domain' => false], $converter->convert($view['status'])['vars']['choices'][0]['label']);
        // strings are kept, the domains too
        $name = $converter->convert($view['name'])['vars'];
        $this->assertSame('label.name', $name['label']);
        $this->assertSame('forms', $name['translation_domain']);
    }

    public function testTranslatablesWithoutTranslator(): void
    {
        $this->assertSame(['message' => null, 'parameters' => [], 'domain' => false], new FormViewConverter()->convert($this->view()['note'])['vars']['help']);
    }

    public function testServerSideTranslation(): void
    {
        $converter = new FormViewConverter(translator: $this->translator(), serverSideTranslation: true);
        $view = $this->view();

        $name = $converter->convert($view['name'])['vars'];
        $this->assertSame(['Name', 'Your name', 'John', 'The name', false], [$name['label'], $name['help'], $name['attr']['placeholder'], $name['attr']['title'], $name['translation_domain']]);

        $note = $converter->convert($view['note'])['vars'];
        $this->assertSame(['Note 1', 'status.open'], [$note['label'], $note['help']]);

        // translation_domain false: not translated
        $this->assertSame('raw', $converter->convert($view['raw'])['vars']['label']);

        $kind = $converter->convert($view['kind'])['vars'];
        $this->assertSame(['Kind', 'Choose', false, false], [$kind['label'], $kind['placeholder'], $kind['translation_domain'], $kind['choice_translation_domain']]);
        $this->assertSame('Group', $kind['choices'][0]['label']);
        $this->assertSame('X', $kind['choices'][0]['choices'][0]['label']);
        $this->assertSame('Y', $kind['choices'][1]['label']);
    }

    public function testServerSideTranslationNeedsTheTranslator(): void
    {
        $this->expectException(\LogicException::class);

        new FormViewConverter(serverSideTranslation: true);
    }
}

enum Status implements TranslatableInterface
{
    case Open;

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans('status.'.strtolower($this->name), [], 'status', $locale);
    }
}
