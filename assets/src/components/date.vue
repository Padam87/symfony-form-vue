<template>
    <input v-if="!form.vars.compound" :type="form.vars.type ?? 'text'" :id="form.vars.id" :name="form.vars.full_name" :required="form.vars.required" :disabled="form.vars.disabled" class="form-control" v-model="model" v-bind="widgetAttr">
    <component v-else :is="datetime ? 'SymfonyFragment' : 'div'" :id="form.vars.id" v-bind="partsAttr">
        <div v-if="form.vars.label !== false" class="visually-hidden">
            <SymfonyLabel v-for="name in names" :key="name" :form="form.children[name]" />
        </div>
        <div class="input-group">
            <template v-for="(part, index) in pattern" :key="index">
                <component v-if="part.name" :is="getComponent(form.children[part.name])" :form="form.children[part.name]" :model-value="model?.[part.name] ?? null" @update:model-value="(value) => setPart(part.name, value)" />
                <template v-else>{{ part.text }}</template>
            </template>
        </div>
    </component>
</template>

<script>
import formMixin from '../mixin/form.js';
import {Fragment, partsAttr} from "../utils.js";

/**
 * A date, like date_widget of bootstrap_5_layout: an input (single_text, the model is the view value, eg. 2024-01-31),
 * or the year, month and day widgets (choice, text) in the order of the date_pattern (the model is {year, month, day}).
 * In a date time (datetime) the parts have no container of their own.
 */
export default {
    name: "SymfonyDate",
    components: {SymfonyFragment: Fragment},
    mixins: [formMixin],
    props: {
        datetime: {
            type: Boolean,
            default: false,
        },
    },
    computed: {
        // the parts and the text between them, eg. [{name: 'year'}, {text: '-'}, {name: 'month'}, ...]
        pattern() {
            const pattern = this.form.vars.date_pattern ?? '{{ year }}{{ month }}{{ day }}';

            return pattern.split(/(\{\{ (?:year|month|day) \}\})/)
                .filter(text => text !== '')
                .map(text => {
                    const name = text.match(/^\{\{ (year|month|day) \}\}$/)?.[1];

                    return name ? { name } : { text };
                })
                .filter(part => !part.name || part.name in this.form.children);
        },
        names() {
            return this.pattern.filter(part => part.name).map(part => part.name);
        },
        partsAttr() {
            return partsAttr(this.containerAttr, this.form.vars);
        },
    },
    methods: {
        setPart(name, value) {
            this.model = { ...(this.model ?? {}), [name]: value };
        },
    },
}
</script>
