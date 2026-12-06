import {translate} from "../utils.js";
import {containerAttrOf, initialModel, resolveComponent, symfonyFieldEmits, symfonyFieldProps, widgetAttrOf} from "../field.js";
import {injectOptions} from "../options.js";

// the component resolution (see field.js)
export {INPUT_PREFIXES, resolveComponent} from "../field.js";

/**
 * The props, the model and the component resolution of the form components (Options API; useSymfonyField is the same
 * for the Composition API, see field.js).
 *
 * The model is two-way bound (v-model): changed by the component it is emitted, changed by the parent it is taken.
 */
export default {
    inject: injectOptions,
    props: symfonyFieldProps,
    emits: symfonyFieldEmits,
    data() {
        return {
            model: initialModel(this.form, this.modelValue),
        }
    },
    computed: {
        // the attr of the field, the placeholder and the title translated (like the attributes block)
        containerAttr() {
            return containerAttrOf(this.form.vars, this.trans);
        },
        // the attr of the widget: is-invalid, aria-describedby (the help and the errors), aria-invalid
        widgetAttr() {
            return widgetAttrOf(this.form.vars, this.containerAttr);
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
