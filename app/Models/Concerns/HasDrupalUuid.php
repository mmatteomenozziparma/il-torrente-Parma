<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

/**
 * Assegna un UUID stabile alla colonna `uuid` (non alla chiave primaria),
 * come fanno le entità Drupal. L'UUID resta uguale anche dopo una migrazione.
 */
trait HasDrupalUuid
{
    use HasUuids;

    public function uniqueIds(): array
    {
        return ['uuid'];
    }
}
