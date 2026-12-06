<template>
    <div :id="form.vars.id" v-if="form.vars.expanded" v-bind="containerAttr">
        <component v-for="child in form.children" :key="child.vars.id" :is="form.vars.multiple ? 'SymfonyCheckbox' : 'SymfonyRadio'" :form="child" v-model="model" :parent-label-class="form.vars.label_attr?.class ?? ''" />
    </div>
    <select v-else class="form-select" :id="form.vars.id" :name="form.vars.full_name" :required="form.vars.required" :disabled="form.vars.disabled" :multiple="form.vars.multiple" v-model="selected" v-bind="widgetAttr">
        <option v-if="placeholder != null" value="">{{ placeholder }}</option>
        <template v-for="(choice, index) in choices" :key="index">
            <optgroup v-if="choice.options" :label="choice.label">
                <option v-for="option in choice.options" :key="option.value" :value="option.value" :disabled="option.disabled">{{ option.label }}</option>
            </optgroup>
            <option v-else :value="choice.value" :disabled="choice.disabled">{{ choice.label }}</option>
        </template>
    </select>
</template>

<script>
import formMixin from '../mixin/form.js';
import SymfonyCheckbox from "./checkbox.vue";
import SymfonyRadio from "./radio.vue";
import {createModel} from "../utils.js";

/**
 * Choice, like ChoiceType: a form-select (choice_widget_collapsed, groups as optgroups), or checkboxes (multiple) /
 * radio buttons when expanded (choice_widget_expanded of bootstrap_5_layout).
 */
export default {
    name: "SymfonyChoice",
    mixins: [formMixin],
    components: {SymfonyCheckbox, SymfonyRadio},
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
        // the choices and the groups (group_by) of choices: {label, options}
        choices() {
            const domain = this.form.vars.choice_translation_domain;
            const option = (choice) => ({
                value: choice.value,
                label: this.trans(choice.label, domain, choice.label_translation_parameters),
                disabled: !!choice.attr?.disabled,
            });

            return Object.values(this.form.vars.choices ?? {}).map(choice => 'choices' in choice
                ? { label: this.trans(choice.label, domain), options: Object.values(choice.choices).map(option) }
                : option(choice));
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

            // a required select without a placeholder has no empty option, the browser selects the first one
            // (a missing placeholder: the null was not serialized)
            if ((value == null || value === '') && vars.required && !vars.expanded && vars.placeholder == null) {
                // computed values are not there yet when data() normalizes: the first choice of the first group too
                const first = Object.values(vars.choices ?? {})[0];

                return (first && 'choices' in first ? Object.values(first.choices)[0] : first)?.value ?? value;
            }

            return value;
        },
    },
}
</script>
