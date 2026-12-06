import {afterEach, describe, expect, it} from 'vitest';
import {createSSRApp, h, reactive} from 'vue';
import {renderToString} from 'vue/server-renderer';
import Plugin, {SymfonyForm, SymfonyRow, createModel, useRendered} from '../src/index.js';
import {fixture, mountForm, names} from './helpers.js';

afterEach(() => {
    document.body.innerHTML = '';
});

const htmlNames = (html) => [...html.matchAll(/<(?:input|select|textarea|button)[^>]*\sname="([^"]+)"/g)]
    .map((match) => match[1])
    .filter((name) => !name.endsWith('[]'));

const ssr = async (fields) => {
    const form = fixture('order');
    const model = reactive(createModel(form));
    const warnings = [];
    const app = createSSRApp({render: () => h(SymfonyForm, {form, modelValue: model}, {fields: () => fields(form, model)})});
    app.use(Plugin, {trans: (id) => id});
    app.config.warnHandler = (message) => warnings.push(message);
    const html = await renderToString(app);

    return {html, names: htmlNames(html), warnings};
};

const layout = (form, model) => [
    h(SymfonyRow, {form: form.children.name, modelValue: model.name}),
    h(SymfonyRow, {form: form.children.email, modelValue: model.email}),
];

const Marking = {props: ['form'], created() {
    useRendered().markRendered(this.form.children.note);
}, render: () => h('div')};

const Holding = {props: ['form'], created() {
    useRendered().hold(this.form, 'x');
}, render: () => h('div')};

describe('SymfonyRest', () => {
    it('renders the fields not rendered by the layout, after it', () => {
        const {wrapper, warnings} = mountForm(fixture('order'), {slots: (state) => ({fields: () => layout(state.form, state.model)})});
        const rendered = names(wrapper);

        expect(rendered.slice(0, 2)).toEqual(['order[name]', 'order[email]']);
        expect(rendered).toEqual(expect.arrayContaining(['order[qty]', 'order[save]', 'order[lines][0][qty]']));
        expect(new Set(rendered).size).toBe(rendered.length);
        expect(warnings).toEqual([]);
    });

    it('skips the marked fields, waits for the held forms', () => {
        let wrapper = mountForm(fixture('order'), {slots: (state) => ({fields: () => [h(Marking, {form: state.form})]})}).wrapper;
        expect(names(wrapper)).not.toContain('order[note]');
        expect(names(wrapper)).toContain('order[name]');
        wrapper.unmount();

        wrapper = mountForm(fixture('order'), {slots: (state) => ({fields: () => [h(Holding, {form: state.form})]})}).wrapper;
        expect(names(wrapper)).toEqual([]);
    });
});

describe('server side rendering', () => {
    it('renders the rest on the server', async () => {
        const {names: rendered, warnings} = await ssr(layout);

        expect(rendered.slice(0, 2)).toEqual(['order[name]', 'order[email]']);
        expect(rendered).toEqual(expect.arrayContaining(['order[qty]', 'order[save]', 'order[lines][0][qty]']));
        expect(new Set(rendered).size).toBe(rendered.length);
        expect(warnings).toEqual([]);
    });

    it('skips the marked fields, no rest for the held forms', async () => {
        const marked = await ssr((form) => [h(Marking, {form})]);
        expect(marked.names).not.toContain('order[note]');
        expect(marked.names).toContain('order[name]');

        expect((await ssr((form) => [h(Holding, {form})])).names).toEqual([]);
    });

    it('does not share the tracking between the requests', async () => {
        const [a, b] = await Promise.all([
            ssr((form, model) => [h(SymfonyRow, {form: form.children.name, modelValue: model.name})]),
            ssr(() => []),
        ]);

        expect(a.names.filter((name) => name === 'order[name]')).toHaveLength(1);
        expect(b.names).toContain('order[name]');
    });

    it('hydrates without mismatches', async () => {
        const {html} = await ssr(layout);
        const form = fixture('order');
        const model = reactive(createModel(form));
        const warnings = [];
        const container = document.createElement('div');
        container.innerHTML = html;
        document.body.appendChild(container);

        const app = createSSRApp({render: () => h(SymfonyForm, {form, modelValue: model}, {fields: () => layout(form, model)})});
        app.use(Plugin, {trans: (id) => id});
        app.config.warnHandler = (message) => warnings.push(message);
        const consoleError = console.error;
        console.error = (...args) => warnings.push(args.join(' '));
        try {
            app.mount(container);
        } finally {
            console.error = consoleError;
        }

        expect(warnings).toEqual([]);
        expect(htmlNames(container.innerHTML)).toEqual(htmlNames(html));
    });
});
