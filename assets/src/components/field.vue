<template>
    <component v-if="!renderedAlready" :is="getComponent(form)" :form="form" v-model="model" :label="label" />
</template>

<script>
import formMixin from '../mixin/form.js';
import {RENDERED_KEY} from "../rendered.js";

/**
 * The widget of a field, like form_widget in twig: the render of the field is registered,
 * a field rendered already renders nothing, with a warning (see RenderedFields).
 */
export default {
    name: "SymfonyField",
    mixins: [formMixin],
    inject: {
        renderedFields: { from: RENDERED_KEY, default: null },
    },
    data() {
        return {
            renderedAlready: this.renderedFields ? !this.renderedFields.render(this.form, this.$parent?.$options.name ?? 'SymfonyField') : false,
        };
    },
    beforeUnmount() {
        if (!this.renderedAlready) {
            this.renderedFields?.unrender(this.form);
        }
    },
}
</script>
