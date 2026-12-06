<template>
    <input :type="form.vars.type ?? 'time'" :id="form.vars.id" :name="form.vars.full_name" :required="form.vars.required" :disabled="form.vars.disabled" class="form-control" v-model="time" v-bind="widgetAttr">
</template>

<script>
import formMixin from '../mixin/form.js';

/**
 * A time (single_text widget), the model is a serialized date time, its hours and minutes are edited.
 */
export default {
    name: "SymfonyTime",
    mixins: [formMixin],
    computed: {
        time: {
            get() {
                return this.model == null ? null : this.model.split('T')[1]?.slice(0, 5) ?? null;
            },
            set(value) {
                if (!value) {
                    this.model = null;

                    return;
                }

                // an empty field gets today's date, the seconds and the offset are kept when there is a model
                if (this.model == null) {
                    const today = new Date();
                    const pad = (n) => String(n).padStart(2, '0');

                    this.model = `${today.getFullYear()}-${pad(today.getMonth() + 1)}-${pad(today.getDate())}T${value}:00`;

                    return;
                }

                const parts = this.model.split('T');

                this.model = parts[0] + 'T' + value + (parts[1] ?? '').slice(5);
            }
        },
    },
}
</script>
