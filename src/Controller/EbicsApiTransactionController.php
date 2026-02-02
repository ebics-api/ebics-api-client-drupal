<?php

namespace Drupal\ebics_api\Controller;

use Drupal\Core\Controller\ControllerBase;

class EbicsApiConfigController extends ControllerBase
{

  public function settings()
  {
    $form = \Drupal::formBuilder()->getForm('\Drupal\ebics_api\Form\EbicsApiSettingsForm');
    return $form;
  }
}
