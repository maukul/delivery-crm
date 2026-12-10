<?php

namespace Tests\Fixtures\Http;

use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Support\Translations\Translations;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Saves the demo form: a title in uk and en at least, and a note.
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
            'note' => __('fixtures.fields_demo.fields.note'),
        ];
    }
}
