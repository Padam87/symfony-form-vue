<template>
    <div :id="form.vars.id" v-if="form.vars.expanded" v-bind="containerAttr">
        <component v-for="child in form.children" :key="child.vars.id" :is="form.vars.multiple ? 'SymfonyCheckbox' : 'SymfonyRadio'" :form="child" v-model="model" :parent-label-class="form.vars.label_attr?.class ?? ''" />
    </div>
    <select v-else class="form-select" :id="form.vars.id" :name="form.vars.full_name" :required="form.vars.required" :disabled="form.vars.disabled" :multiple="form.vars.multiple" v-model="selected" v-bind="widgetAttr">
        <option v-if="placeholder != null" value="">{{ placeholder }}</option>
        <template v-for="(choice, index) in options" :key="index">
            <optgroup v-if="choice.options" :label="choice.label">
                <option v-for="option in choice.options" :key="option.value" :value="option.value" :disabled="option.disabled">{{ option.label }}</option>
            </optgroup>
            <hr v-else-if="choice.separator && form.vars.separator_html">
            <option v-else-if="choice.separator" disabled>{{ form.vars.separator }}</option>
            <option v-else :value="choice.value" :disabled="choice.disabled">{{ choice.label }}</option>
        </template>
    </select>
</template>

<script>
import formMixin from '../mixin/form.js';
import {createModel} from "../utils.js";

/**
 * Choice, like ChoiceType: a form-select (choice_widget_collapsed, groups as optgroups, the preferred choices first and
 * the separator), or checkboxes (multiple) / radio buttons when expanded (choice_widget_expanded of bootstrap_5_layout,
 * the server orders the preferred choices first).
 */
export default {
    name: "SymfonyChoice",
    mixins: [formMixin],
    data() {
        return {
            model: this.normalize(this.modelValue ?? createModel(this.form)),
        }
    },
    watch: {
        modelValue: {
            handler(value) {
                this.model = this.normalize(value);
            },
            deep: true,
        },
    },
    computed: {
        // the value of the select: the empty option for no value
        selected: {
            get() {
                return this.model ?? (this.form.vars.multiple ? [] : '');
            },
            set(value) {
                this.model = value;
            },
        },
        // the options of the select, like choice_widget_collapsed: the preferred choices, the separator, the choices;
        // a choice {value, label, disabled}, a group (group_by) {label, options}, the separator {separator: true}
        options() {
            const vars = this.form.vars;
            const preferred = this.convert(vars.preferred_choices);
            let choices = this.convert(vars.choices);

            // a preferred choice is listed twice (duplicate_preferred_choices), a multiple select would select both
            if (vars.multiple && preferred.length > 0) {
                const values = new Set(preferred.flatMap(choice => choice.options ?? [choice]).map(choice => choice.value));
                const remaining = (choice) => !values.has(choice.value);

                choices = choices
                    .map(choice => choice.options ? { ...choice, options: choice.options.filter(remaining) } : choice)
                    .filter(choice => choice.options ? choice.options.length > 0 : remaining(choice));
            }

            const separator = preferred.length > 0 && choices.length > 0 && vars.separator != null ? [{ separator: true }] : [];

            return [...preferred, ...separator, ...choices];
        },
        // the empty choice's label, like the placeholder option of the select ('' for an empty option without a label,
        // eg. not required choices), null without an empty option
        placeholder() {
            const placeholder = this.form.vars.placeholder;

            if (placeholder == null || placeholder === false || this.form.vars.multiple) {
                return null;
            }

            return this.trans(placeholder, this.form.vars.translation_domain);
        },
    },
    methods: {
        // the choice views as options (translated)
        convert(choices) {
            const domain = this.form.vars.choice_translation_domain;
            const option = (choice) => ({
                value: choice.value,
                label: this.trans(choice.label, domain, choice.label_translation_parameters),
                disabled: !!choice.attr?.disabled,
            });

            return Object.values(choices ?? {}).map(choice => 'choices' in choice
                ? { label: this.trans(choice.label, domain), options: Object.values(choice.choices).map(option) }
                : option(choice));
        },
        // the value of a multiple choice is serialized as an object when its keys are not sequential,
        // an array is kept (a new one would be emitted back as a new model value, recursively)
        normalize(value) {
            const vars = this.form.vars;

            if (vars.multiple) {
                if (Array.isArray(value)) {
                    return value;
                }

                return value == null ? [] : Object.values(value);
            }

            // a required select without a placeholder has no empty option, the browser selects the first one (the first
            // preferred choice) (a missing placeholder: the null was not serialized)
            if ((value == null || value === '') && vars.required && !vars.expanded && vars.placeholder == null) {
                // computed values are not there yet when data() normalizes: the first choice of the first group too
                const first = Object.values(vars.preferred_choices ?? {})[0] ?? Object.values(vars.choices ?? {})[0];

                return (first && 'choices' in first ? Object.values(first.choices)[0] : first)?.value ?? value;
            }

            return value;
        },
    },
}
</script>
