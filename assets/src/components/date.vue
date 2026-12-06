<template>
    <input :type="form.vars.type ?? 'date'" :id="form.vars.id" :name="form.vars.full_name" :required="form.vars.required" :disabled="form.vars.disabled" class="form-control" v-model="date" v-bind="widgetAttr">
</template>

<script>
import formMixin from '../mixin/form.js';

/**
 * A date (single_text widget), the model is a serialized date time (eg. 2024-01-31T00:00:00+01:00), its date part is edited.
 */
export default {
    name: "SymfonyDate",
    mixins: [formMixin],
    computed: {
        date: {
            get() {
                return this.model == null ? null : this.model.split('T')[0];
            },
            set(value) {
                // cleared: no date and time; an empty field gets the start of the day
                if (!value) {
                    this.model = null;

                    return;
                }

                const time = this.model?.split('T')[1] ?? '00:00:00';

                this.model = value + 'T' + time;
            }
        },
    },
}
</script>
