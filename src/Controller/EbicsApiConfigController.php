<?php

namespace Drupal\ebics_api\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Form\ConfigFormBase;

class EbicsApiConfigController extends ControllerBase {

  public function settings() {
    $form = \Drupal::formBuilder()->getForm('\Drupal\ebics_api\Form\EbicsApiSettingsForm');
    return $form;
  }
}
