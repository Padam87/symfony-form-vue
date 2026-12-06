// compiled by `npm run typecheck`: the typings of the package (index.d.ts) used like an app does
import {createApp, defineComponent, h} from 'vue';
import SymfonyFormVue, {
    SymfonyForm,
    createModel,
    translate,
    useRendered,
    useSymfonyField,
    symfonyFieldEmits,
    symfonyFieldProps,
    type FormView,
    type DateTimeModel,
    type PluginOptions,
} from '@padam87/symfony-form-vue';

declare const form: FormView;

const options: PluginOptions = {
    trans: (id, parameters, domain) => `${domain ?? 'messages'}:${id}${parameters ? '' : ''}`,
    icons: {add: 'icon-add'},
    resolvers: [(view) => (view.vars.block_prefixes.includes('money') ? 'MoneyInput' : null)],
};

const MoneyInput = defineComponent({
    props: symfonyFieldProps,
    emits: symfonyFieldEmits,
    setup(props, {emit}) {
        const {model, widgetAttr, trans, rendered} = useSymfonyField<string | null>(props, emit);
        rendered?.markRendered(props.form.children instanceof Array ? null : props.form.children.currency);
        const label: string | null | undefined = trans(props.form.vars.label || null, props.form.vars.translation_domain);

        return () => h('input', {...widgetAttr.value, value: model.value, title: label});
    },
});

const Layout = defineComponent({
    setup() {
        useRendered()?.hold(form, 'layout');

        return () => null;
    },
});

const model = createModel(form);
const when: DateTimeModel = {date: {year: '2026', month: '1', day: '2'}, time: '10:30'};
const text: string | null | undefined = translate(options.trans, {message: 'm', parameters: {}, domain: 'admin'}, 'messages');

createApp({render: () => h(SymfonyForm, {form, modelValue: model})})
    .use(SymfonyFormVue, {...options, components: {MoneyInput, Layout}})
    .mount('#app');

export {when, text};
