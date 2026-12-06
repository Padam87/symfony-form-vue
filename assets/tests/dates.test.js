import {afterEach, describe, expect, it} from 'vitest';
import {createSSRApp, h} from 'vue';
import {renderToString} from 'vue/server-renderer';
import Plugin, {SymfonyForm, createModel} from '../src/index.js';
import {fixture, mountForm} from './helpers.js';

afterEach(() => {
    document.body.innerHTML = '';
});

const ids = (element, selector) => [...element.querySelectorAll(selector)].map((child) => child.id);
const container = (wrapper, name) => wrapper.find(`#f_${name}`).element;

describe('date and time widgets', () => {
    it('renders single_text inputs with the view values', () => {
        const {wrapper, state, warnings} = mountForm(fixture('dates'));
        const input = (name) => wrapper.find(`#f_${name}`);

        expect([input('d_single').attributes('type'), input('d_single').element.value]).toEqual(['date', '2024-01-31']);
        // with seconds (happy-dom drops them from the value of the input, see the server rendering)
        expect([input('t_string').attributes('type'), state.model.t_string]).toEqual(['time', '13:45:00']);
        // in the view time zone
        expect([input('dt_single').attributes('type'), input('dt_single').element.value]).toEqual(['datetime-local', '2024-07-01T00:15']);
        expect(warnings).toEqual([]);
    });

    it('renders the choice and text widgets like bootstrap_5_layout', () => {
        const form = fixture('dates');
        form.children.d_choice.vars.valid = false;
        const {wrapper} = mountForm(form);

        const dChoice = container(wrapper, 'd_choice');
        expect(dChoice.classList).toContain('is-invalid');
        expect(dChoice.querySelector('label[for="f_d_choice_year"]').closest('.visually-hidden')).not.toBeNull();
        // date_pattern order
        expect(ids(dChoice, 'select')).toEqual(['f_d_choice_month', 'f_d_choice_day', 'f_d_choice_year']);

        const dText = container(wrapper, 'd_text');
        expect([...dText.querySelectorAll('input')].map((input) => input.value)).toEqual(['2024', '3', '5']);
        expect(dText.textContent).toContain('.');

        const tChoice = container(wrapper, 't_choice');
        expect(ids(tChoice, 'select')).toEqual(['f_t_choice_hour', 'f_t_choice_minute', 'f_t_choice_second']);
        expect([...tChoice.querySelectorAll('.input-group-text')].map((text) => text.textContent)).toEqual([':', ':']);

        expect(ids(container(wrapper, 't_text'), 'input')).toEqual(['f_t_text_hour', 'f_t_text_minute']);

        // the date parts have no container of their own, the time in the view time zone
        expect(wrapper.find('div#f_dt_parts_date').exists()).toBe(false);
        expect(wrapper.find('select#f_dt_parts_date_year').exists()).toBe(true);
        expect(wrapper.find('#f_dt_parts_time').element.value).toBe('00:30');
    });

    it('builds the model from the view values and the parts', () => {
        const model = createModel(fixture('dates'));

        expect([model.d_single, model.t_string, model.dt_single]).toEqual(['2024-01-31', '13:45:00', '2024-07-01T00:15']);
        expect(model.d_choice).toEqual({year: '2024', month: '2', day: '29'});
        expect(model.dt_parts).toEqual({date: {year: '2025', month: '1', day: '1'}, time: '00:30'});
    });

    it('submits the model the bundle maps back (dates.submit.json)', async () => {
        const {wrapper, state} = mountForm(fixture('dates'));
        const set = (id, value) => wrapper.find(`#f_${id}`).setValue(value);

        await set('d_choice_day', '1');
        await set('t_choice_second', '0');
        await set('dt_parts_date_month', '1');
        await set('dt_parts_time', '09:00');
        await set('dt_single', '2024-01-15T10:00');
        await set('d_single', '2025-05-05');
        await set('pref', 'c');

        // checked by VueFixturesTest::testDatesModelSubmits of the bundle
        expect(JSON.parse(JSON.stringify(state.model))).toEqual(fixture('dates.submit'));
    });
});

describe('preferred choices', () => {
    const options = (select) => [...select.children].flatMap((child) => {
        if (child.tagName === 'OPTGROUP') {
            return [`G:${child.label}`, ...[...child.children].map((option) => option.value)];
        }
        if (child.tagName === 'HR') {
            return ['hr'];
        }

        return [child.disabled ? 'sep' : child.value];
    });

    it('renders the preferred choices first, then a separator', () => {
        const {wrapper} = mountForm(fixture('dates'));

        expect(options(wrapper.find('#f_pref').element)).toEqual(['b', 'sep', 'a', 'b', 'c']);
        // not listed twice in a multiple select
        expect(options(wrapper.find('#f_pref_multi').element)).toEqual(['b', 'sep', 'a', 'c']);
        // groups, html separator
        expect(options(wrapper.find('#f_pref_group').element)).toEqual(['G:G', 'y', 'hr', 'G:G', 'x', 'y', 'z']);
    });

    it('selects the first preferred choice of a required select without placeholder', () => {
        const {wrapper} = mountForm(fixture('dates'));

        expect(wrapper.find('#f_pref').element.value).toBe('b');
    });

    it('renders the same on the server', async () => {
        const form = fixture('dates');
        const app = createSSRApp({render: () => h(SymfonyForm, {form, modelValue: createModel(form)})});
        app.use(Plugin, {trans: (id) => id});
        const element = document.createElement('div');
        element.innerHTML = await renderToString(app);

        expect(options(element.querySelector('#f_pref_group'))).toEqual(['G:G', 'y', 'hr', 'G:G', 'x', 'y', 'z']);
        expect(element.querySelector('#f_dt_single').getAttribute('value')).toBe('2024-07-01T00:15');
        expect(element.querySelector('#f_t_string').getAttribute('value')).toBe('13:45:00');
    });
});
