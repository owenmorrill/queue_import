<?php

namespace Drupal\queue_import\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\file\Entity\File;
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
    $file = File::create([
      'uri' => 'public://' . $uri,
      'uid' => 0,
      'filename' => (string) utf8_encode(substr($uri, 0, 50)),
//      'filemime' => $mimetype,
      'status' => FILE_STATUS_PERMANENT,
    ]);
    // Create an image from a url.
    $fields = [
      'bundle' => 'image',
      'name' => $url,
      'field_media_image' => [
        'target_id' => $file,
        'alt' => strip_tags($image_metadata['caption_original']),
        'title' => strip_tags($image_metadata['caption_original']),
      ],
    ];
    $fields = array_filter($fields);
    $media = Media::create($fields);
    $media->save();
  }

  public static function setToTerm($name) {
    // Create a term from imported data.
    $term = Term::create([
      'name' => $name,
    ]);
    $term->save();

    return $term->id();
  }
}
