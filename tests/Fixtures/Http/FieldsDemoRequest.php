<?php

namespace Tests\Fixtures\Http;

use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Support\Translations\Translations;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Saves the demo form: a title in uk and en at least and one field of every
 * other kind, all required.
 */
class FieldsDemoRequest extends FormRequest
{
    use NormalizesTranslations;

    /**
     * @var list<string>
     */
    protected array $translationFields = ['title'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...Translations::rules('title', required: ['uk', 'en']),
            'note' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'weight' => ['required', 'numeric', 'between:0,1000'],
            'kind' => ['required', 'in:letter,parcel'],
            'fragile' => ['accepted'],
            'delivery' => ['required', 'in:door,depot'],
            'insured' => ['accepted'],
        ];
    }

    /**
     * Each language of the title is named like that of a record name.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        /** @var array<string, string> $names */
        $names = __('validation.attributes');

        return [
            'title.uk' => $names['name.uk'],
            'title.ru' => $names['name.ru'],
            'title.en' => $names['name.en'],
            ...collect(['note', 'description', 'weight', 'kind', 'fragile', 'delivery', 'insured'])
                ->mapWithKeys(fn (string $field) => [$field => __("fixtures.fields_demo.fields.{$field}")])
                ->all(),
        ];
    }
}
