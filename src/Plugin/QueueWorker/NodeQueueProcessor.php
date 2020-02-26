<?php

namespace Drupal\queue_import\Plugin\QueueWorker;

use Drupal\Core\Queue\QueueWorkerBase;
use Drupal\node\Entity\Node;
use Drupal\queue_import\Controller\QueueImportController;

/**
 * Processes Article Imports.
 *
 * @QueueWorker(
 *   id = "node_queue_processor",
 *   title = @Translation("Task Worker: Node Queue Processor"),
 *   cron = {"time" = 60}
 * )
 */
class NodeQueueProcessor extends QueueWorkerBase {

  /**
   * {@inheritdoc}
   */
  public function processItem($data) {
    $terms = $data['tags'];
    $output_terms = [];
    foreach ($terms as $term) {
      $output_term = QueueImportController::setToTerm($term);
      $output_terms[] = $output_term;
    }

    $fields = [
      'type' => 'article',
      'title' => $data['title'],
      'body' => [
        'body_value' => $data['body'],
        'body_format' => 'full_html',
      ],
      'legacy_id' => $data['post_id'],
      'main_image' => QueueImportController::generateMediaEntity($data['featured_image']),
      'tags' => $output_terms,
    ];

    $node = Node::create($fields);
    $node->save();
  }

}
