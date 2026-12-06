<template>
    <component v-if="!renderedAlready" :is="getComponent(form)" :form="form" v-model="model" :label="label" />
</template>

<script>
import formMixin from '../mixin/form.js';
import {renderedStore} from "../store/rendered.js";

/**
 * The widget of a field, like form_widget in twig: the render of the field is registered,
 * a field rendered already renders nothing, with a warning (see the rendered store).
 */
export default {
    name: "SymfonyField",
    mixins: [formMixin],
    data() {
        return {
            renderedAlready: !renderedStore().render(this.form, this.$parent?.$options.name ?? 'SymfonyField'),
        };
    },
    beforeUnmount() {
        if (!this.renderedAlready) {
            renderedStore().unrender(this.form);
        }
    },
}
</script>
