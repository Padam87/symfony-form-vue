<template>
    <div v-if="form.children.date && form.children.time" :id="form.vars.id" v-bind="containerAttr">
        <SymfonyDate :form="form.children.date" v-model="model" />
        <SymfonyErrors :form="form.children.date" />
        <SymfonyTime :form="form.children.time" v-model="model" />
        <SymfonyErrors :form="form.children.time" />
    </div>
    <input v-else type="datetime-local" :id="form.vars.id" :name="form.vars.full_name" :required="form.vars.required" :disabled="form.vars.disabled" class="form-control" v-model="local" v-bind="widgetAttr">
</template>

<script>
import formMixin from '../mixin/form.js';
import SymfonyDate from "./date.vue";
import SymfonyTime from "./time.vue";
import SymfonyErrors from "./errors.vue";

/**
 * A date time: a date and a time (date_widget and time_widget single_text) sharing the serialized date time as model,
 * or a single datetime-local input (widget single_text).
 */
export default {
    name: "SymfonyDateTime",
    components: {SymfonyTime, SymfonyDate, SymfonyErrors},
    mixins: [formMixin],
    computed: {
        local: {
            get() {
                return this.model == null ? null : this.model.slice(0, 16);
            },
            set(value) {
                this.model = value ? value + ':00' : null;
            },
        },
    },
}
</script>
