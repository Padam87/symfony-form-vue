<template>
    <template v-if="text">
        <div v-if="html" :id="form.vars.id + '_help'" v-bind="helpAttr" :class="classes" v-html="text"></div>
        <div v-else :id="form.vars.id + '_help'" v-bind="helpAttr" :class="classes">{{ text }}</div>
    </template>
</template>

<script>
import {translate} from "../utils.js";
import {injectOptions} from "../options.js";

/**
 * The help of a field, like form_help of bootstrap_5_layout: translated, html only with help_html.
 */
export default {
    name: "SymfonyHelp",
    inject: injectOptions,
    props: {
        form: {},
    },
    computed: {
        text() {
            const vars = this.form.vars;

            return translate(this.symfonyForm.trans, vars.help, vars.translation_domain, vars.help_translation_parameters);
        },
        html() {
            return !!this.form.vars.help_html;
        },
        helpAttr() {
            const helpAttr = this.form.vars.help_attr;
            const { class: _, ...attr } = Array.isArray(helpAttr) || !helpAttr ? {} : helpAttr;

            return attr;
        },
        classes() {
            const inputGroup = (this.form.vars.row_attr?.class ?? '').includes('input-group');

            return [this.form.vars.help_attr?.class, inputGroup ? 'input-group-text' : 'form-text', 'mb-0', 'help-text'];
        },
    },
}
</script>
