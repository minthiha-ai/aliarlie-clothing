<?php

namespace App\Http\Controllers;

use App\Http\Requests\NewsletterStoreRequest;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;

class NewsletterController extends Controller
{
    public function store(NewsletterStoreRequest $request): RedirectResponse
    {
        NewsletterSubscriber::query()->createOrFirst(['email' => $request->validated('newsletter_email')]);

        // Same reply for new and existing addresses, so it does not reveal who is subscribed.
        return back()->with('success', 'Thank you for subscribing.');
    }
}
