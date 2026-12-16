<?php

namespace App\Models\Concerns;

/**
 * Refuses to delete a record while doing so would erase orders or products.
 *
 * Foreign keys enforce the same rule in the database; this gives admins a reason instead of an error.
 */
trait BlocksUnsafeDeletion
{
    protected static function bootBlocksUnsafeDeletion(): void
    {
        static::deleting(fn (self $model): ?bool => $model->deletionBlocker() === null ? null : false);
    }

    /**
     * Why this record must be kept, or null when it is safe to delete.
     */
    abstract public function deletionBlocker(): ?string;
}
