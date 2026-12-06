<template>
    <textarea :id="form.vars.id" :name="form.vars.full_name" :required="form.vars.required" :disabled="form.vars.disabled" class="form-control" v-model="model" v-bind="widgetAttr" :rows="rows ?? widgetAttr.rows" :cols="cols ?? widgetAttr.cols"></textarea>
</template>

<script>
import formMixin from '../mixin/form.js';

export default {
    name: "SymfonyTextarea",
    mixins: [formMixin],
    props: {
        rows: {
            default: null,
        },
        cols: {
            default: null,
        },
    },
}
</script>
