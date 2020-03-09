<?php

namespace Drupal\queue_import\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\File\FileSystemInterface;
use Drupal\taxonomy\Entity\Term;
use Drupal\media\Entity\Media;

/**
 * Class ImportContentController.
 */
class QueueImportController extends ControllerBase {

  public static function queryData($query) {
    // Query legacy data source here.
  }

  public static function generateMediaEntity($uri) {
    $fid = NULL;
    $moduleHandler = \Drupal::service('module_handler');
    if ($moduleHandler->moduleExists('media')) {
      $data = file_get_contents($uri);
      $file = file_save_data($data, "public://test.jpg", FileSystemInterface::EXISTS_RENAME);
      $fid = $file->id();

      // Create an image from a url.
      $fields = [
        'bundle' => 'image',
        'name' => 'Queue Import Test Image',
        'field_media_image' => [
          'target_id' => $fid,
          'alt' => '',
          'title' => '',
        ],
      ];
      $fields = array_filter($fields);
      $media = Media::create($fields);
      $media->save();
    }
    else {
      \Drupal::logger('queue_import')->error('Media module not enabled.');
    }
    // We're creating a media entity, but we're not altering content types, so just the image.
    return $fid;
  }

  public static function setToTerm($name) {
    // Create a term from imported data.
    $term = Term::create([
      'vid' => 'tags',
      'name' => $name,
    ]);
    $term->save();

    return $term->id();
  }
}
