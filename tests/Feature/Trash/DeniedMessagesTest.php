<?php

use App\Exceptions\TrashActionDenied;
use Tests\Fixtures\Models\Country;

it('names a protected record', function (string $locale, string $message) {
    app()->setLocale($locale);
    $country = Country::factory()->create(['name' => ['uk' => 'Гривня', 'en' => 'Hryvnia']]);

    $denial = TrashActionDenied::protectedRecord($country);

    expect($denial->reason)->toBe(TrashActionDenied::PROTECTED_RECORD)
        ->and($denial->details)->toBe(['type' => 'fixture_countries', 'id' => $country->id, 'title' => $country->trashTitle()])
        ->and($denial->translatedMessage())->toBe($message);
})->with([
    'uk' => ['uk', '«Гривня» не можна перемістити в кошик: це базовий запис.'],
    'ru' => ['ru', '«Гривня» нельзя переместить в корзину: это базовая запись.'],
    'en' => ['en', '"Hryvnia" cannot be moved to the trash: it is a base record.'],
]);

it('names an inactive parent', function (string $locale, string $message) {
    app()->setLocale($locale);
    $country = Country::factory()->create(['name' => ['uk' => 'Євро', 'en' => 'Euro']]);

    $denial = TrashActionDenied::parentInactive($country);

    expect($denial->reason)->toBe(TrashActionDenied::PARENT_INACTIVE)
        ->and($denial->details)->toBe(['type' => 'fixture_countries', 'id' => $country->id, 'title' => $country->trashTitle()])
        ->and($denial->translatedMessage())->toBe($message);
})->with([
    'uk' => ['uk', 'Запис не можна відновити, доки пов’язаний запис «Євро» неактивний. Спершу зробіть його активним.'],
    'ru' => ['ru', 'Запись нельзя восстановить, пока связанная запись «Євро» неактивна. Сначала сделайте её активной.'],
    'en' => ['en', 'The record cannot be restored while the related record "Euro" is inactive. Make it active first.'],
]);

it('takes the option label of a parent that has one', function () {
    $parent = new class extends Country
    {
        protected $table = 'fixture_countries';

        public function optionLabel(): string
        {
            return 'EUR — Євро';
        }
    };
    $parent->forceFill(['id' => 7, 'code' => 'EU', 'name' => ['uk' => 'Євро']]);

    expect(TrashActionDenied::parentInactive($parent)->details['title'])->toBe('EUR — Євро');
});
