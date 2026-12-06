import { defineStore } from "pinia";

/**
 * The rendered fields of the forms with a custom layout (SymfonyForm with a fields slot), like the rendered flag of the
 * form views in twig: SymfonyRest renders the fields not rendered (nor marked) by the layout.
 *
 * The fields are stored by their id for the id of their form (a field id starts with the id of its form).
 */
export const renderedStore = defineStore('symfony_form_rendered', {
    state: () => ({
        // form id => ids of the rendered fields (the widgets rendered by SymfonyField)
        forms: {},
        // form id => ids of the fields marked rendered (by a component, or claimed by a rest), the rests skip them
        marks: {},
        // form id => uids of the components (layouts) loading their fields, the rests wait for them
        holds: {},
    }),
    getters: {
        formOf: (state) => (id) => {
            return Object.keys(state.forms)
                .filter(formId => id === formId || id.startsWith(formId + '_'))
                .sort((a, b) => b.length - a.length)[0] ?? null;
        },
        isHeld: (state) => (formId) => (state.holds[formId] ?? []).length > 0,
        /**
         * Rendered or marked: the field, or all of its children (a compound field rendered by parts).
         */
        isRendered(state) {
            const isRendered = (form) => {
                const formId = this.formOf(form.vars.id);

                if (formId !== null && (state.forms[formId].includes(form.vars.id) || state.marks[formId].includes(form.vars.id))) {
                    return true;
                }

                const children = Object.values(form.children ?? {});

                return children.length > 0 && children.every(isRendered);
            };

            return isRendered;
        },
    },
    actions: {
        open(formId) {
            this.forms[formId] = [];
            this.marks[formId] = [];
            this.holds[formId] = [];
        },
        close(formId) {
            delete this.forms[formId];
            delete this.marks[formId];
            delete this.holds[formId];
        },
        /**
         * The field is rendered already (with a warning), eg. a row checks before rendering its widget.
         */
        renderedAlready(form, source) {
            const formId = this.formOf(form.vars.id);

            if (formId === null || !this.forms[formId].includes(form.vars.id)) {
                return false;
            }

            console.warn(`symfony_form: "${form.vars.full_name}" is rendered already, it is not rendered again (by ${source}).`);

            return true;
        },
        /**
         * The widget of a field is rendered once: false (with a warning) when it is rendered already.
         * Fields of untracked forms are always rendered.
         */
        render(form, source) {
            if (this.renderedAlready(form, source)) {
                return false;
            }

            const formId = this.formOf(form.vars.id);

            if (formId !== null) {
                this.forms[formId].push(form.vars.id);
            }

            return true;
        },
        unrender(form) {
            const formId = this.formOf(form.vars.id);

            if (formId !== null) {
                this.forms[formId] = this.forms[formId].filter(id => id !== form.vars.id);
            }
        },
        /**
         * Fields a component takes care of without SymfonyRow / SymfonyField (eg. its own inputs, or a field shown only sometimes),
         * like setRendered in twig: the rests do not render them, SymfonyRow / SymfonyField still do.
         */
        markRendered(...forms) {
            forms.filter(form => form).forEach(form => {
                const formId = this.formOf(form.vars.id);

                if (formId !== null && !this.marks[formId].includes(form.vars.id)) {
                    this.marks[formId].push(form.vars.id);
                }
            });
        },
        unmarkRendered(...forms) {
            forms.filter(form => form).forEach(form => {
                const formId = this.formOf(form.vars.id);

                if (formId !== null) {
                    this.marks[formId] = this.marks[formId].filter(id => id !== form.vars.id);
                }
            });
        },
        /**
         * The rests of the form wait until the component (its uid) releases them, eg. while a layout waits for its data,
         * so they do not render its fields meanwhile.
         */
        hold(form, uid) {
            const formId = this.formOf(form.vars.id);

            if (formId !== null && !this.holds[formId].includes(uid)) {
                this.holds[formId].push(uid);
            }
        },
        release(form, uid) {
            const formId = this.formOf(form.vars.id);

            if (formId !== null) {
                this.holds[formId] = this.holds[formId].filter(holder => holder !== uid);
            }
        },
    },
});
