<?php

namespace Padam87\SymfonyFormVueBundle\Tests\Translation;

use Padam87\SymfonyFormVueBundle\Translation\FormViewExtractor;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Translation\MessageCatalogue;

class FormViewExtractorTest extends TestCase
{
    public function testExtract(): void
    {
        $catalogue = new MessageCatalogue('en');
        $extractor = new FormViewExtractor([new ExtractedType(), new RequiredOptionType(), new ExcludedType()], Forms::createFormFactory(), [ExcludedType::class]);

        $extractor->extract('src', $catalogue);
        // once, the forms are not in the resources
        $extractor->extract('templates', $catalogue);

        $this->assertSame(
            [
                'messages' => [
                    'help.name' => 'help.name',
                    'ph.name' => 'ph.name',
                    'label.name' => 'name',
                    'choose' => 'choose',
                    'label.kind' => 'kind',
                    'group' => 'group',
                    'choice.x' => 'choice.x',
                    'choice.z' => 'choice.z',
                    'btn.save' => 'save',
                ],
                'admin' => [
                    'f.address' => 'address',
                    'f.innerField' => 'innerField',
                ],
            ],
            $catalogue->all()
        );
    }
}

class ExtractedType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'label.name', 'help' => 'help.name', 'attr' => ['placeholder' => 'ph.name']])
            ->add('kind', ChoiceType::class, ['label' => 'label.kind', 'choices' => ['group' => ['choice.x' => 1], 'choice.z' => 2], 'placeholder' => 'choose'])
            ->add('raw', ChoiceType::class, ['label' => false, 'choices' => ['untranslated' => 1], 'choice_translation_domain' => false, 'expanded' => true])
            ->add('address', FormType::class, ['label_format' => 'f.%name%', 'translation_domain' => 'admin'])
            ->add('save', SubmitType::class, ['label' => 'btn.save']);

        $builder->get('address')->add('innerField', TextType::class);
    }
}

class RequiredOptionType extends AbstractType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('something');
    }
}

class ExcludedType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('excluded', TextType::class, ['label' => 'excluded']);
    }
}
