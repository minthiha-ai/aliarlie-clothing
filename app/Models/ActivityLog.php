<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A record of one change an admin made. Rows are written once and never edited.
 */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'user_name',
        'action',
        'subject_type',
        'subject_id',
        'subject_label',
        'details',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return list<string>
     */
    public function detailLines(): array
    {
        return collect($this->details ?? [])
            ->map(fn (array $change, string $field): string => $field.': '.(array_key_exists('old', $change)
                ? $this->readable($change['old']).' → '.$this->readable($change['new'])
                : $this->readable($change['value'])))
            ->values()
            ->all();
    }

    private function readable(mixed $value): string
    {
        return match (true) {
            $value === null, $value === '' => '(empty)',
            is_bool($value) => $value ? 'yes' : 'no',
            is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            default => (string) $value,
        };
    }
}
