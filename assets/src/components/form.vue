<template>
    <form :name="form.vars.name || null" :method="formMethod.toLowerCase()" :action="form.vars.action || null" :id="form.vars.id" v-bind="containerAttr" :enctype="form.vars.multipart ? 'multipart/form-data' : null">
        <!-- the method of the form, when the browser can not send it (like form_start in twig) -->
        <input v-if="formMethod !== method" type="hidden" name="_method" :value="method">
        <slot name="before"></slot>
        <!-- the errors of the form itself (eg. csrf, extra fields), like form_errors(form) in twig -->
        <SymfonyErrors v-if="errors" :form="form" root />
        <slot name="fields">
            <SymfonyRow v-for="(child, name) in form.children" :key="name" :form="child" v-model="model[name]" />
        </slot>
        <!-- the fields not rendered by the slots (eg. _token), like form_end in twig -->
        <SymfonyRest v-if="rest && tracked" :form="form" v-model="model" />
        <slot name="after"></slot>
    </form>
</template>

<script>
import formMixin from '../mixin/form.js';
import SymfonyRest from './rest.vue';
import SymfonyRow from './row.vue';
import SymfonyErrors from './errors.vue';
import {RENDERED_KEY, createRenderedFields} from '../rendered.js';

/**
 * A form, like form_start, form_widget and form_end in twig: its fields are rendered by the `fields` slot (all rows
 * by default). With a fields slot (a custom layout) the rendered fields are tracked (the form provides its
 * RenderedFields), the rest of them is rendered at the end.
 */
export default {
    name: "SymfonyForm",
    components: {SymfonyRest, SymfonyRow, SymfonyErrors},
    mixins: [formMixin],
    inject: {
        // the rendered fields of an outer form
        parentRendered: { from: RENDERED_KEY, default: null },
    },
    provide() {
        return this.renderedFields ? { [RENDERED_KEY]: this.renderedFields } : {};
    },
    props: {
        // render the fields not rendered by the slots at the end
        rest: {
            type: Boolean,
            default: true,
        },
        // render the errors of the form itself
        errors: {
            type: Boolean,
            default: true,
        },
    },
    data() {
        // without a fields slot every row is rendered, eg. the same form of several components at once
        const tracked = !!this.$slots.fields;

        return {
            tracked,
            renderedFields: tracked ? createRenderedFields(this.form.vars.id, this.parentRendered) : null,
        };
    },
    computed: {
        method() {
            return (this.form.vars.method ?? 'POST').toUpperCase();
        },
        // browsers send GET and POST only, the others are sent as POST with the _method field
        formMethod() {
            return ['GET', 'POST'].includes(this.method) ? this.method : 'POST';
        },
    },
}
</script>
