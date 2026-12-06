/**
 * The options of the plugin (app.use(SymfonyForm, options)), injected into the components (see formMixin).
 */
export const OPTIONS_KEY = Symbol('symfony_form_options');

export const defaultIcons = {
    add: 'bi bi-plus',
    remove: 'bi bi-dash',
    clone: 'bi bi-copy',
    copyDown: 'bi bi-arrow-down-circle',
};

export function resolveOptions(options = {}) {
    return {
        // translates the labels, helps, placeholders and choices: (id, parameters, domain) => string
        trans: (id) => id,
        // css classes of the icons of the collection buttons, bootstrap icons by default
        icons: {},
        // (form) => component name or null, before the built-in resolution of the components (see formMixin.getComponent)
        resolvers: [],
        // components registered instead of the built-in ones, by name, eg. { SymfonyChoice: MyChoice }
        components: {},
        ...options,
        icons: { ...defaultIcons, ...(options.icons ?? {}) },
    };
}

/**
 * The inject option of the components: the options of the plugin, or the defaults without the plugin.
 */
export const injectOptions = {
    symfonyForm: {
        from: OPTIONS_KEY,
        default: () => resolveOptions(),
    },
};
