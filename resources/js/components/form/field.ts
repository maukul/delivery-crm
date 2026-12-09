import { computed, inject, provide, type ComputedRef, type InjectionKey } from 'vue';

/**
 * What a form field tells the control inside it, so the control is linked to its label, hint and error.
 */
export type FieldContext = {
    id: string;
    describedBy: ComputedRef<string | undefined>;
    invalid: ComputedRef<boolean>;
    required: ComputedRef<boolean>;
};

const fieldKey: InjectionKey<FieldContext> = Symbol('form field');

export function provideField(context: FieldContext): void {
    provide(fieldKey, context);
}

/**
 * The field around a control, or attributes of a control used on its own.
 */
export function useField(): FieldContext | undefined {
    return inject(fieldKey, undefined);
}

/**
 * Attributes that link a control to its field.
 */
export function useFieldAttributes(field: FieldContext | undefined) {
    return computed(() =>
        field
            ? {
                  id: field.id,
                  'aria-describedby': field.describedBy.value,
                  'aria-invalid': field.invalid.value || undefined,
                  'aria-required': field.required.value || undefined,
              }
            : {},
    );
}

/**
 * Look of a box control in each state: hover, keyboard focus, error with a double border, unavailable,
 * and calculated (read-only, dashed, on a muted background).
 */
export const controlClasses =
    'focus-ring w-full rounded-sm border border-border-field bg-surface px-2 text-body text-text hover:border-text-muted ' +
    'aria-invalid:border-error-border aria-invalid:shadow-[inset_0_0_0_1px_var(--color-error-border)] ' +
    'disabled:cursor-not-allowed disabled:border-border disabled:bg-disabled disabled:text-text-disabled ' +
    'read-only:not-disabled:border-dashed read-only:not-disabled:bg-surface-muted';
