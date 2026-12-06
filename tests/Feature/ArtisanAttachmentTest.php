<?php

use App\Filament\Artisan\Pages\ArtisanProfile;
use App\Models\Artisan;
use App\Models\Category;
use App\Models\City;
use App\Models\Country;
use App\Models\Service;
use App\Models\State;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

function makeAttachmentArtisan(string $suffix, ?User $owner = null): Artisan
{
    $category = Category::create(['name' => 'Cleaning', 'slug' => 'cleaning-'.$suffix, 'icon' => 'x']);
    $country = Country::create(['shortname' => 'CH', 'name' => 'Switzerland', 'slug' => 'switzerland-'.$suffix, 'phonecode' => '+41']);
    $state = State::create(['name' => 'Basel', 'country_id' => $country->id]);
    $city = City::create(['name' => 'Basel', 'state_id' => $state->id]);

    $owner ??= User::create([
        'name' => 'Artisan Owner '.$suffix,
        'email' => 'artisan-owner-'.$suffix.'@test.com',
        'password' => 'password',
        'user_type' => 2,
        'email_verified_at' => now(),
    ]);

    return Artisan::create([
        'full_name' => 'Attachment Artisan '.$suffix,
        'profile_photo' => 'photo.jpg',
        'cover_photo' => 'cover.jpg',
        'user_id' => $owner->id,
        'category_id' => $category->id,
        'experience_in_year' => 5,
        'date_of_birth' => '1990-01-01',
        'profession' => 'Cleaner',
        'currency' => 'CHF',
        'country_id' => $country->id,
        'state_id' => $state->id,
        'city_id' => $city->id,
        'address' => '1 Test Street',
        'biography' => 'Bio',
    ]);
}

function makeAttachmentCustomer(string $suffix): User
{
    return User::create([
        'name' => 'Viewer '.$suffix,
        'email' => 'viewer-'.$suffix.'@test.com',
        'password' => 'password',
        'user_type' => 0,
        'email_verified_at' => now(),
    ]);
}

test('the artisan dashboard profile form accepts a pdf cv upload', function () {
    $owner = makeAttachmentCustomer('profile-form');
    $owner->forceFill(['user_type' => 2])->save();
    makeAttachmentArtisan('profile-form', $owner);

    $this->actingAs($owner);
    Filament::setCurrentPanel(Filament::getPanel('artisan'));

    $form = Livewire::test(ArtisanProfile::class)->instance()->getSchema('form');

    expect($form->getComponentByStatePath('video_cv'))
        ->toBeInstanceOf(FileUpload::class);
});

test('the paperclip icon only appears when a pdf cv is attached', function () {
    $artisan = makeAttachmentArtisan('attachment');

    $this->actingAs(makeAttachmentCustomer('attachment-viewer'))
        ->get(route('artisan.show', [
            'artisan' => $artisan->id,
            'slug' => Str::slug($artisan->full_name),
        ]))
        ->assertOk()
        ->assertSee('Personal Statement')
        ->assertDontSee('View CV (PDF)');

    Storage::disk('public')->put('artisan-cvs/profile.pdf', '%PDF-1.4 test');
    $artisan->update(['video_cv' => 'artisan-cvs/profile.pdf']);

    $this->actingAs(makeAttachmentCustomer('attachment-viewer-2'))
        ->get(route('artisan.show', [
            'artisan' => $artisan->id,
            'slug' => Str::slug($artisan->full_name),
        ]))
        ->assertOk()
        ->assertSee('View CV (PDF)')
        ->assertSee('storage/artisan-cvs/profile.pdf');

    $artisan->update(['video_cv' => 'artisan-cvs/missing-'.Str::random(8).'.pdf']);

    $this->actingAs(makeAttachmentCustomer('attachment-viewer-3'))
        ->get(route('artisan.show', [
            'artisan' => $artisan->id,
            'slug' => Str::slug($artisan->full_name),
        ]))
        ->assertOk()
        ->assertDontSee('View CV (PDF)');
});

test('the service attachment icon links to an available service image', function () {
    $artisan = makeAttachmentArtisan('service-link');

    Service::create([
        'title' => 'Deep cleaning',
        'user_id' => $artisan->user_id,
        'slug' => 'deep-cleaning-service-link',
        'featured_image' => 'https://example.com/service.jpg',
        'pdf_attachment' => 'service-pdfs/service.pdf',
        'video_link' => 'https://www.youtube.com/watch?v=example',
        'content' => 'A thorough deep cleaning service for homes and offices.',
    ]);

    Storage::disk('public')->put('service-pdfs/service.pdf', '%PDF-1.4 service');

    $this->actingAs(makeAttachmentCustomer('service-link-viewer'))
        ->get(route('artisan.show', [
            'artisan' => $artisan->id,
            'slug' => Str::slug($artisan->full_name),
        ]))
        ->assertOk()
        ->assertSee('Watch service video')
        ->assertSee('https://www.youtube.com/watch?v=example')
        ->assertSee('View service PDF')
        ->assertSee('storage/service-pdfs/service.pdf');
});

test('the service attachment icon is hidden when no service file is available', function () {
    $artisan = makeAttachmentArtisan('service-missing');

    Service::create([
        'title' => 'Deep cleaning',
        'user_id' => $artisan->user_id,
        'slug' => 'deep-cleaning-service-missing',
        'featured_image' => 'services/missing-'.Str::random(12).'.jpg',
        'pdf_attachment' => 'service-pdfs/missing-'.Str::random(12).'.pdf',
        'content' => 'A thorough deep cleaning service for homes and offices.',
    ]);

    $this->actingAs(makeAttachmentCustomer('service-missing-viewer'))
        ->get(route('artisan.show', [
            'artisan' => $artisan->id,
            'slug' => Str::slug($artisan->full_name),
        ]))
        ->assertOk()
        ->assertDontSee('View service PDF');
});
