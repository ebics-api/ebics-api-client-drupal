<?php

namespace Drupal\ebics_api\Controller;

use Drupal\Core\Controller\ControllerBase;

/**
 * Provides a route response for the EBICS transaction form.
 */
class EbicsApiTransactionController extends ControllerBase {

  /**
   * Returns the EBICS transaction form.
   *
   * @return array
   * The render array for the transaction form.
   */
  public function form(): array {
    return $this->formBuilder()->getForm('\Drupal\ebics_api\Form\EbicsApiTransactionForm');
  }

}
