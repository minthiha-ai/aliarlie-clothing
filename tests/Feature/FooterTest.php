<?php

use App\Filament\Resources\NewsletterSubscribers\Pages\ListNewsletterSubscribers;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\ContactInfo;
use App\Models\NewsletterSubscriber;
use App\Models\Page;
use App\Models\User;
use Livewire\Livewire;

test('visitors can subscribe to the newsletter once', function () {
    foreach (['Aye@Example.com', 'aye@example.com'] as $email) {
        $this->from('/shop')->post(route('newsletter.store'), ['newsletter_email' => $email])
            ->assertRedirect('/shop')
            ->assertSessionHas('success');
    }

    expect(NewsletterSubscriber::sole()->email)->toBe('aye@example.com');
});

test('the newsletter rejects bad input', function (array $input, string $field) {
    $this->post(route('newsletter.store'), $input)->assertSessionHasErrors($field);

    expect(NewsletterSubscriber::count())->toBe(0);
})->with([
    [['newsletter_email' => 'nope'], 'newsletter_email'],
    [['newsletter_email' => ['a']], 'newsletter_email'],
    [['newsletter_email' => 'a@mailinator.com'], 'newsletter_email'],
    [['newsletter_email' => 'a@example.com', 'newsletter_website' => 'spam'], 'newsletter_website'],
]);

test('the newsletter form is rate limited', function () {
    foreach (range(1, 5) as $i) {
        $this->post(route('newsletter.store'), ['newsletter_email' => "a{$i}@example.com"]);
    }

    $this->post(route('newsletter.store'), ['newsletter_email' => 'a6@example.com'])->assertSessionHas('error');
    expect(NewsletterSubscriber::count())->toBe(5);
});

test('footer pages are linked only once published, with unsafe html removed', function () {
    $page = Page::firstWhere('slug', 'privacy-policy');

    $this->get(route('contact'))->assertOk()->assertDontSee('Privacy Policy')->assertDontSee('href="#"', false);
    $this->get('/pages/privacy-policy')->assertNotFound();

    $page->update(['body' => '<p>Our policy</p><script>alert(1)</script>', 'is_published' => true]);

    $this->get(route('contact'))->assertSee('/pages/privacy-policy');
    $this->get('/pages/privacy-policy')->assertOk()->assertSee('<p>Our policy</p>', false)->assertDontSee('alert(1)', false);
});

test('admins manage pages and subscribers', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]));
    $subscriber = NewsletterSubscriber::create(['email' => 'a@example.com']);
    $page = Page::first();

    Livewire::test(ListPages::class)->assertCanSeeTableRecords([$page]);
    Livewire::test(CreatePage::class)->assertOk();

    Livewire::test(EditPage::class, ['record' => $page->id])
        ->fillForm(['is_published' => true, 'body' => null])
        ->call('save')
        ->assertHasFormErrors(['body'])
        ->fillForm(['body' => '<p>Text</p>'])
        ->call('save')
        ->assertHasNoFormErrors();
    expect($page->refresh()->is_published)->toBeTrue();

    Livewire::test(ListNewsletterSubscribers::class)
        ->assertCanSeeTableRecords([$subscriber])
        ->callAction('download')
        ->assertFileDownloaded('newsletter-emails.txt', 'a@example.com'.PHP_EOL);
});

test('placeholder social links are hidden and real ones shown', function () {
    ContactInfo::query()->create([
        'social_facebook' => '#',
        'social_twitter' => '#',
        'social_instagram' => 'https://instagram.com/aliarlie',
    ]);

    $this->get(route('contact'))
        ->assertDontSee('href="#"', false)
        ->assertSee('https://www.facebook.com/aliarlieclothing')
        ->assertSee('https://instagram.com/aliarlie')
        ->assertDontSee('lastudioicon-b-twitter');
});
