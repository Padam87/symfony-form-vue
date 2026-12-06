/**
 * The model of a form: an object of its fields, the value of a choice, the (serialized) data of a field.
 *
 * Dates and times have their view value, the format they are submitted in (single_text: 2024-01-31, 13:45,
 * 2024-01-31T13:45; the choice and text widgets: an object of their parts, eg. {year, month, day}, {date, time}):
 * no time zone conversion in the browser, the form converts it (view_timezone).
 */
export function createModel(form) {
    const prefixes = form.vars.block_prefixes;

    if (prefixes.includes('choice')) {
        return form.vars.value ?? null;
    }

    if (!form.vars.compound && DATE_PREFIXES.some(prefix => prefixes.includes(prefix))) {
        return form.vars.value === '' ? null : (form.vars.value ?? null);
    }

    if (!form.vars.compound) {
        return form.vars.data ?? null;
    }

    if (Object.keys(form.children).length > 0) {
        const model = {};

        Object.keys(form.children).forEach(name => {
            model[name] = createModel(form.children[name]);
        });

        return model;
    }

    // an empty array is serialized for an empty object
    if (Array.isArray(form.vars.data)) {
        return {};
    }

    return form.vars.data ?? null;
}

/**
 * The model of the form is an object of its fields (see createModel), not of a choice.
 */
export function hasFieldsModel(form) {
    const prefixes = form?.vars.block_prefixes ?? [];

    return !!form?.vars.compound
        && Object.keys(form.children).length > 0
        && !prefixes.includes('choice');
}

const DATE_PREFIXES = ['date', 'time', 'datetime', 'week'];

/**
 * The container of the parts of a date / time: is-invalid when it is not valid (like date_widget).
 */
export function partsAttr(attr, vars) {
    return vars.valid === false ? { ...attr, class: [attr.class, 'is-invalid'].filter(Boolean).join(' ') } : attr;
}

/**
 * Renders the default slot only (no element), eg. the parts of a date inside the container of a date time.
 */
export const Fragment = {
    name: 'SymfonyFragment',
    inheritAttrs: false,
    render() {
        return this.$slots.default?.();
    },
};

/**
 * Translates a text of a form (label, help, choice) with the translation domain of the form (false: not translated).
 *
 * trans is the translator function (id, parameters, domain), or an object with a trans function (eg. $filters).
 * The text may be a translatable ({message, parameters, domain}, see FormViewConverter of the bundle).
 */
export function translate(trans, text, domain, parameters = null) {
    // a translatable (TranslatableMessage): its own message, parameters and domain (false: translated by the server)
    if (text !== null && typeof text === 'object' && 'message' in text) {
        return translate(trans, text.message, text.domain === false ? false : (text.domain ?? null), text.parameters);
    }

    if (text == null || text === '' || domain === false) {
        return text;
    }

    const fn = typeof trans === 'function' ? trans : trans?.trans;

    if (typeof fn !== 'function') {
        return text;
    }

    return fn(text, parameters && Object.keys(parameters).length > 0 ? parameters : null, domain ?? undefined);
}

export function escapeRegExp(text) {
    return text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}
