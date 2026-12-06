<template>
    <div :id="form.vars.id" v-bind="containerAttr">
        <SymfonyRow v-for="(child, name) in form.children" :key="name" :form="child" v-model="model[name]" />
    </div>
</template>

<script>
import formMixin from '../mixin/form.js';
import {createModel} from "../utils.js";
import SymfonyRow from "./row.vue";

/**
 * The widget of a compound field (a form of fields), like form_widget_compound in twig: the rows of its children.
 * Its label is the legend of its row (SymfonyRow).
 */
export default {
    name: "SymfonyFieldset",
    components: {SymfonyRow},
    mixins: [formMixin],
    data() {
        return {
            model: this.modelValue ?? createModel(this.form),
        }
    },
}
</script>
