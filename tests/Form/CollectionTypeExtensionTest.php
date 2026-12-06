<?php

declare(strict_types=1);

namespace Padam87\SymfonyFormVueBundle\Tests\Form;

use Padam87\SymfonyFormVueBundle\Form\Extension\CollectionTypeExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Csrf\CsrfExtension;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class CollectionTypeExtensionTest extends TestCase
{
    private function factory(bool $csrf = false): FormFactoryInterface
    {
        $builder = Forms::createFormFactoryBuilder()->addTypeExtension(new CollectionTypeExtension());

        if ($csrf) {
            $manager = $this->createStub(CsrfTokenManagerInterface::class);
            $manager->method('getToken')->willReturn(new CsrfToken('form', 'token'));
            $builder->addExtension(new CsrfExtension($manager));
        }

        return $builder->getFormFactory();
    }

    /**
     * @param array<string, mixed> $options
     * @param array<string, mixed> $data
     */
    private function form(array $options, array $data = ['items' => [['name' => 'a', 'kind' => 'x']]], bool $csrf = false): FormInterface
    {
        return $this->factory($csrf)
            ->createNamedBuilder('form', FormType::class, $data)
            ->add('items', CollectionType::class, $options + ['entry_type' => LineType::class])
            ->getForm();
    }

    public function testDefaults(): void
    {
        $view = $this->form(['allow_add' => true, 'prototype_name' => '__item__'])->createView();

        $this->assertSame('__item__', $view['items']->vars['prototype_name']);
        $this->assertFalse($view['items']->vars['allow_clone']);
        $this->assertFalse($view['items']->vars['batch_edit']);
        $this->assertArrayNotHasKey('batch', $view['items']->vars);
    }

    public function testAllowClone(): void
    {
        $this->assertTrue($this->form(['allow_add' => true, 'allow_clone' => true])->createView()['items']->vars['allow_clone']);
        // cloning adds entries
        $this->assertFalse($this->form(['allow_clone' => true])->createView()['items']->vars['allow_clone']);
    }

    public function testBatchRow(): void
    {
        $view = $this->form(['allow_add' => true, 'batch_edit' => true, 'entry_options' => ['required' => true]])->createView();
        $batch = $view['items']->vars['batch'];

        $this->assertSame('form[items][__batch__]', $batch->vars['full_name']);
        $this->assertSame('form_items___batch___name', $batch['name']->vars['id']);
        $this->assertFalse($batch->vars['required']);
        $this->assertFalse($batch['name']->vars['required']);
        // the empty option of a not required choice
        $this->assertSame('', $batch['kind']->vars['placeholder']);
        // the entries stay required
        $this->assertTrue($view['items'][0]['name']->vars['required']);
        $this->assertNull($view['items'][0]['kind']->vars['placeholder']);
        $this->assertCount(1, $view['items']->children);
    }

    public function testBatchRowWithoutCsrfToken(): void
    {
        $view = $this->form(['allow_add' => true, 'batch_edit' => true], csrf: true)->createView();

        $this->assertArrayHasKey('_token', $view->children);
        $this->assertArrayNotHasKey('_token', $view['items']->vars['batch']->children);
    }

    public function testBatchRowIsNotSubmitted(): void
    {
        $form = $this->form(['allow_add' => true, 'batch_edit' => true]);

        $form->submit(['items' => [
            CollectionTypeExtension::BATCH_NAME => ['name' => 'batch', 'kind' => 'y'],
            0 => ['name' => 'a', 'kind' => 'x'],
            1 => ['name' => 'b', 'kind' => 'y'],
        ]]);

        $this->assertSame([['name' => 'a', 'kind' => 'x'], ['name' => 'b', 'kind' => 'y']], $form->get('items')->getData());
        $this->assertFalse($form->get('items')->has(CollectionTypeExtension::BATCH_NAME));
    }
}

class LineType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class)
            ->add('kind', ChoiceType::class, ['choices' => ['x' => 'x', 'y' => 'y']]);
    }
}
