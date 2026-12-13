<?php

namespace App\Http\Requests\Admin\Dictionaries;

use App\Enums\ServiceScope;
use App\Http\Requests\Concerns\NormalizesNumbers;
use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Models\Currency;
use App\Models\Service;
use App\Rules\SelectableRecord;
use App\Support\Translations\Translations;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Saves a service: a translated name, a code in kebab case that never
 * changes after creation, the scope, an active currency, the volumetric
 * factor, whether it shows in the widget and its position in lists.
 */
class ServiceRequest extends FormRequest
{
    use NormalizesNumbers, NormalizesTranslations;

    /**
     * @var list<string>
     */
    protected array $translationFields = ['name'];

    public function authorize(): bool
    {
        $service = $this->service();

        return $service === null
            ? Gate::allows('create', Service::class)
            : Gate::allows('update', $service);
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeTranslations();
        $this->normalizeNumbers(['volumetric_factor', 'position']);

        $code = $this->input('code');

        if (is_string($code)) {
            $this->merge(['code' => trim($code, Translations::WHITESPACE)]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $service = $this->service();

        return [
            ...Translations::rules('name'),
            'code' => $service === null
                ? [
                    'required',
                    'string',
                    'between:2,50',
                    'regex:/^[a-z][a-z0-9]*(-[a-z0-9]+)*$/',
                    Rule::unique('services', 'code')->whereNull('deleted_at'),
                ]
                : ['sometimes', Rule::in([$service->code])],
            'scope' => ['required', Rule::enum(ServiceScope::class)],
            'currency_id' => ['bail', 'required', 'integer', new SelectableRecord(Currency::class)],
            'volumetric_factor' => ['bail', 'required', 'numeric', 'gt:0', 'max:10000', 'decimal:0,2'],
            'show_in_widget' => ['required', 'boolean'],
            'position' => ['bail', 'required', 'integer', 'between:0,'.Service::MAX_POSITION],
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

    private function service(): ?Service
    {
        $service = $this->route('service');

        return $service instanceof Service ? $service : null;
    }
}
