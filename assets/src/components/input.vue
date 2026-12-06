<template>
    <div v-if="addon" :class="['input-group', addon.groupClass]">
        <span v-if="addon.prepend" class="input-group-text">{{ addon.prepend }}</span>
        <input :type="type" :id="form.vars.id" :name="form.vars.full_name" :required="required" :disabled="form.vars.disabled" :class="inputClass" v-model="model" v-bind="widgetAttr">
        <span v-if="addon.append" class="input-group-text">{{ addon.append }}</span>
    </div>
    <input v-else :type="type" :id="form.vars.id" :name="form.vars.full_name" :required="required" :disabled="form.vars.disabled" :class="inputClass" v-model="model" v-bind="widgetAttr">
</template>

<script>
import formMixin, {INPUT_PREFIXES} from '../mixin/form.js';

const TYPES = {
    integer: 'number',
    money: 'text',
    percent: 'text',
};

/**
 * An input, like form_widget_simple of bootstrap_5_layout: its type is the type var of the field, or the type of its
 * most specific block prefix (eg. email, hidden). Money and percent fields get their symbol as input group text.
 */
export default {
    name: "SymfonyInput",
    mixins: [formMixin],
    computed: {
        type() {
            if (this.form.vars.type) {
                return this.form.vars.type;
            }

            const prefix = [...this.form.vars.block_prefixes].reverse().find(prefix => INPUT_PREFIXES.includes(prefix));

            return TYPES[prefix] ?? prefix ?? 'text';
        },
        inputClass() {
            switch (this.type) {
                case 'hidden':
                    return null;
                case 'range':
                    return 'form-range';
                case 'color':
                    return 'form-control form-control-color';
                default:
                    return 'form-control';
            }
        },
        // range and color inputs do not support required
        required() {
            return ['range', 'color'].includes(this.type) ? false : this.form.vars.required;
        },
        addon() {
            const vars = this.form.vars;
            const prefixes = vars.block_prefixes;

            if (prefixes.includes('money') && vars.money_pattern) {
                const pattern = vars.money_pattern;
                const text = pattern.replace('{{ widget }}', '').trim();
                const prepend = !pattern.startsWith('{{');
                const append = !pattern.endsWith('}}');

                return prepend || append
                    ? { prepend: prepend ? text : null, append: append ? text : null, groupClass: vars.group_class ?? null }
                    : null;
            }

            if (prefixes.includes('percent') && vars.symbol) {
                return { prepend: null, append: vars.symbol, groupClass: null };
            }

            return null;
        },
    },
}
</script>
