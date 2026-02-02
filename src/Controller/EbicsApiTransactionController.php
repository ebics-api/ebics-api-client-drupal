<?php

namespace Drupal\ebics_api\Controller;

use Drupal\Core\Controller\ControllerBase;

class EbicsApiTransactionController extends ControllerBase
{

  public function form()
  {
    $form = \Drupal::formBuilder()->getForm('\Drupal\ebics_api\Form\EbicsApiTransactionForm');
    return $form;
  }
}
