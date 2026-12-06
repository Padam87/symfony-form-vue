<?php

namespace Padam87\SymfonyFormVueBundle\Tests\Form;

use Padam87\SymfonyFormVueBundle\Form\Extension\CollectionTypeExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Forms;

class CollectionTypeExtensionTest extends TestCase
{
    public function testPrototypeName(): void
    {
        $view = Forms::createFormFactoryBuilder()
            ->addTypeExtension(new CollectionTypeExtension())
            ->getFormFactory()
            ->createNamedBuilder('form', FormType::class)
            ->add('items', CollectionType::class, ['entry_type' => TextType::class, 'allow_add' => true, 'prototype_name' => '__item__'])
            ->getForm()
            ->createView();

        $this->assertSame('__item__', $view['items']->vars['prototype_name']);
    }
}
