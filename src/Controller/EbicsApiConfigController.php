<?php

namespace Drupal\ebics_api\Controller;

use Drupal\Core\Controller\ControllerBase;

/**
 * Provides route responses for EBICS API configuration.
 */
class EbicsApiConfigController extends ControllerBase {

  /**
   * Returns the EBICS API settings form.
   *
   * @return array
   * The render array for the settings form.
   */
  public function settings(): array {
    return $this->formBuilder()->getForm('\Drupal\ebics_api\Form\EbicsApiSettingsForm');
  }

}
