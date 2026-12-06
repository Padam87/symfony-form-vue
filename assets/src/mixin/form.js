import {createModel, hasFieldsModel, translate} from "../utils.js";
import {injectOptions} from "../options.js";

// block prefixes rendered by SymfonyInput, the most specific prefix of a field gives its input type (see SymfonyInput)
export const INPUT_PREFIXES = [
    'hidden', 'text', 'email', 'integer', 'number', 'money', 'percent', 'password', 'search', 'url', 'tel', 'color',
    'range', 'file',
];

/**
 * The name of the component rendering a form (field): its vue_component var, a custom resolver (see the resolvers option)
 * or the built-in component of its block prefixes, like the form theme blocks in twig.
 */
export function resolveComponent(form, resolvers = []) {
    if (form.vars.vue_component) {
        return form.vars.vue_component;
    }

    for (const resolver of resolvers) {
        const component = resolver(form);

        if (component) {
            return component;
        }
    }

    const prefixes = form.vars.block_prefixes;

    if (prefixes.includes('button')) {
        return 'SymfonyButton';
    }

    if (prefixes.includes('choice')) {
        return 'SymfonyChoice';
    }

    if (prefixes.includes('collection')) {
        return 'SymfonyCollection';
    }

    if (prefixes.includes('datetime')) {
        return 'SymfonyDateTime';
    }

    if (prefixes.includes('date')) {
        return 'SymfonyDate';
    }

    if (prefixes.includes('time')) {
        return 'SymfonyTime';
    }

    if (prefixes.includes('radio')) {
        return 'SymfonyRadio';
    }

    if (prefixes.includes('checkbox')) {
        return 'SymfonyCheckbox';
    }

    if (prefixes.includes('textarea')) {
        return 'SymfonyTextarea';
    }

    if (INPUT_PREFIXES.some(input => prefixes.includes(input))) {
        return 'SymfonyInput';
    }

    return 'SymfonyFieldset';
}

/**
 * The props, the model and the component resolution of the form components.
 *
 * The model is two-way bound (v-model): changed by the component it is emitted, changed by the parent it is taken.
 */
export default {
    inject: injectOptions,
    props: {
        form: {},
        modelValue: {
            default: null,
        },
        label: {
            default: true,
        },
    },
    emits: ['update:modelValue'],
    data() {
        return {
            // a form of fields (eg. a form layout, a rest) without a model gets one built from the form,
            // a field (or a choice, a date time) keeps its null value
            model: this.modelValue ?? (hasFieldsModel(this.form) ? createModel(this.form) : this.modelValue),
        }
    },
    computed: {
        // the attr of the field, the placeholder and the title translated (like the attributes block)
        containerAttr() {
            const vars = this.form.vars;
            const attr = Array.isArray(vars.attr) ? {} : { ...(vars.attr ?? {}) };

            for (const name of ['placeholder', 'title']) {
                if (typeof attr[name] === 'string' || (attr[name] !== null && typeof attr[name] === 'object' && 'message' in attr[name])) {
                    attr[name] = this.trans(attr[name], vars.translation_domain, vars.attr_translation_parameters);
                }
            }

            return attr;
        },
        // the attr of the widget (widget_attributes, form_row of bootstrap_5_layout): is-invalid, the help and the errors
        // as aria-describedby, aria-invalid
        widgetAttr() {
            const vars = this.form.vars;
            const attr = { ...this.containerAttr };
            const errors = vars.errors?.errors ?? [];
            const describedBy = [
                ...(vars.help ? [vars.id + '_help'] : []),
                ...errors.map((_, index) => `${vars.id}_error${index + 1}`),
            ];

            if (vars.valid === false) {
                attr.class = [attr.class, 'is-invalid'].filter(Boolean).join(' ');
            }

            if (describedBy.length > 0) {
                attr['aria-describedby'] = describedBy.join(' ');
            }

            if (errors.length > 0) {
                attr['aria-invalid'] = 'true';
            }

            return attr;
        },
    },
    methods: {
        getComponent(form) {
            return resolveComponent(form, this.symfonyForm.resolvers);
        },
        // translated with the translator of the plugin (the trans option)
        trans(text, domain, parameters = null) {
            return translate(this.symfonyForm.trans, text, domain, parameters);
        },
    },
    watch: {
        model: {
            handler(value) {
                this.$emit('update:modelValue', value);
            },
            deep: true,
        },
        modelValue: {
            handler(value) {
                this.model = value;
            },
            deep: true,
        },
    },
}
