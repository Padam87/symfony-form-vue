<?php

declare(strict_types=1);

namespace Padam87\SymfonyFormVueBundle\Tests\Fixtures;

use JMS\Serializer\Handler\HandlerRegistryInterface;
use JMS\Serializer\SerializationContext;
use JMS\Serializer\SerializerBuilder;
use Padam87\SymfonyFormVueBundle\Form\Extension\CollectionTypeExtension;
use Padam87\SymfonyFormVueBundle\Form\Extension\LabelFormatExtension;
use Padam87\SymfonyFormVueBundle\Form\Extension\VueComponentExtension;
use Padam87\SymfonyFormVueBundle\Serializer\FormViewHandler;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * The forms the tests of the Vue package render (assets/tests/fixtures/*.json), serialized by the bundle.
 *
 * VueFixturesTest fails when a fixture is not up to date: UPDATE_VUE_FIXTURES=1 vendor/bin/phpunit writes them. The
 * vars of the form views differ between the Symfony versions (eg. form_id), the fixtures are generated with the latest
 * one (its version is in symfony-version.txt) and compared with that version only.
 */
final class VueFixtures
{
    /**
     * @return array<string, FormInterface>
     */
    public static function forms(): array
    {
        return [
            'order' => self::order(),
            'dates' => self::dates(),
        ];
    }

    public static function path(string $name): string
    {
        return \dirname(__DIR__, 2).'/assets/tests/fixtures/'.$name.'.json';
    }

    /**
     * The Symfony version (major.minor) the fixtures were generated with.
     */
    public static function versionPath(): string
    {
        return \dirname(__DIR__, 2).'/assets/tests/fixtures/symfony-version.txt';
    }

    public static function symfonyVersion(): string
    {
        return Kernel::MAJOR_VERSION.'.'.Kernel::MINOR_VERSION;
    }

    public static function serialize(FormInterface $form): string
    {
        $serializer = SerializerBuilder::create()
            ->addDefaultHandlers()
            ->configureHandlers(static fn (HandlerRegistryInterface $registry) => $registry->registerSubscribingHandler(new FormViewHandler()))
            ->build();
        $json = $serializer->serialize($form->createView(), 'json', SerializationContext::create()->setSerializeNull(true));

        return json_encode(json_decode($json, true), \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE)."\n";
    }

    private static function factory(): FormFactoryInterface
    {
        return Forms::createFormFactoryBuilder()
            ->addTypeExtensions([new LabelFormatExtension(), new VueComponentExtension(), new CollectionTypeExtension()])
            ->getFormFactory();
    }

    /**
     * Every kind of field: inputs, a textarea, a checkbox, choices, a date time, a date, a custom component, a
     * collection (add, remove, clone, batch edit), an embedded form and a button.
     */
    public static function order(): FormInterface
    {
        $data = [
            'name' => 'Bob',
            'tags' => ['b'],
            'when' => new \DateTimeImmutable('2026-01-02 10:30:00', new \DateTimeZone('UTC')),
            'lines' => [['qty' => 2, 'kind' => 'x'], ['qty' => 5, 'kind' => 'y']],
        ];

        return self::factory()->createNamedBuilder('order', FormType::class, $data, ['label_format' => 'order.%name%'])
            ->add('name', TextType::class, ['help' => 'help.name', 'attr' => ['placeholder' => 'ph.name']])
            ->add('email', EmailType::class, ['required' => false])
            ->add('qty', IntegerType::class)
            ->add('note', TextareaType::class, ['label' => '<b>Note</b>', 'label_html' => true])
            ->add('agree', CheckboxType::class)
            ->add('kind', ChoiceType::class, ['choices' => ['group' => ['x' => 'x', 'y' => 'y'], 'z' => 'z'], 'placeholder' => 'choose'])
            ->add('tags', ChoiceType::class, ['choices' => ['A' => 'a', 'B' => 'b'], 'expanded' => true, 'multiple' => true])
            ->add('when', DateTimeType::class, ['input' => 'datetime_immutable', 'date_widget' => 'choice', 'time_widget' => 'choice', 'years' => [2025, 2026, 2027], 'model_timezone' => 'UTC', 'view_timezone' => 'UTC'])
            ->add('day', DateType::class, ['widget' => 'single_text'])
            ->add('custom', TextType::class, ['vue_component' => 'MyWidget'])
            ->add('lines', CollectionType::class, ['entry_type' => LineType::class, 'allow_add' => true, 'allow_delete' => true, 'allow_clone' => true, 'batch_edit' => true])
            ->add('address', AddressType::class)
            ->add('save', SubmitType::class)
            ->getForm();
    }

    /**
     * The date, time and date time widgets (single_text, choice, text), time zones, and the preferred choices.
     */
    public static function dates(): FormInterface
    {
        $tz = ['model_timezone' => 'UTC', 'view_timezone' => 'Europe/Budapest'];
        $utc = new \DateTimeZone('UTC');
        $data = [
            'd_single' => new \DateTime('2024-01-31', $utc),
            'd_choice' => new \DateTime('2024-02-29', $utc),
            'd_text' => new \DateTime('2024-03-05', $utc),
            't_string' => '13:45:00',
            't_choice' => new \DateTime('1970-01-01 08:05:09', $utc),
            't_text' => new \DateTime('1970-01-01 22:30', $utc),
            'dt_single' => new \DateTime('2024-06-30 22:15:00', $utc),
            'dt_parts' => new \DateTime('2024-12-31 23:30:00', $utc),
            'pref' => null,
            'pref_multi' => ['c'],
            'pref_group' => 'y',
        ];
        $utcOnly = ['model_timezone' => 'UTC', 'view_timezone' => 'UTC'];

        return self::factory()->createNamedBuilder('f', FormType::class, $data)
            ->add('d_single', DateType::class, ['widget' => 'single_text'] + $utcOnly)
            ->add('d_choice', DateType::class, ['widget' => 'choice', 'years' => range(2020, 2030)] + $utcOnly)
            ->add('d_text', DateType::class, ['widget' => 'text', 'format' => 'yyyy.MM.dd'] + $utcOnly)
            ->add('t_string', TimeType::class, ['widget' => 'single_text', 'input' => 'string', 'with_seconds' => true])
            ->add('t_choice', TimeType::class, ['widget' => 'choice', 'with_seconds' => true] + $utcOnly)
            ->add('t_text', TimeType::class, ['widget' => 'text'] + $utcOnly)
            ->add('dt_single', DateTimeType::class, ['widget' => 'single_text'] + $tz)
            ->add('dt_parts', DateTimeType::class, ['date_widget' => 'choice', 'time_widget' => 'single_text', 'years' => range(2020, 2030)] + $tz)
            ->add('pref', ChoiceType::class, ['choices' => ['A' => 'a', 'B' => 'b', 'C' => 'c'], 'preferred_choices' => ['b']])
            ->add('pref_multi', ChoiceType::class, ['choices' => ['A' => 'a', 'B' => 'b', 'C' => 'c'], 'preferred_choices' => ['b'], 'multiple' => true])
            ->add('pref_group', ChoiceType::class, ['choices' => ['G' => ['X' => 'x', 'Y' => 'y'], 'Z' => 'z'], 'preferred_choices' => ['y']] + self::separatorHtml())
            ->getForm();
    }

    /**
     * The separator_html option of the choices (Symfony 7.1+).
     *
     * @return array<string, bool>
     */
    private static function separatorHtml(): array
    {
        new ChoiceType()->configureOptions($resolver = new OptionsResolver());

        return $resolver->isDefined('separator_html') ? ['separator_html' => true] : [];
    }
}

final class LineType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('qty', IntegerType::class)
            ->add('kind', ChoiceType::class, ['choices' => ['x' => 'x', 'y' => 'y']]);
    }
}

final class AddressType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('city', TextType::class)
            ->add('zip', TextType::class);
    }
}
