<?php

namespace App\Http\Requests\Admin\Dictionaries;

use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Models\DeliveryType;
use App\Support\Translations\Translations;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Saves a delivery type: a translated name and a code of capital Latin
 * letters and digits that never changes after creation.
 */
class DeliveryTypeRequest extends FormRequest
{
    use NormalizesTranslations;

    /**
     * @var list<string>
     */
    protected array $translationFields = ['name'];

    public function authorize(): bool
    {
        $type = $this->deliveryType();

        return $type === null
            ? Gate::allows('create', DeliveryType::class)
            : Gate::allows('update', $type);
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeTranslations();

        $code = $this->input('code');

        if (is_string($code)) {
            $this->merge(['code' => strtoupper(trim($code, Translations::WHITESPACE))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $type = $this->deliveryType();

        return [
            ...Translations::rules('name'),
            'code' => $type === null
                ? [
                    'required',
                    'string',
                    'regex:/^[A-Z][A-Z0-9]{1,9}$/',
                    Rule::unique('delivery_types', 'code')->whereNull('deleted_at'),
                ]
                : ['sometimes', Rule::in([$type->code])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.in' => __('ui.dictionaries.validation.code_locked'),
        ];
    }

    private function deliveryType(): ?DeliveryType
    {
        $type = $this->route('delivery_type');

        return $type instanceof DeliveryType ? $type : null;
    }
}
