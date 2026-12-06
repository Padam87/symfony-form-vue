<template>
    <SymfonyRow v-for="name in names" :key="name" :form="form.children[name]" v-model="model[name]" />
</template>

<script>
import formMixin from '../mixin/form.js';
import SymfonyRow from "./row.vue";
import {renderedStore} from "../store/rendered.js";

/**
 * The rows of the children not rendered elsewhere, like form_rest in twig (see the rendered store).
 *
 * The rest is collected after the form layout rendered its fields (the next tick, when no layout holds the form),
 * the collected fields are claimed (marked), so another rest (eg. the one at the end of the form) does not render them.
 */
export default {
    name: "SymfonyRest",
    components: {SymfonyRow},
    mixins: [formMixin],
    data() {
        return {
            names: [],
        }
    },
    mounted() {
        const store = renderedStore();
        const formId = store.formOf(this.form.vars.id);

        // not tracked: every child
        if (formId === null) {
            this.names = Object.keys(this.form.children);

            return;
        }

        this.unwatch = this.$watch(() => store.isHeld(formId), held => {
            if (!held) {
                this.unwatch?.();
                this.$nextTick(this.collect);
            }
        }, { immediate: true });
    },
    beforeUnmount() {
        this.unwatch?.();
        renderedStore().unmarkRendered(...this.names.map(name => this.form.children[name]));
    },
    methods: {
        collect() {
            // once: the claimed fields are marked, collected again they would be skipped
            if (this.collected) {
                return;
            }

            this.collected = true;

            const store = renderedStore();

            this.names = Object.keys(this.form.children).filter(name => !store.isRendered(this.form.children[name]));
            store.markRendered(...this.names.map(name => this.form.children[name]));
        },
    },
}
</script>
