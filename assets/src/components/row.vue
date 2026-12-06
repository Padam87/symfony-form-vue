<template>
    <!-- hidden_row: the widget only -->
    <SymfonyField v-if="!renderedAlready && hidden" :form="form" v-model="model" v-bind="$attrs" />
    <!-- button_row: the widget only, in a row -->
    <div v-else-if="!renderedAlready && button" v-bind="rowAttr">
        <SymfonyField :form="form" v-model="model" v-bind="$attrs" />
    </div>
    <component v-else-if="!renderedAlready" :is="form.vars.compound ? 'fieldset' : 'div'" v-bind="rowAttr">
        <SymfonyLabel v-if="showLabel && !floating" :form="form" />
        <SymfonyField :form="form" v-model="model" v-bind="$attrs" />
        <SymfonyLabel v-if="showLabel && floating" :form="form" />
        <SymfonyHelp :form="form" />
        <SymfonyErrors :form="form" />
    </component>
</template>

<script>
import formMixin from '../mixin/form.js';
import {RENDERED_KEY} from "../rendered.js";
import SymfonyField from "./field.vue";
import SymfonyLabel from "./label.vue";
import SymfonyHelp from "./help.vue";
import SymfonyErrors from "./errors.vue";

/**
 * Label, widget (SymfonyField), help and errors of a field, like form_row of bootstrap_5_layout: a div (a fieldset
 * with a legend for compound fields) of the row_attr, mb-3 by default.
 * A field rendered already renders nothing (the widget registers the render, see RenderedFields).
 */
export default {
    name: "SymfonyRow",
    components: {SymfonyField, SymfonyLabel, SymfonyHelp, SymfonyErrors},
    mixins: [formMixin],
    inject: {
        renderedFields: { from: RENDERED_KEY, default: null },
    },
    data() {
        return {
            renderedAlready: this.renderedFields?.renderedAlready(this.form, this.$parent?.$options.name ?? 'SymfonyRow') ?? false,
        };
    },
    computed: {
        hidden() {
            return this.form.vars.block_prefixes.includes('hidden');
        },
        button() {
            return this.form.vars.block_prefixes.includes('button');
        },
        // checkboxes and radio buttons render their label with the input
        showLabel() {
            const prefixes = this.form.vars.block_prefixes;
            const check = !this.form.vars.compound && (prefixes.includes('checkbox') || prefixes.includes('radio'));

            return this.label && !check;
        },
        rowAttr() {
            const rowAttr = this.form.vars.row_attr;
            const attr = Array.isArray(rowAttr) || !rowAttr ? {} : { ...rowAttr };

            attr.class = attr.class || 'mb-3';

            return attr;
        },
        floating() {
            return this.rowAttr.class.includes('form-floating');
        },
    },
}
</script>
