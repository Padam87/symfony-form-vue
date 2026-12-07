import {afterEach, describe, expect, it} from 'vitest';
import {h, nextTick, reactive} from 'vue';
import {mount} from '@vue/test-utils';
import Plugin, {SymfonyForm, createModel} from '../src/index.js';
import {fixture, mountForm} from './helpers.js';

afterEach(() => {
    document.body.innerHTML = '';
});

describe('the model binding', () => {
    it('changes the nested models in place, only the form emits the change', async () => {
        const {wrapper, state} = mountForm(fixture('order'));
        const address = state.model.address;
        const nested = ['SymfonyFieldset', 'SymfonyCollection', 'SymfonyRow', 'SymfonyField']
            .flatMap((name) => wrapper.findAllComponents({name}));
        const emitted = () => nested.filter((component) => component.emitted('update:modelValue')).length;
        const form = wrapper.findComponent({name: 'SymfonyForm'});

        await wrapper.find('[name="order[address][city]"]').setValue('Szeged');
        await wrapper.find('[name="order[lines][1][qty]"]').setValue('7');

        expect(state.model.address).toBe(address);
        expect(state.model.address.city).toBe('Szeged');
        expect(state.model.lines[1].qty).toBe(7);
        // the row and the field of the city, the field of the qty (a cell of the collection) pass the new value up, the forms
        // above them do not
        expect(emitted()).toBe(3);
        expect(form.emitted('update:modelValue')).toHaveLength(2);
    });

    it('takes a new model of the parent', async () => {
        const {wrapper, state} = mountForm(fixture('order'));

        state.model = {...createModel(fixture('order')), address: {city: 'Pécs', zip: '7600'}};
        await nextTick();

        expect(wrapper.find('[name="order[address][city]"]').element.value).toBe('Pécs');

        await wrapper.find('[name="order[address][city]"]').setValue('Győr');
        expect(state.model.address.city).toBe('Győr');
    });

    it('completes a partial model with the models the components create', async () => {
        const {wrapper, state} = mountForm(fixture('order'), {model: {name: 'Bob'}});

        expect(state.model.address).toEqual({city: null, zip: null});
        expect(state.model.tags).toEqual(['b']);

        await wrapper.find('[name="order[address][city]"]').setValue('Eger');
        expect(state.model.address.city).toBe('Eger');
    });

    it('emits the changes of a model that is not reactive', async () => {
        const form = fixture('order');
        const model = createModel(form);
        const events = [];
        const wrapper = mount({render: () => h(SymfonyForm, {form, modelValue: model, 'onUpdate:modelValue': (value) => events.push(value)})}, {
            global: {plugins: [[Plugin, {trans: (id) => id}]]},
            attachTo: document.body,
        });

        await wrapper.find('[name="order[lines][0][qty]"]').setValue('3');

        expect(model.lines[0].qty).toBe(3);
        expect(events).toHaveLength(1);
        expect(events[0].lines[0].qty).toBe(3);
    });

    it('keeps a reactive model of the app (eg. a store)', async () => {
        const store = reactive({order: createModel(fixture('order'))});
        const wrapper = mount({render: () => h(SymfonyForm, {form: fixture('order'), modelValue: store.order})}, {
            global: {plugins: [[Plugin, {trans: (id) => id}]]},
            attachTo: document.body,
        });

        await wrapper.find('[name="order[address][zip]"]').setValue('1011');
        expect(store.order.address.zip).toBe('1011');

        store.order.name = 'Dora';
        await nextTick();
        expect(wrapper.find('[name="order[name]"]').element.value).toBe('Dora');
    });
});
