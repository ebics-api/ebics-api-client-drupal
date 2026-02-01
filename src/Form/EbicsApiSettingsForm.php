<?php

namespace Drupal\ebics_api\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

class EbicsApiSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['ebics_api.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'ebics_api_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('ebics_api.settings');

    $form['example_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Example text'),
      '#default_value' => $config->get('example_text') ?? '',
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->config('ebics_api.settings')
      ->set('example_text', $form_state->getValue('example_text'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
