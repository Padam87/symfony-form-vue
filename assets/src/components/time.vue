<template>
    <input v-if="!form.vars.compound" :type="form.vars.type ?? 'text'" :id="form.vars.id" :name="form.vars.full_name" :required="form.vars.required" :disabled="form.vars.disabled" class="form-control" v-model="model" v-bind="widgetAttr">
    <component v-else :is="datetime ? 'SymfonyFragment' : 'div'" :id="form.vars.id" v-bind="partsAttr">
        <div v-if="form.vars.label !== false" class="visually-hidden">
            <SymfonyLabel v-for="name in names" :key="name" :form="form.children[name]" />
        </div>
        <component :is="names.length > 1 ? 'div' : 'SymfonyFragment'" class="input-group">
            <template v-for="(name, index) in names" :key="name">
                <span v-if="index > 0" class="input-group-text">:</span>
                <component :is="getComponent(form.children[name])" :form="form.children[name]" :model-value="model?.[name] ?? null" @update:model-value="(value) => setPart(name, value)" />
            </template>
        </component>
    </component>
</template>

<script>
import formMixin from '../mixin/form.js';
import {Fragment, partsAttr} from "../utils.js";

/**
 * A time, like time_widget of bootstrap_5_layout: an input (single_text, the model is the view value, eg. 13:45),
 * or the hour, minute and second widgets (choice, text; the model is {hour, minute, second}).
 * In a date time (datetime) the parts have no container of their own.
 */
export default {
    name: "SymfonyTime",
    components: {SymfonyFragment: Fragment},
    mixins: [formMixin],
    props: {
        datetime: {
            type: Boolean,
            default: false,
        },
    },
    computed: {
        names() {
            return ['hour', 'minute', 'second'].filter(name => name in this.form.children);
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
