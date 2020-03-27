<?php

namespace Drupal\queue_import\Commands;

use Drupal\queue_import\Controller\DataSourceConnection;
use Drush\Commands\DrushCommands;

/**
 * A Drush commandfile.
 *
 * In addition to this file, you need a drush.services.yml
 * in root of your module, and a composer.json file that provides the name
 * of the services file to use.
 */
class QueueImportCommands extends DrushCommands {

  /**
   * Importing Drupal content.
   *
   * @command queue-import:drupal
   * @aliases qid7
   * @usage queue-import:drupal
   *   Imports Drupal content.
   */
  public function importDrupalContent() {
    $queue = \Drupal::queue('node_queue_processor');
    $queue->createQueue();
    $data = [];

    $query = "select nid, type from node";
    $output = DataSourceConnection::DataSourceQuery($query);

    foreach ($output as $node) {
      $data['type'] = $node['type'];
      $data = DataSourceConnection::GetDrupalFields($node['nid']);
      $queue->createItem($data);
      $this->output()->writeln("Queued: " . $node['nid']);
    }
  }

  /**
   * Test importing articles.
   *
   * @command queue-import:test-article
   * @aliases itest
   * @usage queue-import:test-article
   *   Imports a test article.
   */
  public function importTest() {
    $data = [
      'title' => 'Greatest Import Test Ever',
      'body' => '<p>This will import to the node__body table as the body_value.</p>',
      'main_image' => 'https://thebikeshed.cc/wp-content/uploads/2014/07/Pacific-MC-CX-z.jpg',
      'tags' => ['cx500', 'cafe racer', 'refurbish', 'build'],
      'post_id' => 1,
    ];

    $queue = \Drupal::queue('node_queue_processor');
    $queue->createQueue();
    $queue->createItem($data);
  }
}
