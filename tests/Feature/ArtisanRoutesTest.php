<?php

use App\Filament\Artisan\Pages\ArtisanProfile;
use App\Livewire\FilterSection;
use App\Models\Artisan;
use App\Models\Category;
use App\Models\City;
use App\Models\Country;
use App\Models\State;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

function seedRouteDirectory(): array
{
    $cleaning = Category::create(['name' => 'Cleaning', 'slug' => 'cleaning', 'icon' => 'x']);
    $tutoring = Category::create(['name' => 'Tutoring and Education', 'slug' => 'tutoring-and-education', 'icon' => 'x']);

    $bangladesh = Country::create(['shortname' => 'BD', 'name' => 'Bangladesh', 'slug' => 'bangladesh', 'phonecode' => '+880']);
    $dhakaState = State::create(['name' => 'Dhaka', 'country_id' => $bangladesh->id]);
    $dhaka = City::create(['name' => 'Dhaka', 'state_id' => $dhakaState->id]);

    $france = Country::create(['shortname' => 'FR', 'name' => 'France', 'slug' => 'france', 'phonecode' => '+33']);
    $brittany = State::create(['name' => 'Brittany', 'country_id' => $france->id]);
    $rennes = City::create(['name' => 'Rennes', 'state_id' => $brittany->id]);

    $makeArtisan = function (string $name, string $email, Category $category, Country $country, State $state, City $city, string $experience, string $createdAt, ?float $hourlyRate = null): Artisan {
        $user = User::create(['name' => $name, 'email' => $email, 'password' => 'password', 'user_type' => 2]);

        $artisan = Artisan::create([
            'full_name' => $name,
            'profile_photo' => 'photo.jpg',
            'cover_photo' => 'cover.jpg',
            'user_id' => $user->id,
            'category_id' => $category->id,
            'experience_in_year' => $experience,
            'last_education' => 'Diploma',
            'date_of_birth' => '1990-01-01',
            'profession' => 'Cleaner',
            'hourly_rate' => $hourlyRate,
            'currency' => 'EUR',
            'country_id' => $country->id,
            'state_id' => $state->id,
            'city_id' => $city->id,
            'address' => '1 Test Street',
            'biography' => 'Bio',
        ]);
        $artisan->created_at = $createdAt;
        $artisan->save();

        return $artisan;
    };

    // Same country + category, different likes/experience/age.
    $liked = $makeArtisan('Liked Artisan', 'liked@test.com', $cleaning, $bangladesh, $dhakaState, $dhaka, '3', '2024-06-01 10:00:00', 25);
    $veteran = $makeArtisan('Veteran Artisan', 'veteran@test.com', $cleaning, $bangladesh, $dhakaState, $dhaka, '10', '2023-01-01 10:00:00', 40);
    $rookie = $makeArtisan('Rookie Artisan', 'rookie@test.com', $cleaning, $bangladesh, $dhakaState, $dhaka, '1', '2025-01-01 10:00:00', 15);
    $french = $makeArtisan('French Artisan', 'french@test.com', $cleaning, $france, $brittany, $rennes, '8', '2023-06-01 10:00:00');
    $tutor = $makeArtisan('Dhaka Tutor', 'tutor@test.com', $tutoring, $bangladesh, $dhakaState, $dhaka, '6', '2024-01-01 10:00:00');

    $like = function (Artisan $artisan, int $count, int $likersOffset = 100): void {
        foreach (range(1, $count) as $i) {
            $voter = User::create([
                'name' => "Voter {$artisan->id}-{$i}",
                'email' => "voter-{$artisan->id}-{$i}-{$likersOffset}@test.com",
                'password' => 'password',
                'user_type' => 0,
            ]);
            DB::table('artisan_user')->insert([
                'user_id' => $voter->id,
                'artisan_id' => $artisan->id,
                'reaction' => 'like',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    };

    $like($liked, 5);
    $like($veteran, 1);
    $like($french, 9);

    return compact('cleaning', 'tutoring', 'bangladesh', 'france', 'liked', 'veteran', 'rookie', 'french', 'tutor');
}

function verifiedUser(): User
{
    return User::create([
        'name' => 'Verified User',
        'email' => 'verified@test.com',
        'password' => 'password',
        'user_type' => 0,
        'email_verified_at' => now(),
    ]);
}

test('listing shows matching artisans ranked by likes, experience, then seniority', function () {
    $seeded = seedRouteDirectory();

    $response = $this->get('/artisans/bangladesh/cleaning');

    $response->assertOk()
        ->assertSeeInOrder(['Liked Artisan', 'Veteran Artisan', 'Rookie Artisan'])
        ->assertDontSee('French Artisan')
        ->assertDontSee('Dhaka Tutor');
});

test('listing displays the artisan skills, profession and experience', function () {
    $seeded = seedRouteDirectory();
    $seeded['liked']->update(['skills' => ['Deep cleaning', 'Sanitising', 'Laundry']]);

    $this->get('/artisans/bangladesh/cleaning')
        ->assertOk()
        ->assertSeeInOrder(['Deep cleaning', 'Sanitising', 'Laundry'])
        ->assertSee('Cleaner')
        ->assertDontSee('Full-time')
        ->assertDontSee('Diploma');
});

test('profession options are limited to the selected category', function () {
    $seeded = seedRouteDirectory();

    $options = Category::professionOptions($seeded['cleaning']->id);

    expect($options)
        ->toHaveKey('Cleaner')
        ->toHaveKey('Deep Cleaning Specialist')
        ->not->toHaveKey('Electrician')
        ->and(Category::professionOptions(null))->toBe([]);
});

test('artisan profile edit page includes the skills field', function () {
    seedRouteDirectory();

    $user = User::where('email', 'liked@test.com')->firstOrFail();
    $user->forceFill(['email_verified_at' => now()])->save();

    $this->actingAs($user)
        ->get('/artisan/artisan-profile')
        ->assertOk()
        ->assertSee('Skills')
        ->assertSee('x-on:keydown.capture', false)
        ->assertSee('minlength="3"', false)
        ->assertSee('maxlength="35"', false)
        ->assertSee('State')
        ->assertDontSee('All Rights Reserved');
});

test('artisan profile initializes form state for users without an artisan record', function () {
    seedRouteDirectory();

    $user = User::create([
        'name' => 'New Artisan',
        'email' => 'new-artisan@test.com',
        'password' => 'password',
        'user_type' => 2,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('artisan'));

    $component = Livewire::test(ArtisanProfile::class);

    expect($component->get('data'))
        ->toHaveKey('is_active')
        ->toHaveKey('country_id')
        ->toHaveKey('state_id')
        ->toHaveKey('city_id')
        ->and($component->get('data.is_active'))->toBeTrue();
});

test('artisan profile state and city options follow the selected country and state', function () {
    $seeded = seedRouteDirectory();

    $user = User::where('email', 'liked@test.com')->firstOrFail();
    $user->forceFill(['email_verified_at' => now()])->save();

    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('artisan'));

    $franceState = $seeded['france']->states()->firstOrFail();
    $franceCity = $franceState->cities()->firstOrFail();

    $component = Livewire::test(ArtisanProfile::class)
        ->fillForm(['country_id' => $seeded['france']->id]);

    $form = $component->instance()->getSchema('form');
    $stateSelect = $form->getComponentByStatePath('state_id');

    expect($stateSelect->getOptions())
        ->toHaveKey($franceState->id)
        ->not->toHaveKey($seeded['bangladesh']->states()->firstOrFail()->id);

    expect($stateSelect->hasDynamicOptions())->toBeFalse()
        ->and($stateSelect->getKey(isAbsolute: false))->toBe('state-'.$seeded['france']->id);

    $component->fillForm(['country_id' => $seeded['bangladesh']->id]);

    $form = $component->instance()->getSchema('form');

    expect($form->getComponentByStatePath('state_id')->getKey(isAbsolute: false))
        ->toBe('state-'.$seeded['bangladesh']->id);

    $component->fillForm([
        'country_id' => $seeded['france']->id,
        'state_id' => $franceState->id,
    ]);

    $form = $component->instance()->getSchema('form');
    $citySelect = $form->getComponentByStatePath('city_id');

    expect($citySelect->getOptions())
        ->toHaveKey($franceCity->id);

    expect($citySelect->hasDynamicOptions())->toBeFalse()
        ->and($citySelect->getKey(isAbsolute: false))->toBe('city-'.$franceState->id);
});

test('artisan profile requires between three and five skills', function () {
    $seeded = seedRouteDirectory();

    $user = User::where('email', 'liked@test.com')->firstOrFail();
    $user->forceFill(['email_verified_at' => now()])->save();

    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('artisan'));

    $requiredFields = [
        'cover_photo' => UploadedFile::fake()->image('cover.jpg'),
        'profile_photo' => UploadedFile::fake()->image('profile.jpg'),
    ];

    Livewire::test(ArtisanProfile::class)
        ->fillForm([...$requiredFields, 'skills' => ['One', 'Two']])
        ->call('save')
        ->assertHasFormErrors(['skills']);

    Livewire::test(ArtisanProfile::class)
        ->fillForm([...$requiredFields, 'skills' => ['One', 'Two', 'Three', 'Four', 'Five', 'Six']])
        ->call('save')
        ->assertHasFormErrors(['skills']);

    Livewire::test(ArtisanProfile::class)
        ->fillForm([...$requiredFields, 'skills' => ['One', 'Two', 'Three']])
        ->call('save')
        ->assertHasNoFormErrors(['skills']);

    expect($seeded['liked']->fresh()->skills)->toBe(['One', 'Two', 'Three']);
});

test('artisan profile requires each skill to be between three and thirty-five characters', function () {
    seedRouteDirectory();

    $user = User::where('email', 'liked@test.com')->firstOrFail();
    $user->forceFill(['email_verified_at' => now()])->save();

    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('artisan'));

    $requiredFields = [
        'cover_photo' => UploadedFile::fake()->image('cover.jpg'),
        'profile_photo' => UploadedFile::fake()->image('profile.jpg'),
    ];

    Livewire::test(ArtisanProfile::class)
        ->fillForm([...$requiredFields, 'skills' => ['AB', 'Valid skill', 'Another skill']])
        ->call('save')
        ->assertHasFormErrors(['skills.0']);

    Livewire::test(ArtisanProfile::class)
        ->fillForm([...$requiredFields, 'skills' => [str_repeat('A', 36), 'Valid skill', 'Another skill']])
        ->call('save')
        ->assertHasFormErrors(['skills.0']);

    Livewire::test(ArtisanProfile::class)
        ->fillForm([...$requiredFields, 'skills' => ['ABC', str_repeat('A', 35), 'Another skill']])
        ->call('save')
        ->assertHasNoFormErrors(['skills']);
});

test('artisan profile can be created without profession type, experience and education', function () {
    $seeded = seedRouteDirectory();

    $user = User::create([
        'name' => 'New Artisan',
        'email' => 'new-artisan-profile@test.com',
        'password' => 'password',
        'user_type' => 2,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('artisan'));

    $bangladeshState = $seeded['bangladesh']->states()->firstOrFail();
    $bangladeshCity = $bangladeshState->cities()->firstOrFail();

    Livewire::test(ArtisanProfile::class)
        ->fillForm([
            'cover_photo' => UploadedFile::fake()->image('cover.jpg'),
            'profile_photo' => UploadedFile::fake()->image('profile.jpg'),
            'full_name' => 'New Artisan',
            'category_id' => $seeded['cleaning']->id,
            'profession' => 'Cleaner',
            'skills' => ['Deep cleaning', 'Sanitising', 'Laundry'],
            'currency' => 'EUR',
            'rate_type' => 'Per day',
            'date_of_birth' => '1990-01-01',
            'country_id' => $seeded['bangladesh']->id,
            'state_id' => $bangladeshState->id,
            'city_id' => $bangladeshCity->id,
            'address' => '1 Test Street',
            'biography' => 'Bio',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $artisan = Artisan::where('user_id', $user->id)->firstOrFail();

    expect($artisan->profession)->toBe('Cleaner')
        ->and($artisan->rate_type)->toBe('Per day')
        ->and($artisan->profession_type)->toBeNull()
        ->and($artisan->experience_in_year)->toBeNull()
        ->and($artisan->last_education)->toBeNull();
});

test('listing displays the artisan account status', function () {
    $seeded = seedRouteDirectory();
    $seeded['liked']->update(['is_active' => false]);

    $this->get('/artisans/bangladesh/cleaning')
        ->assertOk()
        ->assertSee('Out of service')
        ->assertSee('Active');
});

test('listing and profile show the artisan pricing rate type', function () {
    $seeded = seedRouteDirectory();

    $seeded['liked']->update(['rate_type' => 'Per day', 'hourly_rate' => 50]);
    $seeded['veteran']->update(['rate_type' => 'Free']);
    $seeded['rookie']->update(['rate_type' => 'Price on request', 'hourly_rate' => null]);

    $this->get('/artisans/bangladesh/cleaning')
        ->assertOk()
        ->assertSee('€50/day')
        ->assertSee('Free')
        ->assertSee('On request')
        ->assertDontSee('€40')
        ->assertDontSee('€15');

    $this->actingAs(verifiedUser())
        ->get('/artisan/'.$seeded['liked']->id.'/liked-artisan')
        ->assertOk()
        ->assertSee('€50/day');
});

test('listing can be sorted by price and satisfaction', function () {
    seedRouteDirectory();

    $this->get('/artisans/bangladesh/cleaning?sort=price_desc')
        ->assertOk()
        ->assertSeeInOrder(['Veteran Artisan', 'Liked Artisan', 'Rookie Artisan']);

    $this->get('/artisans/bangladesh/cleaning?sort=price_asc')
        ->assertOk()
        ->assertSeeInOrder(['Rookie Artisan', 'Liked Artisan', 'Veteran Artisan']);

    $this->get('/artisans/bangladesh/cleaning?sort=satisfaction_desc')
        ->assertOk()
        ->assertSeeInOrder(['Liked Artisan', 'Veteran Artisan', 'Rookie Artisan']);
});

test('listing sort control starts with a neutral apply filter placeholder', function () {
    seedRouteDirectory();

    $this->get('/artisans/bangladesh/cleaning')
        ->assertOk()
        ->assertSee('Apply filter')
        ->assertSee('app-searchbar-sort-icon', false)
        ->assertSee('app-searchbar-sort-chevron', false)
        ->assertDontSee('Sort by');
});

test('country list is ordered alphabetically', function () {
    foreach (['Bangladesh', 'India', 'United Kingdom', 'United States', 'Canada', 'Switzerland', 'Australia', 'France'] as $index => $name) {
        Country::create([
            'shortname' => 'C'.$index,
            'name' => $name,
            'slug' => str()->slug($name),
            'phonecode' => '+1',
        ]);
    }

    $ordered = Country::ordered()->pluck('name')->take(8)->all();

    expect($ordered)->toBe([
        'Australia',
        'Bangladesh',
        'Canada',
        'France',
        'India',
        'Switzerland',
        'United Kingdom',
        'United States',
    ]);
});

test('clicking a category after selecting a country opens the listing', function () {
    $seeded = seedRouteDirectory();

    Livewire::test(FilterSection::class)
        ->set('selectedCountry', $seeded['bangladesh']->id)
        ->call('updateSelectedCategory', $seeded['cleaning']->id)
        ->assertRedirect('/artisans/bangladesh/cleaning');
});

test('clicking a category without a country shows an error instead', function () {
    $seeded = seedRouteDirectory();

    Livewire::test(FilterSection::class)
        ->call('updateSelectedCategory', $seeded['cleaning']->id)
        ->assertHasErrors(['selectedCountry'])
        ->assertNoRedirect();
});

test('listing rejects unknown country or category slugs', function () {
    seedRouteDirectory();

    $this->get('/artisans/neverland/cleaning')->assertNotFound();
    $this->get('/artisans/bangladesh/nevertrade')->assertNotFound();
});

test('legacy listing url redirects to the dynamic url', function () {
    $seeded = seedRouteDirectory();

    $this->withSession(['filter_values' => [
        'country_id' => $seeded['bangladesh']->id,
        'state_id' => null,
        'city_id' => null,
        'category_id' => $seeded['cleaning']->id,
    ]])->get('/filtered-artisans')->assertRedirect('/artisans/bangladesh/cleaning');
});

test('legacy listing url without a selection goes home', function () {
    $this->get('/filtered-artisans')->assertRedirect('/');
});

test('profile renders on its canonical url for verified users', function () {
    $seeded = seedRouteDirectory();

    $this->actingAs(verifiedUser())
        ->get('/artisan/'.$seeded['liked']->id.'/liked-artisan')
        ->assertOk()
        ->assertSee('Liked Artisan');
});

test('profile requires authentication', function () {
    $seeded = seedRouteDirectory();

    $this->get('/artisan/'.$seeded['liked']->id.'/liked-artisan')->assertRedirect('/login');
});

test('legacy profile url redirects to the canonical url', function () {
    $seeded = seedRouteDirectory();

    $this->actingAs(verifiedUser())
        ->get('/artisan-detail/'.$seeded['liked']->id)
        ->assertRedirect('/artisan/'.$seeded['liked']->id.'/liked-artisan');
});

test('profile with a wrong slug redirects to the canonical url', function () {
    $seeded = seedRouteDirectory();

    $this->actingAs(verifiedUser())
        ->get('/artisan/'.$seeded['liked']->id.'/wrong-slug')
        ->assertRedirect('/artisan/'.$seeded['liked']->id.'/liked-artisan');
});
