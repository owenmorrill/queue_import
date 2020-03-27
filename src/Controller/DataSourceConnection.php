<?php

namespace Drupal\queue_import\Controller;

use Drupal\Core\Controller\ControllerBase;

/**
 * Class DataSourceConnection.
 */
class DataSourceConnection extends ControllerBase {

  /**
   * Start field building process for content type imports.
   */
  public static function GetDrupalFields($nid) {
    $output = [];
    $fields = self::DataSourceQuery("SELECT field_name FROM field_config")->fetch_all();

    if (is_array($fields)) {
      foreach ($fields as $field) {
        $info = $field[0];
        $field_data = self::DataSourceQuery("SELECT * from field_data_$info where entity_id = '$nid'")->fetch_all();
        $output[$info] = $field_data;
      }
    }

    return $output;
  }

  /**
   * Connect to mysql database (Drupal 7).
   */
  public static function DataSourceQuery($query) {
    $config = \Drupal::config('queue_import.settings');

    try {
      $hostname = $config->get('db_host');
      $dbname = $config->get('db_dbname');
      $username = $config->get('db_username');
      $pw = $config->get('db_password');
      $mysql = mysqli_connect($hostname, $username, $pw, $dbname);

      $results = $mysql->query($query);

      mysqli_close($mysql);

      return $results;
    }
    catch (\Exception $e) {
      echo "Failed to get DB handle: " . $e->getMessage() . "\n";
      exit;

    }

  }
}
