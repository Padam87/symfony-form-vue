<template>
    <SymfonyRow v-for="name in names" :key="name" :form="form.children[name]" v-model="model[name]" />
</template>

<script>
import formMixin from '../mixin/form.js';
import SymfonyRow from "./row.vue";
import {RENDERED_KEY} from "../rendered.js";

/**
 * The rows of the children not rendered elsewhere, like form_rest in twig (see RenderedFields).
 *
 * The rest is collected when it is created, after the fields rendered before it (the fields slot of the form): on the
 * server too, so the server rendered html has the rest (eg. the _token) and the client renders the same rows. Like in
 * twig, a field rendered after the rest is rendered by the rest already (mark it rendered).
 *
 * The collected fields are claimed (marked), so another rest (eg. the one at the end of the form) does not render them.
 * While a layout holds the form the rest waits (on the server it renders nothing), it is collected after the release.
 */
export default {
    name: "SymfonyRest",
    components: {SymfonyRow},
    mixins: [formMixin],
    inject: {
        renderedFields: { from: RENDERED_KEY, default: null },
    },
    data() {
        return {
            names: [],
        }
    },
    created() {
        const fields = this.renderedFields?.of(this.form) ?? null;

        // not tracked: every child
        if (fields === null) {
            this.names = Object.keys(this.form.children);

            return;
        }

        if (!fields.isHeld) {
            this.collect();

            return;
        }

        this.unwatch = this.$watch(() => fields.isHeld, held => {
            if (!held) {
                this.unwatch?.();
                this.$nextTick(this.collect);
            }
        });
    },
    beforeUnmount() {
        this.unwatch?.();
        this.renderedFields?.unmarkRendered(...this.names.map(name => this.form.children[name]));
    },
    methods: {
        collect() {
            // once: the claimed fields are marked, collected again they would be skipped
            if (this.collected) {
                return;
            }

            this.collected = true;

            const fields = this.renderedFields;

            this.names = Object.keys(this.form.children).filter(name => !fields.isRendered(this.form.children[name]));
            fields.markRendered(...this.names.map(name => this.form.children[name]));
        },
    },
}
</script>
