<?php

namespace Drupal\torrente_migrate\Plugin\migrate\process;

use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;

/**
 * Trasforma [{type, id}, ...] di JSON:API in una lista di UUID.
 *
 * @MigrateProcessPlugin(
 *   id = "extract_ids_from_refs",
 *   handle_multiples = TRUE
 * )
 */
class ExtractIdsFromRefs extends ProcessPluginBase
{
    public function transform($value, MigrateExecutableInterface $migrate_executable, Row $row, $destination_property)
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter(array_map(fn ($ref) => is_array($ref) ? ($ref['id'] ?? null) : null, $value)));
    }

    /**
     * La lista restituita va passata elemento per elemento ai plugin successivi
     * (es. migration_lookup), non come un unico ID composto.
     */
    public function multiple(): bool
    {
        return true;
    }
}
