<template>
    <div :id="form.vars.id" v-bind="containerAttr">
        <table class="table">
            <thead v-if="flattened || batch">
            <tr v-for="(children, level) in flattened" :key="level">
                <th v-for="(child, index) in children" :key="index" :rowspan="getRowspan(child, parseInt(level))" :colspan="getColspan(child)">
                    <SymfonyLabel :form="child" />
                </th>
                <th :rowspan="maxLevel" v-if="controls && level == 1"></th>
            </tr>
            <!-- batch_edit: its values are copied to every entry -->
            <tr v-if="batch">
                <td v-for="(col, index) in batch" :key="index">
                    <SymfonyField :form="col.form" :model-value="getModel(batchModel, col.modelPath)" @update:model-value="(value) => setModel(batchModel, col.modelPath, value)" :label="false" />
                    <button type="button" class="btn btn-sm btn-link" @click="copyBatch(col.modelPath)">
                        <i :class="symfonyForm.icons.copyDown"></i>
                    </button>
                </td>
                <td v-if="controls"></td>
            </tr>
            </thead>
            <tbody>
            <tr v-for="(row, key) in rows" :key="key">
                <td v-for="(col, index) in row" :key="index">
                    <SymfonyField :form="col.form" :model-value="getModel(model, col.modelPath)" @update:model-value="(value) => setModel(model, col.modelPath, value)" :label="false" />
                    <SymfonyErrors :form="col.form" />
                </td>
                <td v-if="controls">
                    <div class="btn-group">
                        <button v-if="allowClone" type="button" class="btn btn-sm btn-secondary" @click="clone(key)">
                            <i :class="symfonyForm.icons.clone"></i>
                        </button>
                        <button v-if="allowDelete" type="button" class="btn btn-sm btn-danger" @click="remove(key)">
                            <i :class="symfonyForm.icons.remove"></i>
                        </button>
                    </div>
                </td>
            </tr>
            </tbody>
        </table>
        <button v-if="allowAdd" type="button" class="btn btn-sm btn-success" @click="add()">
            <i :class="symfonyForm.icons.add"></i>
        </button>
    </div>
</template>

<script>
import formMixin from '../mixin/form.js';
import {createModel, escapeRegExp} from "../utils.js";
import SymfonyField from "./field.vue";
import SymfonyLabel from "./label.vue";
import SymfonyErrors from "./errors.vue";

/**
 * The widget of a collection (CollectionType) as a table: a row of each entry, a column of each field of the entries
 * (the fields of nested fieldsets as columns too, under the header of the fieldset). Its label is the legend of its row.
 *
 * Entries are added from the prototype (allow_add), cloned (allow_clone) and removed (allow_delete). With batch_edit
 * the values of the batch row are copied to every entry (see the CollectionTypeExtension of the bundle).
 *
 * The entries are kept by the component, the form (prop) is not changed; a new form (eg. the response of the submit)
 * replaces them.
 */
export default {
    name: "SymfonyCollection",
    components: {SymfonyErrors, SymfonyLabel, SymfonyField},
    mixins: [formMixin],
    data() {
        return {
            model: this.modelValue || createModel(this.form) || {},
            // name => form view of the entries
            entries: { ...this.form.children },
            newCount: 0,
            batchModel: this.form.vars.batch ? createModel(this.form.vars.batch) : null,
        }
    },
    watch: {
        form(form) {
            this.entries = { ...form.children };
            this.batchModel = form.vars.batch ? createModel(form.vars.batch) : null;
        },
    },
    computed: {
        // a disabled collection can not be changed
        allowAdd() {
            return !!this.form.vars.allow_add && !this.form.vars.disabled;
        },
        allowClone() {
            return !!this.form.vars.allow_clone && this.allowAdd;
        },
        allowDelete() {
            return !!this.form.vars.allow_delete && !this.form.vars.disabled;
        },
        controls() {
            return this.allowClone || this.allowDelete;
        },
        prototype() {
            return this.form.vars.prototype;
        },
        // name => the columns of the entry
        rows() {
            return Object.fromEntries(Object.entries(this.entries).map(([name, entry]) => [name, this.getAll(entry, [name])]));
        },
        batch() {
            return this.form.vars.batch && !this.form.vars.disabled ? this.getAll(this.form.vars.batch, []) : null;
        },
        flattened() {
            const entry = this.prototype ?? this.form.vars.batch;

            return entry && this.isNested(entry) ? this.flatten(entry, {}, 1) : null;
        },
        maxLevel() {
            return Object.keys(this.flattened ?? {}).length;
        },
    },
    methods: {
        // a form of fields rendered as columns (a fieldset), not a field of several inputs (eg. an expanded choice, a date time)
        isNested(form) {
            return !!form.vars.compound && this.getComponent(form) === 'SymfonyFieldset';
        },
        getModel(model, modelPath) {
            modelPath.forEach(path => {
                model = model?.[path];
            });

            return model;
        },
        setModel(model, modelPath, value) {
            modelPath.forEach((path, index) => {
                if (index === modelPath.length - 1) {
                    model[path] = value;
                } else {
                    model = model[path];
                }
            });
        },
        // the fields of the columns with their model paths
        getAll(form, modelPath) {
            if (!this.isNested(form)) {
                return [{ form, modelPath }];
            }

            return Object.keys(form.children).flatMap(name => this.getAll(form.children[name], [...modelPath, name]));
        },
        // the header cells by level (the fieldsets above their fields)
        flatten(form, data, level) {
            if (!(level in data)) {
                data[level] = [];
            }

            Object.values(form.children).forEach(child => {
                data[level].push(child);

                if (this.isNested(child)) {
                    data = this.flatten(child, data, level + 1);
                }
            });

            return data;
        },
        getRowspan(form, level) {
            return this.isNested(form) ? 1 : this.maxLevel - level + 1;
        },
        // the number of columns under a header cell
        getColspan(form) {
            if (!this.isNested(form)) {
                return 1;
            }

            return Math.max(1, Object.values(form.children).reduce((colspan, child) => colspan + this.getColspan(child), 0));
        },
        add(model) {
            const name = 'new_' + this.newCount++;
            const placeholder = this.form.vars.prototype_name ?? '__name__';
            const entry = JSON.parse(
                JSON.stringify(this.prototype)
                    .replace(new RegExp(escapeRegExp(placeholder + 'label__'), 'g'), name)
                    .replace(new RegExp(escapeRegExp(placeholder), 'g'), name)
            );

            this.model[name] = model ? JSON.parse(JSON.stringify(model)) : createModel(entry);
            this.entries[name] = entry;
        },
        clone(name) {
            this.add(this.model[name]);
        },
        remove(name) {
            delete this.model[name];
            delete this.entries[name];
        },
        // the value of a column of the batch row to every entry
        copyBatch(modelPath) {
            const value = this.getModel(this.batchModel, modelPath);

            Object.keys(this.entries).forEach(name => {
                this.setModel(this.model, [name, ...modelPath], JSON.parse(JSON.stringify(value ?? null)));
            });
        },
    },
}
</script>
