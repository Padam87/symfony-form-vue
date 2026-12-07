# Symfony Form Vue

[![CI](https://github.com/Padam87/symfony-form-vue/actions/workflows/ci.yml/badge.svg)](https://github.com/Padam87/symfony-form-vue/actions/workflows/ci.yml)

Render Symfony forms with Vue 3: the bundle serializes the form views to JSON, the Vue components render them like the
Twig form theme does (rows, labels, widgets, helps, errors).

The repository holds two packages:

| Package | Where | What |
|---|---|---|
| `padam87/symfony-form-vue` (composer) | repository root (`src/`) | Symfony bundle: the serialization of the form views (JMS or Symfony Serializer), a form response helper, form type extensions, a translation extractor |
| `@padam87/symfony-form-vue` (npm) | `assets/` | Vue 3 plugin and components |

The npm package ships inside the composer package, so an app installs it from `vendor/` (like the Symfony UX packages),
and both always come from the same version.

## Installation

### Bundle

```json
// composer.json
"repositories": [
    { "type": "vcs", "url": "https://github.com/Padam87/symfony-form-vue.git" }
],
"require": {
    "padam87/symfony-form-vue": "dev-main"
}
```

With Symfony Flex the recipe registers the bundle, creates `config/packages/padam87_symfony_form_vue.yaml` and (with
Webpack Encore or Vite, a `package.json`) adds the npm package and `vue` to the `package.json` of the app. Until the
recipe is in [symfony/recipes-contrib](https://github.com/symfony/recipes-contrib) (it is in `recipe/`), Flex only
registers the bundle and adds the npm package; without Flex register the bundle yourself:

```php
// config/bundles.php
Padam87\SymfonyFormVueBundle\Padam87SymfonyFormVueBundle::class => ['all' => true],
```

The form views are serialized by the Symfony Serializer (`symfony/serializer`, a normalizer) or the JMS Serializer
(`jms/serializer-bundle`, a handler), whichever the app uses. With JMS serialize the nulls: the components expect the
null vars (eg. `placeholder`, `data`); the Symfony Serializer keeps them.

```yaml
# config/packages/jms_serializer.yaml
jms_serializer:
    default_context:
        serialization:
            serialize_null: true
```

### Vue package

Flex adds it to the `package.json` of the app (the `symfony-ux` keyword of the composer package), or add it yourself:

```json
// package.json
"dependencies": {
    "@padam87/symfony-form-vue": "file:vendor/padam87/symfony-form-vue/assets"
}
```

The package is plain ES modules and `.vue` single file components (no build step), the app's bundler (Webpack Encore
with `vue-loader`, Vite) compiles them. Peer dependency: `vue` ^3.4.

```js
import { createApp } from 'vue';
import SymfonyForm from '@padam87/symfony-form-vue';

const app = createApp(App);

app.use(SymfonyForm, {
    trans: (id, parameters, domain) => translator.trans(id, parameters, domain),
});
```

## Usage

The controller answers the serialized form view (`FormResponder`), the component renders it:

```php
use Padam87\SymfonyFormVueBundle\Http\FormResponder;

#[Route('/profile', methods: ['GET', 'POST'])]
public function profile(Request $request, FormResponder $responder): Response
{
    $form = $this->createForm(ProfileType::class, $this->getUser());
    $form->handleRequest($request); // or $form->submit($request->toArray()) for a json body

    if ($form->isSubmitted() && $form->isValid()) {
        // ...
    }

    if (!$responder->wantsJson($request)) {
        return $this->render('profile.html.twig'); // the page of the Vue app
    }

    return $responder->respond($form, ['title' => 'Profile']);
}
```

`respond()` answers `{form, ...extra}` (`form` is the serialized view): 422 for a submitted, invalid form, 200
otherwise (or the `status` argument), `Vary: Accept` (the same url serves the html page and the json). `data: false`
serializes no data (see [Serializer](#serializer)). `wantsJson()`: the request prefers json (`Accept`, or the `_format`
of the route). The responder serializes with the configured `serializer` (JMS when JMSSerializerBundle is enabled, the
Symfony Serializer otherwise).

```vue
<template>
    <SymfonyForm v-if="form" :form="form" v-model="model" @submit.prevent="submit">
        <template #after>
            <button type="submit" class="btn btn-primary">Save</button>
        </template>
    </SymfonyForm>
</template>

<script>
import { createModel } from '@padam87/symfony-form-vue';

export default {
    data: () => ({ form: null, model: null }),
    async created() {
        this.form = await (await fetch('/profile')).json();
        this.model = createModel(this.form);
    },
    methods: {
        submit(event) {
            // the model (json), or new FormData(event.target) (the form data, eg. with files)
        },
    },
};
</script>
```

### The model

`createModel(form)` builds the model of a form: an object of its fields, the value of a choice, the (serialized) data of
the other fields. Dates and times have their view value, the format they are submitted in: `2024-01-31`, `13:45`,
`2024-01-31T13:45` (single_text), `{year, month, day}`, `{hour, minute}`, `{date, time}` (the choice and text widgets).
The form converts them (`view_timezone`, `input`), the browser does not. Every component takes and emits its part of the model (`v-model`), so the model of `SymfonyForm` is the
data of the whole form, it can be posted as json (`$form->submit($request->toArray())`). The inputs carry their names too,
the form can be posted as form data as well.

The model of a form or a collection is one object, shared by the components: a field changes it in place, so the forms
above it do not watch it deeply (a change does not walk the whole model at every level). `SymfonyForm` emits
`update:modelValue` for every change, the components pass up only the models they replace. A custom component may
change its object model in place or replace it, both reach the parent. A model the parent does not have (a partial
model) is created by the component and emitted at once.

### Custom layouts

Without a `fields` slot `SymfonyForm` renders a row of every field. With a `fields` slot the fields are rendered by the
slot, the ones it does not render are rendered at the end (`SymfonyRest`, like `form_end` in Twig, eg. the `_token`):

```vue
<SymfonyForm :form="form" v-model="model">
    <template #fields>
        <div class="row">
            <SymfonyRow class="col-6" :form="form.children.firstName" v-model="model.firstName" />
            <SymfonyRow class="col-6" :form="form.children.lastName" v-model="model.lastName" />
        </div>
    </template>
</SymfonyForm>
```

The rendered fields are tracked by the form: a `SymfonyForm` with a `fields` slot provides its `RenderedFields` to the
components in it, `useRendered()` gets it (in `setup()`, `data()` or `created()`, like `inject`; keep it for later):

- `markRendered(...fields)` / `unmarkRendered(...fields)`: the component renders the fields itself (like `setRendered()` in Twig)
- `hold(form, uid)` / `release(form, uid)`: the rest waits, eg. while the layout loads its data

```js
import { useRendered } from '@padam87/symfony-form-vue';

export default {
    props: ['form'],
    created() {
        this.rendered = useRendered();
        this.rendered.markRendered(this.form.children.items);
        this.rendered.hold(this.form, this.$.uid);
        loadVats().then(() => this.$nextTick(() => this.rendered.release(this.form, this.$.uid)));
    },
};
```

The rest is collected when it is created, after the fields of the slot, on the server too: server rendered forms have
their rest (eg. the `_token`) and hydrate. Like in Twig, a field rendered after the rest is rendered by the rest (mark it
rendered). The rest of a held form is not rendered on the server, the client renders it after the release.

### Components

| Component | Renders | Block prefix |
|---|---|---|
| `SymfonyForm` | the `<form>`, its errors, the rows (or the `fields` slot), the rest | |
| `SymfonyRow` | label, widget, help, errors (`form_row`) | |
| `SymfonyField` | the widget, resolved by the block prefixes (`form_widget`) | |
| `SymfonyRest` | the rows not rendered yet (`form_rest`) | |
| `SymfonyLabel`, `SymfonyHelp`, `SymfonyErrors` | `form_label`, `form_help`, `form_errors` | |
| `SymfonyButton` | button, submit, reset | `button` |
| `SymfonyChoice` | native select (groups as optgroups, the preferred choices first) or checkboxes / radios when expanded | `choice` |
| `SymfonyCollection` | a table of the entries: add, remove, clone, batch edit | `collection` |
| `SymfonyDateTime` | a `datetime-local` input, or the date and time widgets | `datetime` |
| `SymfonyDate`, `SymfonyTime` | a `date` / `time` input (single_text), or the selects / inputs of the parts (choice, text) | `date`, `time` |
| `SymfonyRadio`, `SymfonyCheckbox`, `SymfonyTextarea` | | `radio`, `checkbox`, `textarea` |
| `SymfonyInput` | input of the type of the field | `text`, `email`, `integer`, `number`, `hidden`, `password`, `url`, ... |
| `SymfonyFieldset` | the rows of a compound field (`form_widget_compound`) | anything else |

The markup is the one of Symfony's `bootstrap_5_layout.html.twig`:

- rows are `mb-3` divs (`row_attr.class` instead), compound fields are fieldsets with a `col-form-label` legend,
  hidden fields have no row, buttons no label; `form-floating` rows put the label after the widget
- checkboxes and radio buttons are `form-check`s of the input and its label (`checkbox-inline` / `radio-inline` /
  `checkbox-switch` label classes, `btn-check` inputs)
- widgets get `is-invalid`, `aria-invalid` and `aria-describedby` (help, errors); money and percent fields an
  `input-group`; color and range inputs `form-control-color` / `form-range`
- helps are `form-text mb-0 help-text`, errors `invalid-feedback d-block` (an `alert alert-danger` for the form itself)
- submit buttons are `btn-primary`, the other buttons `btn-secondary` by default
- methods other than GET and POST are sent as POST with a `_method` field

The collection is not in the theme (Twig renders its entries as rows with a `data-prototype`): it is a `table` of the
entries, with clone / remove buttons and an add button below. With `batch_edit` the first row of the table is the batch
row, the button under each of its fields copies the value to every entry. The component keeps the entries itself (the
`form` prop is not changed), a new `form` (eg. the response of the submit) replaces them.

### Plugin options

```js
app.use(SymfonyForm, {
    // translator of the labels, helps, placeholders, choices: (id, parameters, domain) => string
    trans: (id) => id,
    // icon classes of the collection buttons, bootstrap icons by default
    icons: { add: 'bi bi-plus', remove: 'bi bi-dash', clone: 'bi bi-copy', copyDown: 'bi bi-arrow-down-circle' },
    // (form) => component name or null, asked before the built-in resolution
    resolvers: [],
    // components registered instead of the built-in ones (by name), or extra ones
    components: {},
});
```

### Custom components

A field is rendered by the component named by its `vue_component` var, when it has one:

```php
$builder->add('partner', EntityType::class, ['class' => Partner::class, 'vue_component' => 'PartnerSelector']);

// or in the form type
public function buildView(FormView $view, FormInterface $form, array $options): void
{
    $view->vars['vue_component'] = 'InvoiceForm';
}
```

The component has to be registered globally (`app.component()`, or the `components` option). The `formMixin` gives it
the props (`form`, `modelValue`, `label`), the model and the helpers (`getComponent`, `trans`, `widgetAttr`):

```js
import { formMixin } from '@padam87/symfony-form-vue';

export default {
    name: 'PartnerSelector',
    mixins: [formMixin],
};
```

With the Composition API (`<script setup>`) `useSymfonyField()` gives the same: the model (a ref, two-way bound),
`containerAttr` / `widgetAttr`, `trans`, `getComponent`, the rendered fields of the form (`rendered`) and the options:

```vue
<script setup>
import { computed } from 'vue';
import { useSymfonyField, symfonyFieldProps, symfonyFieldEmits } from '@padam87/symfony-form-vue';

const props = defineProps(symfonyFieldProps);
const emit = defineEmits(symfonyFieldEmits);
const { model, widgetAttr, trans } = useSymfonyField(props, emit);

const options = computed(() => props.form.vars.choices.map(choice => ({
    id: choice.value,
    text: trans(choice.label, props.form.vars.choice_translation_domain),
})));
</script>

<template>
    <PartnerSelect v-model="model" :options="options" v-bind="widgetAttr" />
</template>
```

The built-in components use the mixin (their computed properties and methods can be overridden with `extends`), both
share the same helpers (`containerAttrOf`, `widgetAttrOf`).

### TypeScript

The package has type definitions (`index.d.ts`): the serialized form view (`FormView`, `FormVars`, `Translatable`,
`ChoiceView`), the models (`DateModel`, `TimeModel`, `DateTimeModel`), the plugin options, `RenderedFields` and the
functions. `useSymfonyField<string>()` types the model.

Overriding a built-in component (`components: { SymfonyLabel: MyLabel }`) replaces it everywhere: the built-in
components render their children by their global names (`SymfonyRow` its `SymfonyLabel`, `SymfonyFieldset` its
`SymfonyRow`, `SymfonyChoice` its `SymfonyCheckbox` / `SymfonyRadio`, ...). An override can extend the built-in one:

```js
import { SymfonyLabel } from '@padam87/symfony-form-vue';

app.use(SymfonyForm, {
    components: {
        SymfonyLabel: { extends: SymfonyLabel, computed: { /* ... */ } },
    },
});
```

The components need the plugin (`app.use()`): it registers them globally.

## Bundle configuration

```yaml
padam87_symfony_form_vue:
    # vars of the form views not serialized
    excluded_vars: [form, cache_key]
    # choices as lists, keyed objects are reordered by javascript (integer keys first)
    choices_as_list: true
    # the data and value of compound forms with children (the whole data, eg. an entity graph)
    compound_data: false
    # translate the labels, helps, placeholders and choices on the server (needs the translator)
    server_side_translation: false
    # the serializer of the FormResponder: auto (jms when JMSSerializerBundle is enabled), jms, symfony
    serializer: auto
    # resolve the labels of the fields without a label: their label_format or humanized name (the form theme does it in twig)
    resolve_labels: true
    translation_extractor:
        # extract the labels of the form types (translation:extract), needs symfony/translation
        enabled: false
        # form types (class names) not extracted
        excluded_types: []
```

### Serializer

`FormView` is serialized as `{vars, children}`, a choice as `{value, label, attr, label_translation_parameters}`, a
choice group as `{label, choices}`, the errors of a field as `{errors: [messages]}` (its own errors). The JMS handler
(`FormViewHandler`) and the Symfony normalizer (`FormViewNormalizer`) give the same json (`FormViewConverter`).

Translatable texts (labels, helps, placeholders, choice labels: `TranslatableInterface`, eg. `t('label.name')`):

- a `TranslatableMessage` is serialized as `{message, parameters, domain}`, the components translate it in its own domain
- other translatables (eg. enums) are translated on the server: `{message, parameters: [], domain: false}`

With `server_side_translation: true` the texts are translated on the server, in their translation domains (like the form theme), and
the `translation_domain` / `choice_translation_domain` vars are `false`, so the components do not translate them again:
the app does not need the translations in the browser. Without it, the components translate with the `trans` option.

The `data` and `value` vars of compound forms with children (the root form, embedded forms, collections) are not
serialized: they hold the whole data (eg. the entity and everything it references), a big payload that may expose
fields that are not in the form. The components build the model from the children. Choices, forms with a
`vue_component` and forms with the `vue_data` option keep them; `compound_data: true` serializes them everywhere.

```php
// a custom component reads the invoice from form.vars.data
$this->createForm(InvoiceType::class, $invoice, ['vue_data' => true]);
// the prototype of a collection (prototype.vars.data)
$builder->add('items', CollectionType::class, ['entry_type' => ItemType::class, 'entry_options' => ['vue_data' => true]]);
```

Without data: when the model is already in the app (eg. a pinia store) and is passed to the form (`v-model`), no data
and value is needed at all. `vue_data: false` drops them from a form and its children, the `form_data: false` attribute
of the serialization context from every form of the response. The value of checkboxes and radios is kept (it is the
submitted value, not the data).

```php
$this->createForm(InvoiceType::class, $invoice, ['vue_data' => false]);
// or
$responder->respond($form, data: false);
// or with the serializer (JMS: the context attribute, Symfony: the context key)
$serializer->serialize($form->createView(), 'json', SerializationContext::create()->setAttribute(FormViewConverter::DATA_ATTRIBUTE, false));
$serializer->serialize($form->createView(), 'json', [FormViewConverter::DATA_ATTRIBUTE => false]);
```

```vue
<SymfonyForm :form="form" v-model="invoiceStore.invoice" />
```

Not a serializer group: groups replace the `Default` group of the whole response, the other objects serialized with the
form would lose their properties.

### Form type extensions

- **CollectionType**
  - `prototype_name` var
  - `allow_clone` option (with `allow_add`): the entries can be cloned
  - `batch_edit` option: the batch row (`vars.batch`), an entry of the entry type that is not required (its choices get
    the empty option); its values are copied to the entries in the browser, it is not submitted as an entry

```php
$builder->add('lines', CollectionType::class, [
    'entry_type' => LineType::class,
    'allow_add' => true,
    'allow_delete' => true,
    'allow_clone' => true,
    'batch_edit' => true,
]);
```
- **FormType**: `vue_component` option, see [Custom components](#custom-components); `vue_data` option, see [Serializer](#serializer)
- **FormType, ButtonType**: the label of a field without a label is resolved like `form_label_content` in Twig: its
  `label_format` (`%name%`, `%id%`), or its humanized name

### Translation extractor

The forms rendered by Vue are not in the Twig templates, `translation:extract` does not find their labels. With
`translation_extractor.enabled` every form type (`form.type` services) is created with the default options and its
labels, helps, placeholders and choices are extracted, in their translation domains (a `TranslatableMessage` in its own
domain). Types that can not be created (eg. required options) are skipped and logged (`translation:extract -v` shows
them): exclude them (`excluded_types`), or extract their texts otherwise. Not needed with `server_side_translation: true`.

## Tests

The development environment is in `compose.yaml` (PHP 8.5 with composer, Node 22). The services run as your user
(uid and gid 1000 by default), so `vendor/` and `node_modules/` belong to you; when your ids differ, set them in `.env`:
`printf "UID=$(id -u)\nGID=$(id -g)\n" > .env`.

```bash
docker compose run --rm php composer install
docker compose run --rm php composer test       # PHPUnit
docker compose run --rm php composer phpstan    # PHPStan (level 6)
docker compose run --rm php composer rector     # Rector, dry run (composer rector-fix applies it)
```

```bash
docker compose run --rm node npm install
docker compose run --rm node npm test           # Vitest
docker compose run --rm node npm run typecheck  # the TypeScript definitions
```

The Vue components are tested (Vitest, Vue Test Utils, happy-dom, server side rendering) with forms serialized by the
bundle: `assets/tests/fixtures/*.json` are generated by `tests/Fixtures/VueFixtures.php`, and PHPUnit fails when they
are not up to date. Regenerate them after changing the serialization:

```bash
docker compose run --rm -e UPDATE_VUE_FIXTURES=1 php vendor/bin/phpunit tests/Fixtures
```

The vars of the form views differ between Symfony versions (eg. `form_id`): the fixtures are generated with the latest
Symfony (`symfony-version.txt`), PHPUnit compares them with that version only and asks to regenerate them on a newer
one. `PHP_VERSION=8.4 docker compose build php` builds the PHP service on another PHP version.

`assets/tests/fixtures/dates.submit.json` is the model of the dates form after the changes of the Vue test, PHPUnit
submits it to the form (the view values are mapped back by Symfony).

CI (GitHub Actions) runs PHPUnit on PHP 8.4 and 8.5 with the lowest and the highest dependencies and Symfony 7.4,
PHPStan and Rector, Vitest and the type check.
