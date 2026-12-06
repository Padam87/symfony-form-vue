<?php

declare(strict_types=1);

namespace Padam87\SymfonyFormVueBundle\Tests\Form;

use Padam87\SymfonyFormVueBundle\Form\Extension\LabelFormatExtension;
use Padam87\SymfonyFormVueBundle\Form\Extension\VueComponentExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormView;
use Symfony\Component\Form\Forms;

class LabelAndComponentExtensionTest extends TestCase
{
    private function view(): FormView
    {
        return Forms::createFormFactoryBuilder()
            ->addTypeExtensions([new LabelFormatExtension(), new VueComponentExtension()])
            ->getFormFactory()
            ->createNamedBuilder('form', FormType::class, null, ['label_format' => 'form.%name%'])
            ->add('firstName', TextType::class, ['vue_component' => 'MyInput', 'vue_data' => true])
            ->add('lastName', TextType::class, ['label' => 'Last', 'label_format' => 'x.%name%', 'vue_data' => false])
            ->add('save', SubmitType::class)
            ->add('cancel', SubmitType::class, ['label_format' => '%id%'])
            ->getForm()
            ->createView();
    }

    public function testLabelFormat(): void
    {
        $view = $this->view();

        $this->assertSame('form.firstName', $view['firstName']->vars['label']);
        $this->assertSame('Last', $view['lastName']->vars['label']);
        $this->assertSame('form.save', $view['save']->vars['label']);
        $this->assertSame('form_cancel', $view['cancel']->vars['label']);
    }

    public function testHumanizedLabel(): void
    {
        $view = Forms::createFormFactoryBuilder()
            ->addTypeExtension(new LabelFormatExtension())
            ->getFormFactory()
            ->createNamedBuilder('form', FormType::class)
            ->add('firstName', TextType::class)
            ->add('last_name', TextType::class, ['label' => false])
            ->add('save_all', SubmitType::class)
            ->getForm()
            ->createView();

        $this->assertSame('First name', $view['firstName']->vars['label']);
        $this->assertFalse($view['last_name']->vars['label']);
        $this->assertSame('Save all', $view['save_all']->vars['label']);
    }

    public function testVueComponent(): void
    {
        $view = $this->view();

        $this->assertSame('MyInput', $view['firstName']->vars['vue_component']);
        $this->assertArrayNotHasKey('vue_component', $view['lastName']->vars);
        $this->assertTrue($view['firstName']->vars['vue_data']);
        $this->assertFalse($view['lastName']->vars['vue_data']);
        $this->assertArrayNotHasKey('vue_data', $view->vars);
    }
}
