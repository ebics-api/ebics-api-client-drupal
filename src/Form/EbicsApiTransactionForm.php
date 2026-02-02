<?php

namespace Drupal\ebics_api\Form;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\ebics_api\Service\EbicsApiClientService;
use Symfony\Component\DependencyInjection\ContainerInterface;

class EbicsApiTransactionForm extends FormBase implements ContainerInjectionInterface
{

  protected EbicsApiClientService $clientService;

  public function __construct(EbicsApiClientService $clientService)
  {
    $this->clientService = $clientService;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container)
  {
    return new static(
      $container->get('ebics_api.client')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId()
  {
    return 'ebics_api_transaction_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state)
  {
    $connections = $this->clientService->api()->connectionList()->body;

    $connectionOptions = [];
    foreach ($connections as $connection) {
      $connectionOptions[$connection['id']] = $connection['name'];
    }

    $form['connection_id'] = [
      '#type' => 'select',
      '#title' => $this->t('Connection'),
      '#options' => $connectionOptions,
      '#empty_option' => $this->t('- Select connection -'),
      '#ajax' => [
        'callback' => '::loadOrderTypes',
        'event' => 'change',
        'wrapper' => 'order-type-wrapper',
      ],
    ];

    $form['order_type_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'order-type-wrapper'],
    ];

    $selected_connection = $form_state->getValue('connection_id');

    $form['order_type_wrapper']['order_type'] = [
      '#type' => 'select',
      '#title' => $this->t('Order type'),
      '#options' => $this->getOrderTypes($selected_connection),
      '#empty_option' => $this->t('- Select order type -'),
      '#disabled' => empty($selected_connection),
    ];

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Submit'),
    ];

    return $form;
  }

  /**
   * AJAX callback: reload order types.
   */
  public function loadOrderTypes(array &$form, FormStateInterface $form_state)
  {
    return $form['order_type_wrapper'];
  }

  /**
   * Returns order types for a given connection.
   */
  protected function getOrderTypes(?string $connectionId): array
  {
    if (!$connectionId) {
      return [];
    }

    try {
      $orderTypes = $this->clientService->api()->keyringOrderTypes([
        'connection_id' => $connectionId,
      ]);
    } catch (\Exception $e) {
      return [];
    }

    $orderTypeOptions = [];
    foreach ($orderTypes as $orderType) {
      $orderTypeOptions[$orderType['id']] = $orderType['name'] . ' - ' . $orderType['description'];
    }

    return $orderTypeOptions;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state)
  {
    $this->messenger()->addStatus($this->t(
      'Connection: @c, Order type: @o',
      [
        '@c' => $form_state->getValue('connection_id'),
        '@o' => $form_state->getValue('order_type'),
      ]
    ));
  }

}
