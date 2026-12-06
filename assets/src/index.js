import SymfonyForm from './components/form.vue';
import SymfonyRow from './components/row.vue';
import SymfonyRest from './components/rest.vue';
import SymfonyField from './components/field.vue';
import SymfonyLabel from './components/label.vue';
import SymfonyHelp from './components/help.vue';
import SymfonyErrors from './components/errors.vue';
import SymfonyFieldset from './components/fieldset.vue';
import SymfonyInput from './components/input.vue';
import SymfonyTextarea from './components/textarea.vue';
import SymfonyCheckbox from './components/checkbox.vue';
import SymfonyRadio from './components/radio.vue';
import SymfonyChoice from './components/choice.vue';
import SymfonyDate from './components/date.vue';
import SymfonyTime from './components/time.vue';
import SymfonyDateTime from './components/datetime.vue';
import SymfonyCollection from './components/collection.vue';
import SymfonyButton from './components/button.vue';
import {OPTIONS_KEY, resolveOptions} from './options.js';

export const components = {
    SymfonyForm,
    SymfonyRow,
    SymfonyRest,
    SymfonyField,
    SymfonyLabel,
    SymfonyHelp,
    SymfonyErrors,
    SymfonyFieldset,
    SymfonyInput,
    SymfonyTextarea,
    SymfonyCheckbox,
    SymfonyRadio,
    SymfonyChoice,
    SymfonyDate,
    SymfonyTime,
    SymfonyDateTime,
    SymfonyCollection,
    SymfonyButton,
};

export {
    SymfonyForm,
    SymfonyRow,
    SymfonyRest,
    SymfonyField,
    SymfonyLabel,
    SymfonyHelp,
    SymfonyErrors,
    SymfonyFieldset,
    SymfonyInput,
    SymfonyTextarea,
    SymfonyCheckbox,
    SymfonyRadio,
    SymfonyChoice,
    SymfonyDate,
    SymfonyTime,
    SymfonyDateTime,
    SymfonyCollection,
    SymfonyButton,
};

export { RENDERED_KEY, RenderedFields, createRenderedFields, useRendered } from './rendered.js';
export { createModel, hasFieldsModel, translate } from './utils.js';
export { default as formMixin, resolveComponent } from './mixin/form.js';
export { useSymfonyField, symfonyFieldProps, symfonyFieldEmits, containerAttrOf, widgetAttrOf } from './field.js';
export { OPTIONS_KEY, resolveOptions, defaultIcons } from './options.js';

/**
 * The plugin: registers the components globally (the fields are resolved by name, see resolveComponent)
 * and provides the options to them.
 *
 *   app.use(SymfonyFormPlugin, { trans: (id, parameters, domain) => ..., icons: {...} })
 */
export default {
    install(app, options = {}) {
        const resolved = resolveOptions(options);

        app.provide(OPTIONS_KEY, resolved);
        app.config.globalProperties.$symfonyForm = resolved;

        for (const [name, component] of Object.entries({ ...components, ...resolved.components })) {
            app.component(name, component);
        }
    },
};
