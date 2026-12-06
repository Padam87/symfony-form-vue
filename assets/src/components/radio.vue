<template>
    <div v-if="checkClass" :class="checkClass">
        <input type="radio" :id="form.vars.id" :name="form.vars.full_name" :required="form.vars.required" :disabled="form.vars.disabled" :class="inputClass" v-model="model" :value="form.vars.value" v-bind="widgetAttr">
        <SymfonyLabel v-if="label" :form="form" :parent-label-class="parentLabelClass" />
    </div>
    <template v-else>
        <input type="radio" :id="form.vars.id" :name="form.vars.full_name" :required="form.vars.required" :disabled="form.vars.disabled" :class="inputClass" v-model="model" :value="form.vars.value" v-bind="widgetAttr">
        <SymfonyLabel v-if="label" :form="form" :parent-label-class="parentLabelClass" />
    </template>
</template>

<script>
import formMixin from '../mixin/form.js';
import checkMixin from '../mixin/check.js';
import SymfonyLabel from "./label.vue";

export default {
    name: "SymfonyRadio",
    components: {SymfonyLabel},
    mixins: [formMixin, checkMixin],
}
</script>
