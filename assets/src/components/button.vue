<template>
    <button v-if="html" :type="type" :id="form.vars.id" :name="form.vars.full_name" :disabled="form.vars.disabled" v-bind="attrs" :class="classes" v-html="text"></button>
    <button v-else :type="type" :id="form.vars.id" :name="form.vars.full_name" :disabled="form.vars.disabled" v-bind="attrs" :class="classes">{{ text }}</button>
</template>

<script>
import {translate} from "../utils.js";
import {injectOptions} from "../options.js";

/**
 * A button (ButtonType, SubmitType, ResetType), the same as the button_widget form theme block.
 * The clicked submit button is sent with the form data, so the form knows it (eg. validation groups of the button).
 */
export default {
    name: "SymfonyButton",
    inject: injectOptions,
    props: {
        form: {},
        // passed to every widget by SymfonyField, not used by a button
        label: {},
        modelValue: {},
    },
    emits: ['update:modelValue'],
    computed: {
        type() {
            const prefixes = this.form.vars.block_prefixes;

            return prefixes.includes('submit') ? 'submit' : (prefixes.includes('reset') ? 'reset' : 'button');
        },
        attrs() {
            const { class: _, ...attrs } = this.form.vars.attr ?? {};

            return attrs;
        },
        classes() {
            // like button_widget / submit_widget of bootstrap_5_layout
            return ['btn', this.form.vars.attr?.class ?? (this.type === 'submit' ? 'btn-primary' : 'btn-secondary')];
        },
        text() {
            const vars = this.form.vars;

            return translate(this.symfonyForm.trans, vars.label, vars.translation_domain, vars.label_translation_parameters);
        },
        html() {
            return !!this.form.vars.label_html;
        },
    },
}
</script>
