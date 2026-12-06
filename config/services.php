<?php

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Padam87\SymfonyFormVueBundle\Form\Extension\CollectionTypeExtension;
use Padam87\SymfonyFormVueBundle\Form\Extension\LabelFormatExtension;
use Padam87\SymfonyFormVueBundle\Form\Extension\VueComponentExtension;
use Padam87\SymfonyFormVueBundle\Serializer\FormViewHandler;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set('padam87_symfony_form_vue.serializer.form_view_handler', FormViewHandler::class)
        ->tag('jms_serializer.subscribing_handler')
    ;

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
