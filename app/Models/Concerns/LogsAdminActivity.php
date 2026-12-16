<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Records what admins create, change and delete. Changes made by shoppers are not recorded.
 */
trait LogsAdminActivity
{
    protected static function bootLogsAdminActivity(): void
    {
        static::created(fn (self $model) => $model->logAdminActivity('created', $model->activitySnapshot()));

        static::updated(function (self $model): void {
            $changes = collect($model->getChanges())
                ->except(['created_at', 'updated_at', 'remember_token'])
                ->map(fn (mixed $new, string $field): array => $model->isSecretField($field)
                    ? ['value' => 'changed']
                    : ['old' => $model->getRawOriginal($field), 'new' => $new])
                ->all();

            if ($changes !== []) {
                $model->logAdminActivity('updated', $changes);
            }
        });

        static::deleted(fn (self $model) => $model->logAdminActivity('deleted', $model->activitySnapshot()));
    }

    /**
     * @return array<string, array{value: mixed}>
     */
    protected function activitySnapshot(): array
    {
        return collect($this->getAttributes())
            ->except(['id', 'created_at', 'updated_at', 'remember_token'])
            ->reject(fn (mixed $value, string $field): bool => $value === null || $this->isSecretField($field))
            ->map(fn (mixed $value): array => ['value' => $value])
            ->all();
    }

    protected function activityLabel(): ?string
    {
        return $this->order_code ?? $this->name ?? $this->sku ?? $this->product_name ?? null;
    }

    private function isSecretField(string $field): bool
    {
        return in_array($field, $this->getHidden(), true);
    }

    /**
     * @param  array<string, array<string, mixed>>  $changes
     */
    private function logAdminActivity(string $action, array $changes): void
    {
        $user = Auth::guard('web')->user();

        // An admin shopping in the same browser is acting as a customer.
        if (! $user instanceof User || request()->routeIs('shop.*')) {
            return;
        }

        ActivityLog::create([
            'user_id' => $user->is($this) && $action === 'deleted' ? null : $user->id,
            'user_name' => $user->name,
            'action' => $action,
            'subject_type' => class_basename($this),
            'subject_id' => $this->getKey(),
            'subject_label' => $this->activityLabel(),
            'details' => $changes,
            'ip_address' => request()->ip(),
        ]);
    }
}
