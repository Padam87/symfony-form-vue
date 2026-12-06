<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use JMS\Serializer\Handler\SubscribingHandlerInterface;
use Padam87\SymfonyFormVueBundle\Form\Extension\CollectionTypeExtension;
use Padam87\SymfonyFormVueBundle\Form\Extension\LabelFormatExtension;
use Padam87\SymfonyFormVueBundle\Form\Extension\VueComponentExtension;
use Padam87\SymfonyFormVueBundle\Http\FormResponder;
use Padam87\SymfonyFormVueBundle\Serializer\FormViewConverter;
use Padam87\SymfonyFormVueBundle\Serializer\FormViewHandler;
use Padam87\SymfonyFormVueBundle\Serializer\FormViewNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    // the arguments are set by the extension (the configuration)
    $services->set('padam87_symfony_form_vue.serializer.form_view_converter', FormViewConverter::class)
        ->args([
            '$translator' => service('translator')->nullOnInvalid(),
        ])
    ;

    if (interface_exists(SubscribingHandlerInterface::class)) {
        $services->set('padam87_symfony_form_vue.serializer.form_view_handler', FormViewHandler::class)
            ->args([service('padam87_symfony_form_vue.serializer.form_view_converter')])
            ->tag('jms_serializer.subscribing_handler')
        ;
    }

    if (interface_exists(NormalizerInterface::class)) {
        $services->set('padam87_symfony_form_vue.serializer.form_view_normalizer', FormViewNormalizer::class)
            ->args([service('padam87_symfony_form_vue.serializer.form_view_converter')])
            ->tag('serializer.normalizer')
        ;
    }

    // the serializer is set by the extension (the serializer option)
    $services->set('padam87_symfony_form_vue.http.form_responder', FormResponder::class);
    $services->alias(FormResponder::class, 'padam87_symfony_form_vue.http.form_responder');

    $services->set('padam87_symfony_form_vue.form.collection_type_extension', CollectionTypeExtension::class)
        ->tag('form.type_extension')
    ;

    $services->set('padam87_symfony_form_vue.form.vue_component_extension', VueComponentExtension::class)
        ->tag('form.type_extension')
    ;

    $services->set('padam87_symfony_form_vue.form.label_format_extension', LabelFormatExtension::class)
        ->tag('form.type_extension')
    ;
};
