/**
 * Checkboxes and radio buttons, like checkbox_widget / radio_widget of bootstrap_5_layout: the input and its label in
 * a form-check (form-check-inline, form-switch by the label class of the field or of its parent), without the
 * form-check for btn-check inputs.
 */
export default {
    props: {
        // the label class of the parent (an expanded choice)
        parentLabelClass: {
            default: null,
        },
    },
    computed: {
        labelClass() {
            return this.parentLabelClass ?? this.form.vars.label_attr?.class ?? '';
        },
        buttonCheck() {
            return (this.form.vars.attr?.class ?? '').includes('btn-check');
        },
        checkClass() {
            if (this.buttonCheck) {
                return null;
            }

            const type = this.form.vars.block_prefixes.includes('radio') ? 'radio' : 'checkbox';

            return [
                'form-check',
                this.labelClass.includes(`${type}-inline`) ? 'form-check-inline' : null,
                type === 'checkbox' && this.labelClass.includes('checkbox-switch') ? 'form-switch' : null,
            ].filter(Boolean).join(' ');
        },
        inputClass() {
            return this.buttonCheck ? null : 'form-check-input';
        },
    },
};
