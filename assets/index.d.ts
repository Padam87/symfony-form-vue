import type {App, Component, ComputedRef, InjectionKey, PropType, Ref} from 'vue';

// --- the serialized form view (see FormViewConverter of the bundle) ---

/**
 * A translatable text (TranslatableInterface): a TranslatableMessage translated by the components in its own domain,
 * or a text translated on the server (domain false).
 */
export interface Translatable {
    message: string | null;
    parameters: Record<string, unknown> | unknown[];
    domain: string | false | null;
}

/**
 * A label, help, placeholder or choice label: a translation id (or a text), or a translatable.
 */
export type Text = string | Translatable;

export interface ChoiceView {
    value: string;
    label: Text | false;
    attr: Record<string, unknown> | unknown[];
    label_translation_parameters: Record<string, unknown> | unknown[];
}

export interface ChoiceGroupView {
    label: Text;
    choices: ChoiceView[] | Record<string, ChoiceView>;
}

export type Choice = ChoiceView | ChoiceGroupView;

export interface FormVars {
    id: string;
    name: string;
    full_name: string;
    block_prefixes: string[];
    unique_block_prefix: string;
    compound: boolean;
    required: boolean;
    disabled: boolean;
    valid: boolean;
    submitted: boolean;
    method: string;
    action: string;
    multipart: boolean;
    label: Text | false | null;
    label_format: string | null;
    label_html: boolean;
    label_attr: Record<string, unknown> | unknown[];
    label_translation_parameters: Record<string, unknown> | unknown[];
    help: Text | null;
    help_html: boolean;
    help_attr: Record<string, unknown> | unknown[];
    help_translation_parameters: Record<string, unknown> | unknown[];
    attr: Record<string, unknown> | unknown[];
    attr_translation_parameters: Record<string, unknown> | unknown[];
    row_attr: Record<string, unknown> | unknown[];
    /** false: the texts are not translated (eg. translated on the server, server_side_translation) */
    translation_domain: string | false | null;
    /** the field's own errors */
    errors: { errors: string[] };
    /** not serialized for compound forms with children (compound_data, vue_data), nor without data */
    value?: unknown;
    data?: unknown;
    /** the component rendering the field (the vue_component option) */
    vue_component?: string;

    // input
    type?: string;

    // choice
    choices?: Choice[] | Record<string, Choice>;
    preferred_choices?: Choice[] | Record<string, Choice>;
    choice_translation_domain?: string | false | null;
    multiple?: boolean;
    expanded?: boolean;
    placeholder?: Text | false | null;
    separator?: string | null;
    separator_html?: boolean;

    // date, time, datetime
    widget?: 'single_text' | 'choice' | 'text' | null;
    date_pattern?: string;
    with_minutes?: boolean;
    with_seconds?: boolean;

    // collection
    prototype?: FormView;
    prototype_name?: string;
    allow_add?: boolean;
    allow_delete?: boolean;
    allow_clone?: boolean;
    batch_edit?: boolean;
    batch?: FormView;

    [name: string]: unknown;
}

export interface FormView {
    vars: FormVars;
    /** a list for the forms without named children (an empty array is serialized for an empty object) */
    children: Record<string, FormView> | FormView[];
}

// --- the model (see createModel) ---

/** single_text: 2024-01-31; choice / text widgets: the parts */
export type DateModel = string | { year: string | null; month: string | null; day: string | null } | null;

/** single_text: 13:45 (13:45:00 with seconds); choice / text widgets: the parts */
export type TimeModel = string | { hour: string | null; minute?: string | null; second?: string | null } | null;

/** single_text: 2024-01-31T13:45; date_widget / time_widget: the date and the time */
export type DateTimeModel = string | { date: DateModel; time: TimeModel } | null;

/** an object of the fields, the value of a choice, the (serialized) data or view value of a field */
export type Model = Record<string, any> | string | string[] | number | boolean | null;

export function createModel(form: FormView): Model;
export function hasFieldsModel(form: FormView | null | undefined): boolean;

// --- translation ---

export type Translator = (id: string, parameters: Record<string, unknown> | null, domain?: string) => string;

export function translate(
    trans: Translator | { trans: Translator } | null | undefined,
    text: Text | null | undefined,
    domain: string | false | null | undefined,
    parameters?: Record<string, unknown> | unknown[] | null,
): string | null | undefined;

// --- options ---

export interface Icons {
    add: string;
    remove: string;
    clone: string;
    copyDown: string;
}

/** (form) => component name or null, asked before the built-in resolution */
export type Resolver = (form: FormView) => string | null | undefined;

export interface PluginOptions {
    trans?: Translator | { trans: Translator };
    icons?: Partial<Icons>;
    resolvers?: Resolver[];
    /** registered instead of the built-in components (by name), or extra ones */
    components?: Record<string, Component>;
}

export interface ResolvedOptions {
    trans: Translator | { trans: Translator };
    icons: Icons;
    resolvers: Resolver[];
    components: Record<string, Component>;
}

export const OPTIONS_KEY: InjectionKey<ResolvedOptions>;
export const defaultIcons: Icons;
export function resolveOptions(options?: PluginOptions): ResolvedOptions;

// --- rendered fields (custom layouts) ---

export class RenderedFields {
    constructor(formId: string, parent?: RenderedFields | null);
    readonly formId: string;
    readonly parent: RenderedFields | null;
    readonly isHeld: boolean;
    of(form: FormView | null | undefined): RenderedFields | null;
    isRendered(form: FormView): boolean;
    renderedAlready(form: FormView, source: string): boolean;
    render(form: FormView, source: string): boolean;
    unrender(form: FormView): void;
    /** the component renders the fields itself (like setRendered in twig) */
    markRendered(...forms: (FormView | null | undefined)[]): void;
    unmarkRendered(...forms: (FormView | null | undefined)[]): void;
    /** the rests wait until the component releases them */
    hold(form: FormView, uid: unknown): void;
    release(form: FormView, uid: unknown): void;
}

export const RENDERED_KEY: InjectionKey<RenderedFields>;
export function createRenderedFields(formId: string, parent?: RenderedFields | null): RenderedFields;
/** the rendered fields of the closest tracked SymfonyForm; call it in setup(), data() or created() */
export function useRendered(): RenderedFields | null;

// --- components and composition ---

export function resolveComponent(form: FormView, resolvers?: Resolver[]): string;
export const INPUT_PREFIXES: string[];

export interface SymfonyFieldProps {
    form: FormView;
    modelValue?: any;
    label?: boolean;
}

export const symfonyFieldProps: {
    form: { type: PropType<FormView>; required: true };
    modelValue: { type: PropType<any>; default: null };
    label: { default: true };
};
export const symfonyFieldEmits: ['update:modelValue'];

export function containerAttrOf(vars: FormVars, trans: (text: Text, domain: string | false | null, parameters?: unknown) => unknown): Record<string, unknown>;
export function widgetAttrOf(vars: FormVars, containerAttr: Record<string, unknown>): Record<string, unknown>;

export interface SymfonyFieldApi<M = any> {
    model: Ref<M>;
    containerAttr: ComputedRef<Record<string, unknown>>;
    widgetAttr: ComputedRef<Record<string, unknown>>;
    trans: (text: Text | null | undefined, domain: string | false | null | undefined, parameters?: Record<string, unknown> | unknown[] | null) => string | null | undefined;
    getComponent: (form: FormView) => string;
    rendered: RenderedFields | null;
    options: ResolvedOptions;
}

/** formMixin for the Composition API */
export function useSymfonyField<M = any>(
    props: SymfonyFieldProps,
    emit: (event: 'update:modelValue', value: M) => void,
): SymfonyFieldApi<M>;

/** the Options API mixin of the components (props, model, containerAttr, widgetAttr, getComponent, trans) */
export const formMixin: Component;

export const SymfonyForm: Component;
export const SymfonyRow: Component;
export const SymfonyRest: Component;
export const SymfonyField: Component;
export const SymfonyLabel: Component;
export const SymfonyHelp: Component;
export const SymfonyErrors: Component;
export const SymfonyFieldset: Component;
export const SymfonyInput: Component;
export const SymfonyTextarea: Component;
export const SymfonyCheckbox: Component;
export const SymfonyRadio: Component;
export const SymfonyChoice: Component;
export const SymfonyDate: Component;
export const SymfonyTime: Component;
export const SymfonyDateTime: Component;
export const SymfonyCollection: Component;
export const SymfonyButton: Component;
export const components: Record<string, Component>;

declare const plugin: {
    install(app: App, options?: PluginOptions): void;
};

export default plugin;
