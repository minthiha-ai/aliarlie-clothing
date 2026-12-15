<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ContactInfo extends Model
{
    protected $fillable = [
        'address_1_title',
        'address_1_text',
        'address_2_title',
        'address_2_text',
        'email',
        'phone',
        'social_facebook',
        'social_pinterest',
        'social_twitter',
        'social_instagram',
    ];

    /**
     * Social profiles that have a real URL; blank and "#" placeholders are skipped.
     *
     * @return array<string, string>
     */
    public function socialLinks(): array
    {
        return collect(['facebook', 'pinterest', 'twitter', 'instagram'])
            ->mapWithKeys(fn (string $network): array => [$network => $this->{"social_{$network}"}])
            ->filter(fn (?string $url): bool => Str::isUrl($url, ['http', 'https']))
            ->all();
    }
}
