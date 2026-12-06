import {afterEach, describe, expect, it} from 'vitest';
import {translate} from '../src/index.js';
import {fixture, mountForm} from './helpers.js';

afterEach(() => {
    document.body.innerHTML = '';
});

const trans = (id, parameters, domain) => `${domain}:${id}${parameters && Object.keys(parameters).length ? JSON.stringify(parameters) : ''}`;

describe('translate', () => {
    it('translates the ids in the domain of the form', () => {
        expect(translate(trans, 'label', 'forms')).toBe('forms:label');
        expect(translate({trans}, 'label', 'forms', {n: 1})).toBe('forms:label{"n":1}');
    });

    it('does not translate without a domain (false) or a text', () => {
        expect(translate(trans, 'Label', false)).toBe('Label');
        expect(translate(trans, null, 'forms')).toBeNull();
    });

    it('translates the translatables in their own domain', () => {
        expect(translate(trans, {message: 'm', parameters: {x: 1}, domain: 'admin'}, 'forms')).toBe('admin:m{"x":1}');
        // translated on the server
        expect(translate(trans, {message: 'Done', parameters: [], domain: false}, 'forms')).toBe('Done');
    });

    it('translates the texts of the components', () => {
        const form = fixture('order');
        form.children.name.vars.translation_domain = 'forms';
        form.children.email.vars.label = {message: 'email.label', parameters: [], domain: 'admin'};
        form.children.qty.vars.translation_domain = false;
        form.children.qty.vars.label = 'Quantity';

        const {wrapper} = mountForm(form, {options: {trans}});

        expect(wrapper.find('label[for="order_name"]').text()).toBe('forms:order.name');
        expect(wrapper.find('label[for="order_email"]').text()).toBe('admin:email.label');
        expect(wrapper.find('label[for="order_qty"]').text()).toBe('Quantity');
    });
});
