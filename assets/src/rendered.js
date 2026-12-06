import { inject, reactive } from 'vue';

export const RENDERED_KEY = Symbol('symfony_form_rendered');

/**
 * The rendered fields of a form with a custom layout (SymfonyForm with a fields slot), like the rendered flag of the
 * form views in twig: SymfonyRest renders the fields not rendered (nor marked) by the layout.
 *
 * Each tracked SymfonyForm provides its own (no global store: nothing is shared between the requests of a server
 * renderer). A field belongs to the closest form whose id its id starts with (a field id starts with the id of its form).
 */
export class RenderedFields {
    constructor(formId, parent = null) {
        this.formId = formId;
        this.parent = parent;
        // the ids of the rendered fields (the widgets rendered by SymfonyField)
        this.rendered = new Set();
        // the ids of the fields marked rendered (by a component, or claimed by a rest), the rests skip them
        this.marks = new Set();
        // the uids of the components (layouts) loading their fields, the rests wait for them
        this.holds = new Set();
    }

    /**
     * The fields of the form (the closest tracked form of the field), null for the fields of untracked forms.
     */
    of(form) {
        const id = form?.vars.id ?? '';

        for (let fields = this; fields; fields = fields.parent) {
            if (id === fields.formId || id.startsWith(fields.formId + '_')) {
                return fields;
            }
        }

        return null;
    }

    get isHeld() {
        return this.holds.size > 0;
    }

    /**
     * Rendered or marked: the field, or all of its children (a compound field rendered by parts).
     */
    isRendered(form) {
        const fields = this.of(form);

        if (fields && (fields.rendered.has(form.vars.id) || fields.marks.has(form.vars.id))) {
            return true;
        }

        const children = Object.values(form.children ?? {});

        return children.length > 0 && children.every(child => this.isRendered(child));
    }

    /**
     * The field is rendered already (with a warning), eg. a row checks before rendering its widget.
     */
    renderedAlready(form, source) {
        if (!this.of(form)?.rendered.has(form.vars.id)) {
            return false;
        }

        console.warn(`symfony_form: "${form.vars.full_name}" is rendered already, it is not rendered again (by ${source}).`);

        return true;
    }

    /**
     * The widget of a field is rendered once: false (with a warning) when it is rendered already.
     * Fields of untracked forms are always rendered.
     */
    render(form, source) {
        if (this.renderedAlready(form, source)) {
            return false;
        }

        this.of(form)?.rendered.add(form.vars.id);

        return true;
    }

    unrender(form) {
        this.of(form)?.rendered.delete(form.vars.id);
    }

    /**
     * Fields a component takes care of without SymfonyRow / SymfonyField (eg. its own inputs, or a field shown only
     * sometimes), like setRendered in twig: the rests do not render them, SymfonyRow / SymfonyField still do.
     */
    markRendered(...forms) {
        forms.filter(form => form).forEach(form => this.of(form)?.marks.add(form.vars.id));
    }

    unmarkRendered(...forms) {
        forms.filter(form => form).forEach(form => this.of(form)?.marks.delete(form.vars.id));
    }

    /**
     * The rests of the form wait until the component (its uid) releases them, eg. while a layout waits for its data,
     * so they do not render its fields meanwhile. On the server the rest of a held form is not rendered.
     */
    hold(form, uid) {
        this.of(form)?.holds.add(uid);
    }

    release(form, uid) {
        this.of(form)?.holds.delete(uid);
    }
}

export function createRenderedFields(formId, parent = null) {
    return reactive(new RenderedFields(formId, parent));
}

/**
 * The rendered fields of the closest tracked SymfonyForm (null outside of one). Call it in setup(), data() or created()
 * (like inject), keep it for later (eg. a release after loading):
 *
 *   created() {
 *       this.rendered = useRendered();
 *       this.rendered?.markRendered(this.form.children.items);
 *   }
 */
export function useRendered() {
    return inject(RENDERED_KEY, null);
}
