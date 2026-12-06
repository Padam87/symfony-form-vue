import {afterEach, describe, expect, it} from 'vitest';
import {h, nextTick} from 'vue';
import {fixture, mountForm, names} from './helpers.js';

afterEach(() => {
    document.body.innerHTML = '';
});

describe('SymfonyForm', () => {
    it('renders every field once, like the form theme', () => {
        const {wrapper, warnings} = mountForm(fixture('order'));
        const rendered = names(wrapper);

        expect(new Set(rendered).size).toBe(rendered.length);
        expect(rendered).toEqual(expect.arrayContaining(['order[name]', 'order[qty]', 'order[lines][0][qty]', 'order[address][city]', 'order[save]']));
        expect(wrapper.find('form').attributes()).toMatchObject({name: 'order', method: 'post', id: 'order'});
        expect(warnings).toEqual([]);
    });

    it('renders the rows like bootstrap_5_layout', () => {
        const {wrapper} = mountForm(fixture('order'));
        const name = wrapper.find('#order_name');

        expect(name.element.closest('.mb-3')).not.toBeNull();
        expect(wrapper.find('label[for="order_name"]').text()).toBe('order.name');
        expect(name.classes()).toContain('form-control');
        expect(name.attributes('placeholder')).toBe('ph.name');
        expect(name.attributes('aria-describedby')).toBe('order_name_help');
        expect(wrapper.find('#order_name_help').text()).toBe('help.name');
        // label_html
        expect(wrapper.find('label[for="order_note"]').html()).toContain('<b>Note</b>');
        expect(wrapper.find('button[name="order[save]"]').classes()).toContain('btn-primary');
    });

    it('binds the model both ways', async () => {
        const {wrapper, state} = mountForm(fixture('order'));
        const name = wrapper.find('#order_name');

        expect(name.element.value).toBe('Bob');

        await name.setValue('Alice');
        expect(state.model.name).toBe('Alice');

        state.model = {...state.model, name: 'Carol'};
        await nextTick();
        expect(name.element.value).toBe('Carol');

        await wrapper.find('#order_tags_0').setValue(true);
        expect(state.model.tags).toEqual(expect.arrayContaining(['a', 'b']));

        await wrapper.find('#order_kind').setValue('z');
        expect(state.model.kind).toBe('z');
    });

    it('renders the errors', () => {
        const form = fixture('order');
        form.vars.errors = {errors: ['The CSRF token is invalid.']};
        form.children.name.vars.errors = {errors: ['Too short']};
        form.children.name.vars.valid = false;

        const {wrapper} = mountForm(form);
        const name = wrapper.find('#order_name');

        expect(wrapper.find('.alert').text()).toContain('The CSRF token is invalid.');
        expect(name.classes()).toContain('is-invalid');
        expect(name.attributes('aria-invalid')).toBe('true');
        expect(name.attributes('aria-describedby')).toBe('order_name_help order_name_error1');
        expect(wrapper.find('#order_name_error1').text()).toBe('Too short');
    });

    it('resolves the components: vue_component, the resolvers', () => {
        const widget = (tag) => ({props: ['form'], render() {
            return h(tag, {name: this.form.vars.full_name});
        }});
        const {wrapper} = mountForm(fixture('order'), {
            options: {
                components: {MyWidget: widget('my-widget'), MyEmail: widget('my-email')},
                resolvers: [(form) => (form.vars.block_prefixes.includes('email') ? 'MyEmail' : null)],
            },
        });

        expect(wrapper.find('my-widget').attributes('name')).toBe('order[custom]');
        expect(wrapper.find('my-email').attributes('name')).toBe('order[email]');
    });

    it('replaces a built-in component everywhere (components option)', () => {
        const tag = (name) => ({props: ['form'], render() {
            return h(name, {name: this.form.vars.full_name});
        }});
        const {wrapper} = mountForm(fixture('order'), {
            options: {components: {SymfonyLabel: tag('my-label'), SymfonyErrors: tag('my-errors'), SymfonyCheckbox: tag('my-checkbox'), SymfonyTime: tag('my-time')}},
        });
        const by = (name) => wrapper.findAll(name).map((element) => element.attributes('name'));

        // rows, embedded forms, collection headers
        expect(by('my-label')).toEqual(expect.arrayContaining(['order[name]', 'order[address][city]', 'order[lines][__name__][qty]']));
        expect(by('my-errors')).toEqual(expect.arrayContaining(['order', 'order[name]']));
        expect(by('my-checkbox')).toEqual(expect.arrayContaining(['order[tags][]']));
        expect(by('my-time')).toEqual(['order[when][time]']);
    });
});
