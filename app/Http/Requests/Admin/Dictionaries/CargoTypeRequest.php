<?php

namespace App\Http\Requests\Admin\Dictionaries;

use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Models\CargoType;
use App\Support\Translations\Translations;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Saves a cargo type: a translated name only.
 */
class CargoTypeRequest extends FormRequest
{
    use NormalizesTranslations;

    /**
     * @var list<string>
     */
    protected array $translationFields = ['name'];

    public function authorize(): bool
    {
        $type = $this->route('cargo_type');

        return $type instanceof CargoType
            ? Gate::allows('update', $type)
            : Gate::allows('create', CargoType::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return Translations::rules('name');
    }
}
