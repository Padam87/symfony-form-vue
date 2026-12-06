<template>
    <template v-if="form.vars.label !== false && text != null && text !== ''">
        <component :is="element" v-if="html" :for="labelFor" :class="classes" v-bind="labelAttr" v-html="text"></component>
        <component :is="element" v-else :for="labelFor" :class="classes" v-bind="labelAttr">{{ text }}</component>
    </template>
</template>

<script>
import {translate} from "../utils.js";
import {injectOptions} from "../options.js";

const CHECK_CLASSES = /\b(checkbox-inline|radio-inline|checkbox-custom|radio-custom|switch-custom)\b/g;

/**
 * The label of a field, like form_label of bootstrap_5_layout: a legend (col-form-label) of a compound field,
 * a form-check-label of a checkbox / radio button, a form-label otherwise. Translated, html only with label_html.
 */
export default {
    name: "SymfonyLabel",
    inject: injectOptions,
    props: {
        form: {},
        // the class of the label of the parent (an expanded choice), added to the labels of its checkboxes / radio buttons
        parentLabelClass: {
            default: null,
        },
    },
    computed: {
        text() {
            const vars = this.form.vars;

            return translate(this.symfonyForm.trans, vars.label, vars.translation_domain, vars.label_translation_parameters);
        },
        html() {
            return !!this.form.vars.label_html;
        },
        check() {
            const prefixes = this.form.vars.block_prefixes;

            return !this.form.vars.compound && (prefixes.includes('checkbox') || prefixes.includes('radio'));
        },
        element() {
            return this.form.vars.compound ? 'legend' : 'label';
        },
        labelFor() {
            return this.form.vars.compound ? null : this.form.vars.id;
        },
        labelAttr() {
            const labelAttr = this.form.vars.label_attr;
            const { class: _, ...attr } = Array.isArray(labelAttr) || !labelAttr ? {} : labelAttr;

            return attr;
        },
        classes() {
            const vars = this.form.vars;
            const own = (vars.label_attr?.class ?? '');
            const classes = [];

            if (this.check) {
                const parent = (this.parentLabelClass ?? '').replace(CHECK_CLASSES, '').trim();

                classes.push(own);

                if (!own.includes('btn')) {
                    classes.push('form-check-label');
                }

                classes.push(parent);
            } else {
                const parent = this.parentLabelClass ?? own;

                classes.push(own.replace(CHECK_CLASSES, '').trim());

                if (!parent.includes('col-form-label')) {
                    if (vars.compound) {
                        classes.push('col-form-label');
                    } else {
                        classes.push((vars.row_attr?.class ?? '').includes('input-group') ? 'input-group-text' : 'form-label');
                    }
                }
            }

            if (vars.required) {
                classes.push('required');
            }

            return classes.filter(Boolean);
        },
    },
}
</script>
