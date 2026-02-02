<?php

namespace Drupal\ebics_api\Controller;

use Drupal\Core\Controller\ControllerBase;

class EbicsApiConnectionsController extends ControllerBase
{

  public function build()
  {
    return [
      '#markup' => '<p>Connections content here</p>',
    ];
  }
}
