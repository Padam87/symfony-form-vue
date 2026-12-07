import {computed, inject, ref, toRaw, watch} from 'vue';
import {createModel, hasFieldsModel, translate} from './utils.js';
import {OPTIONS_KEY, resolveOptions} from './options.js';
import {useRendered} from './rendered.js';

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
 * The props of the form components: the form view, the model (v-model), and whether the label is rendered.
 */
export const symfonyFieldProps = {
    form: {
        type: Object,
        required: true,
    },
    modelValue: {
        default: null,
    },
    label: {
        default: true,
    },
};

export const symfonyFieldEmits = ['update:modelValue'];

/**
 * A form of fields (eg. a form layout, a rest) without a model gets one built from the form, a field (or a choice)
 * keeps its null value.
 */
export function initialModel(form, modelValue) {
    return modelValue ?? (hasFieldsModel(form) ? createModel(form) : modelValue);
}

/**
 * The two-way binding of a model (formMixin, useSymfonyField): replaced by the component it is emitted, replaced by the
 * parent it is taken.
 *
 * An object model (a form, a collection, the parts of a date) is shared with the parent and its children change it in
 * place, the parent sees the changes without an event: the watchers are shallow, a change of a field does not walk the
 * models of the forms above it. A model the component created (the parent has none, eg. a partial model) is emitted at
 * once, so the parent holds the object the children change. deep: emit the nested changes too (SymfonyForm).
 */
export function watchModel({ model, setModel, modelValue, emit, watch: watchFn = watch, deep = false }) {
    watchFn(model, (value) => emit(value), { deep });
    watchFn(modelValue, (value) => setModel(value));

    const value = model();

    // the reactive proxy of a plain model of the parent is the same model
    if (toRaw(value) !== toRaw(modelValue()) && value !== null && typeof value === 'object') {
        emit(value);
    }
}

/**
 * The attr of the field, the placeholder and the title translated (like the attributes block).
 */
export function containerAttrOf(vars, trans) {
    const attr = Array.isArray(vars.attr) ? {} : { ...(vars.attr ?? {}) };

    for (const name of ['placeholder', 'title']) {
        if (typeof attr[name] === 'string' || (attr[name] !== null && typeof attr[name] === 'object' && 'message' in attr[name])) {
            attr[name] = trans(attr[name], vars.translation_domain, vars.attr_translation_parameters);
        }
    }

    return attr;
}

/**
 * The attr of the widget (widget_attributes, form_row of bootstrap_5_layout): is-invalid, the help and the errors as
 * aria-describedby, aria-invalid.
 */
export function widgetAttrOf(vars, containerAttr) {
    const attr = { ...containerAttr };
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
}

/**
 * formMixin for the Composition API (setup(), <script setup>): the same model, attrs and helpers.
 *
 *   const props = defineProps(symfonyFieldProps);
 *   const emit = defineEmits(symfonyFieldEmits);
 *   const { model, widgetAttr, trans } = useSymfonyField(props, emit);
 *
 * - model: a ref, two-way bound (v-model): replaced by the component it is emitted, replaced by the parent it is taken;
 *   an object model is shared with the parent and changed in place (see watchModel)
 * - containerAttr, widgetAttr: computed attrs (see containerAttrOf, widgetAttrOf)
 * - trans(text, domain, parameters): the translator of the plugin, translatables included
 * - getComponent(form): the component of a form (vue_component, the resolvers, the block prefixes)
 * - rendered: the rendered fields of the closest tracked SymfonyForm (useRendered), or null
 * - options: the options of the plugin
 */
export function useSymfonyField(props, emit) {
    const options = inject(OPTIONS_KEY, null) ?? resolveOptions();
    const model = ref(initialModel(props.form, props.modelValue));

    watchModel({
        model: () => model.value,
        setModel: (value) => {
            model.value = value;
        },
        modelValue: () => props.modelValue,
        emit: (value) => emit('update:modelValue', value),
    });

    const trans = (text, domain, parameters = null) => translate(options.trans, text, domain, parameters);
    const containerAttr = computed(() => containerAttrOf(props.form.vars, trans));
    const widgetAttr = computed(() => widgetAttrOf(props.form.vars, containerAttr.value));
    const getComponent = (form) => resolveComponent(form, options.resolvers);

    return { model, containerAttr, widgetAttr, trans, getComponent, rendered: useRendered(), options };
}
