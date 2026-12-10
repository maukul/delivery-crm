<?php

namespace Tests\Fixtures\Http;

use App\Http\Controllers\Controller;
use App\Support\Admin\Toast;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A form with every kind of field, kept in the session instead of the database.
 */
class FieldsDemoController extends Controller
{
    public const string SESSION_KEY = 'fixtures.fields_demo';

    /**
     * Values of a demo form that was never saved.
     *
     * @var array<string, mixed>
     */
    public const array DEFAULTS = [
        'title' => ['uk' => 'Київ'],
        'note' => '',
        'description' => '',
        'weight' => null,
        'kind' => null,
        'fragile' => false,
        'delivery' => null,
        'insured' => false,
    ];

    public function edit(): Response
    {
        return Inertia::render('FieldsDemo', [
            'title' => __('fixtures.fields_demo.title'),
            'action' => route('admin.test.fields-demo.update'),
            'listUrl' => route('admin.home'),
            'values' => session(self::SESSION_KEY, self::DEFAULTS),
            'texts' => __('fixtures.fields_demo'),
        ]);
    }

    public function update(FieldsDemoRequest $request): RedirectResponse
    {
        session()->put(self::SESSION_KEY, [...self::DEFAULTS, ...$request->validated()]);
        Toast::push(Toast::SUCCESS, __('ui.form.saved', ['title' => $request->validated('title.uk')]));

        return redirect()->route('admin.test.fields-demo.edit');
    }
}
