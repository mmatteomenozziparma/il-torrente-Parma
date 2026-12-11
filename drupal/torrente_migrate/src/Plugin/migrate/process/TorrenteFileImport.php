<?php

namespace Drupal\torrente_migrate\Plugin\migrate\process;

use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\file\Entity\File;
use Drupal\migrate\MigrateException;
use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;

/**
 * Scarica un file da un URL (o lo copia da un percorso locale) e crea l'entità File.
 *
 * Sostituisce "file_import" del modulo contrib migrate_file, che non esiste per
 * Drupal 11. Restituisce l'id del file, da usare in un campo file/immagine.
 *
 * Esempio:
 * @code
 * field_media_image/target_id:
 *   plugin: torrente_file_import
 *   source: url
 *   destination: 'public://torrente/'
 * @endcode
 *
 * @MigrateProcessPlugin(
 *   id = "torrente_file_import"
 * )
 */
class TorrenteFileImport extends ProcessPluginBase
{
    public function transform($value, MigrateExecutableInterface $migrate_executable, Row $row, $destination_property)
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $dir = rtrim($this->configuration['destination'] ?? 'public://torrente/', '/').'/';
        $name = rawurldecode(basename((string) parse_url($value, PHP_URL_PATH)));
        $uri = $dir.$name;

        $existing = \Drupal::entityTypeManager()->getStorage('file')->loadByProperties(['uri' => $uri]);
        if ($existing) {
            return reset($existing)->id();
        }

        /** @var \Drupal\Core\File\FileSystemInterface $fs */
        $fs = \Drupal::service('file_system');
        $fs->prepareDirectory($dir, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);

        if (preg_match('#^https?://#i', $value)) {
            try {
                $data = (string) \Drupal::httpClient()->get($value, ['timeout' => 60])->getBody();
            } catch (\Throwable $e) {
                throw new MigrateException("Download non riuscito: $value ({$e->getMessage()})");
            }
            $uri = $fs->saveData($data, $uri, FileExists::Replace);
        } else {
            if (! is_readable($value)) {
                throw new MigrateException("File non trovato: $value");
            }
            $uri = $fs->copy($value, $uri, FileExists::Replace);
        }

        $file = File::create(['uri' => $uri, 'uid' => 1, 'status' => 1]);
        $file->save();

        return $file->id();
    }
}
