<?php

namespace App\Http\Requests\Admin\Dictionaries;

use App\Exceptions\CurrencyInUse;
use App\Http\Requests\Concerns\NormalizesNumbers;
use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Models\Currency;
use App\Support\Translations\Translations;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Saves a currency: a translated name, a code of three Latin letters that
 * never changes after creation, a rate in hryvnias for one unit and the
 * active flag.
 *
 * The base currency keeps the rate of one and stays active. A currency that
 * active services use cannot be turned off.
 */
class CurrencyRequest extends FormRequest
{
    use NormalizesNumbers, NormalizesTranslations;

    /**
     * @var list<string>
     */
    protected array $translationFields = ['name'];

    public function authorize(): bool
    {
        $currency = $this->currency();

        return $currency === null
            ? Gate::allows('create', Currency::class)
            : Gate::allows('update', $currency);
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeTranslations();
        $this->normalizeNumbers(['rate']);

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
        $currency = $this->currency();
        $isBase = $currency?->isBase() ?? $this->input('code') === Currency::BASE;

        return [
            ...Translations::rules('name'),
            'code' => $currency === null
                ? [
                    'required',
                    'string',
                    'regex:/^[A-Z]{3}$/',
                    Rule::unique('currencies', 'code')->whereNull('deleted_at'),
                ]
                : ['sometimes', Rule::in([$currency->code])],
            'rate' => [
                'bail',
                'required',
                'numeric',
                'gt:0',
                'lt:1000000',
                'decimal:0,6',
                ...($isBase ? [$this->baseRate(...)] : []),
            ],
            'is_active' => ['required', 'boolean', ...($isBase ? ['accepted'] : [])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.in' => __('ui.dictionaries.validation.code_locked'),
            'is_active.accepted' => __('ui.dictionaries.currencies.base_active'),
        ];
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $currency = $this->currency();

                if ($currency === null || ! $currency->is_active || $validator->errors()->has('is_active') || $this->boolean('is_active')) {
                    return;
                }

                $services = $currency->services()->count();

                if ($services > 0) {
                    $validator->errors()->add('is_active', (new CurrencyInUse($services))->translatedMessage());
                }
            },
        ];
    }

    /**
     * The base currency is worth exactly one hryvnia.
     *
     * @param  Closure(string): mixed  $fail
     */
    private function baseRate(string $attribute, mixed $value, Closure $fail): void
    {
        if ((float) $value !== 1.0) {
            $fail(__('ui.dictionaries.currencies.base_rate'));
        }
    }

    private function currency(): ?Currency
    {
        $currency = $this->route('currency');

        return $currency instanceof Currency ? $currency : null;
    }
}
