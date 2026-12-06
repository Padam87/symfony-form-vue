import {afterEach, describe, expect, it} from 'vitest';
import {computed, h, nextTick} from 'vue';
import {SymfonyRow, symfonyFieldEmits, symfonyFieldProps, useSymfonyField} from '../src/index.js';
import {fixture, mountForm, names} from './helpers.js';

afterEach(() => {
    document.body.innerHTML = '';
});

describe('useSymfonyField', () => {
    it('works like the mixin in a Composition API component', async () => {
        const form = fixture('order');
        form.children.name.vars.errors = {errors: ['Too short']};
        form.children.name.vars.valid = false;
        form.children.name.vars.attr = {placeholder: 'ph.name', class: 'x'};
        form.children.name.vars.vue_component = 'MyInput';

        let api;
        const MyInput = {
            props: symfonyFieldProps,
            emits: symfonyFieldEmits,
            setup(props, {emit}) {
                api = useSymfonyField(props, emit);
                const upper = computed(() => String(api.model.value ?? '').toUpperCase());

                return () => h('input', {name: props.form.vars.full_name, value: upper.value, ...api.widgetAttr.value});
            },
        };
        // a layout marking a field through the rendered fields of the composable
        const Layout = {
            props: ['form', 'model'],
            setup(props) {
                const {rendered} = useSymfonyField({form: props.form, modelValue: props.model}, () => {});
                rendered.markRendered(props.form.children.note);

                return () => h(SymfonyRow, {form: props.form.children.name, modelValue: props.model.name, 'onUpdate:modelValue': (value) => {
                    props.model.name = value;
                }});
            },
        };

        const {wrapper, state, warnings} = mountForm(form, {
            options: {trans: (id) => `[${id}]`, components: {MyInput}},
            slots: (state) => ({fields: () => [h(Layout, {form: state.form, model: state.model})]}),
        });
        const input = wrapper.find('input[name="order[name]"]');

        expect(input.attributes()).toMatchObject({
            class: 'x is-invalid',
            'aria-invalid': 'true',
            'aria-describedby': 'order_name_help order_name_error1',
            placeholder: '[ph.name]',
        });
        expect(input.element.value).toBe('BOB');

        api.model.value = 'alice';
        await nextTick();
        expect(state.model.name).toBe('alice');

        state.model = {...state.model, name: 'carol'};
        await nextTick();
        expect(api.model.value).toBe('carol');
        expect(input.element.value).toBe('CAROL');

        expect(api.trans('x', 'messages')).toBe('[x]');
        expect(api.getComponent(form.children.qty)).toBe('SymfonyInput');
        expect(names(wrapper)).not.toContain('order[note]');
        expect(names(wrapper)).toContain('order[qty]');
        expect(warnings).toEqual([]);
    });
});
