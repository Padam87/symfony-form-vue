import fs from 'node:fs';
import path from 'node:path';
import {h, reactive} from 'vue';
import {mount} from '@vue/test-utils';
import Plugin, {SymfonyForm, createModel} from '../src/index.js';

/**
 * A form serialized by the bundle (see VueFixtures of the bundle), a fresh copy.
 */
export function fixture(name) {
    return JSON.parse(fs.readFileSync(path.join(import.meta.dirname, 'fixtures', `${name}.json`), 'utf8'));
}

/**
 * SymfonyForm of the form with its model in a reactive state (v-model), the Vue warnings collected.
 * slots: the slots of the form, or a function of the state returning them.
 */
export function mountForm(form, {options = {}, slots = undefined, model = undefined} = {}) {
    const state = reactive({form, model: model ?? createModel(form)});
    const warnings = [];
    const wrapper = mount({
        render: () => h(SymfonyForm, {
            form: state.form,
            modelValue: state.model,
            'onUpdate:modelValue': (value) => {
                state.model = value;
            },
        }, typeof slots === 'function' ? slots(state) : slots),
    }, {
        global: {
            plugins: [[Plugin, {trans: (id) => id, ...options}]],
            config: {warnHandler: (message) => warnings.push(message)},
        },
        attachTo: document.body,
    });

    return {wrapper, state, warnings};
}

/**
 * The names of the rendered inputs, selects, textareas and buttons (not the [] of the multiple choices).
 */
export function names(wrapper) {
    return wrapper.findAll('input, select, textarea, button')
        .map((element) => element.attributes('name'))
        .filter((name) => name && !name.endsWith('[]'));
}

export const flush = () => new Promise((resolve) => setTimeout(resolve, 0));
