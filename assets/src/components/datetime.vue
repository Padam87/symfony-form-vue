<template>
    <input v-if="!form.vars.compound" :type="form.vars.type ?? 'text'" :id="form.vars.id" :name="form.vars.full_name" :required="form.vars.required" :disabled="form.vars.disabled" class="form-control" v-model="model" v-bind="widgetAttr">
    <div v-else :id="form.vars.id" v-bind="partsAttr">
        <template v-for="name in ['date', 'time']" :key="name">
            <component :is="getComponent(form.children[name])" :form="form.children[name]" :model-value="model?.[name] ?? null" @update:model-value="(value) => setPart(name, value)" datetime />
            <SymfonyErrors :form="form.children[name]" />
        </template>
    </div>
</template>

<script>
import formMixin from '../mixin/form.js';
import {partsAttr} from "../utils.js";

/**
 * A date time, like datetime_widget of bootstrap_5_layout: a datetime-local input (single_text, the model is the view
 * value, eg. 2024-01-31T13:45), or its date and time widgets (the model is {date, time}).
 */
export default {
    name: "SymfonyDateTime",
    mixins: [formMixin],
    computed: {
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
