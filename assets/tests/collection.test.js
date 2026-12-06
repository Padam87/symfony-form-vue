import {afterEach, describe, expect, it} from 'vitest';
import {nextTick} from 'vue';
import {createModel} from '../src/index.js';
import {fixture, mountForm, names} from './helpers.js';

afterEach(() => {
    document.body.innerHTML = '';
});

const row = (wrapper, key) => wrapper.find(`[name="order[lines][${key}][qty]"]`).element.closest('tr');
const button = (element, icon) => element.querySelector(`i.${icon.split(' ').pop()}`).closest('button');

describe('SymfonyCollection', () => {
    it('renders the entries, the batch row and the buttons', () => {
        const {wrapper} = mountForm(fixture('order'));
        const rendered = names(wrapper);

        expect(rendered).toEqual(expect.arrayContaining(['order[lines][0][qty]', 'order[lines][1][kind]', 'order[lines][__batch__][qty]', 'order[lines][__batch__][kind]']));
        expect(wrapper.findAll('[name="order[lines][__batch__][kind]"] option[value=""]')).toHaveLength(1);

        const icons = wrapper.findAll('i').map((icon) => icon.attributes('class'));
        expect(icons).toEqual(expect.arrayContaining(['bi bi-copy', 'bi bi-arrow-down-circle', 'bi bi-dash', 'bi bi-plus']));
    });

    it('adds, clones and removes entries without changing the form', async () => {
        const form = fixture('order');
        const keys = Object.keys(form.children.lines.children);
        const {wrapper, state} = mountForm(form);

        button(row(wrapper, 1), 'bi bi-copy').click();
        await nextTick();
        expect(state.model.lines.new_0).toEqual({qty: 5, kind: 'y'});
        expect(wrapper.find('[name="order[lines][new_0][qty]"]').element.value).toBe('5');

        wrapper.find('.bi-plus').element.closest('button').click();
        await nextTick();
        expect(Object.keys(state.model.lines)).toHaveLength(4);

        button(row(wrapper, 0), 'bi bi-dash').click();
        await nextTick();
        expect(state.model.lines).not.toHaveProperty('0');
        expect(names(wrapper)).not.toContain('order[lines][0][qty]');

        expect(Object.keys(state.form.children.lines.children)).toEqual(keys);
    });

    it('copies the batch value to every entry', async () => {
        const {wrapper, state} = mountForm(fixture('order'));
        const batch = wrapper.find('[name="order[lines][__batch__][kind]"]');

        await batch.setValue('x');
        batch.element.closest('td, th').querySelector('button').click();
        await nextTick();

        expect(Object.values(state.model.lines).map((line) => line.kind)).toEqual(['x', 'x']);
        expect(state.model.lines).not.toHaveProperty('__batch__');
    });

    it('resets the entries for a new form (the response of the submit)', async () => {
        const {wrapper, state} = mountForm(fixture('order'));

        button(row(wrapper, 1), 'bi bi-copy').click();
        await nextTick();
        expect(names(wrapper)).toContain('order[lines][new_0][qty]');

        const form = fixture('order');
        state.form = form;
        state.model = createModel(form);
        await nextTick();

        expect(names(wrapper)).toContain('order[lines][0][qty]');
        expect(names(wrapper)).not.toContain('order[lines][new_0][qty]');
    });
});
