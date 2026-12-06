<template>
    <div v-for="(error, index) in errors" :key="index" :id="`${form.vars.id}_error${index + 1}`" :class="[root ? 'alert alert-danger' : 'invalid-feedback', 'd-block']">{{ error }}</div>
</template>

<script>
/**
 * The errors of a field, like form_errors of bootstrap_5_layout (an alert for the form itself), serialized by the
 * bundle as {errors: [messages]}.
 */
export default {
    name: "SymfonyErrors",
    props: {
        form: {},
        // the errors of the form itself (an alert)
        root: {
            type: Boolean,
            default: false,
        },
    },
    computed: {
        errors() {
            return this.form?.vars.errors?.errors ?? [];
        },
    },
}
</script>
