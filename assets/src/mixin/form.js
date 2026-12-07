import {translate} from "../utils.js";
import {containerAttrOf, initialModel, resolveComponent, symfonyFieldEmits, symfonyFieldProps, watchModel, widgetAttrOf} from "../field.js";
import {injectOptions} from "../options.js";

// the component resolution (see field.js)
export {INPUT_PREFIXES, resolveComponent} from "../field.js";

/**
 * The props, the model and the component resolution of the form components (Options API; useSymfonyField is the same
 * for the Composition API, see field.js).
 *
 * The model is two-way bound (v-model): replaced by the component it is emitted, replaced by the parent it is taken.
 * The model of a form (an object) is shared with the parent and changed in place by the children, so the watchers are
 * not deep: a change of a field does not walk the models of the forms above it (see watchModel). SymfonyForm emits the
 * nested changes too (deepModel), once per form. A component with a normalize(value) method takes the model of the
 * parent normalized (eg. the array of a multiple choice).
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
    created() {
        watchModel({
            model: () => this.model,
            setModel: (value) => {
                this.model = typeof this.normalize === 'function' ? this.normalize(value) : value;
            },
            modelValue: () => this.modelValue,
            emit: (value) => this.$emit('update:modelValue', value),
            watch: (source, callback, options) => this.$watch(source, callback, options),
            deep: !!this.$options.deepModel,
        });
    },
}
