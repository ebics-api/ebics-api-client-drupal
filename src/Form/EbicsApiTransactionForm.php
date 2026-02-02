<?php

namespace Drupal\ebics_api\Form;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\ebics_api\Service\EbicsApiClientService;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a form for EBICS API transactions.
 */
class EbicsApiTransactionForm extends FormBase implements ContainerInjectionInterface {

  /**
   * The EBICS API client service.
   *
   * @var \Drupal\ebics_api\Service\EbicsApiClientService
   */
  protected EbicsApiClientService $clientService;

  /**
   * Constructs an EbicsApiTransactionForm object.
   *
   * @param \Drupal\ebics_api\Service\EbicsApiClientService $client_service
   * The EBICS API client service.
   */
  public function __construct(EbicsApiClientService $client_service) {
    $this->clientService = $client_service;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('ebics_api.client')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'ebics_api_transaction_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['connection_id'] = [
      '#type' => 'select',
      '#title' => $this->t('Connection'),
      '#options' => $this->getConnectionOptions(),
      '#empty_option' => $this->t('- Select connection -'),
      '#default_value' => '',
      '#required' => TRUE,
      '#ajax' => [
        'callback' => '::loadOrderTypes',
        'event' => 'change',
        'wrapper' => 'order-type-wrapper',
      ],
      '#attributes' => [
        'autocomplete' => 'off',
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
      '#default_value' => '',
      '#disabled' => empty($selected_connection),
      '#required' => TRUE,
      '#ajax' => [
        'callback' => '::loadTransactionFields',
        'wrapper' => 'transaction-wrapper',
      ],
      '#attributes' => [
        'autocomplete' => 'off',
      ],
    ];

    $form['transaction_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'transaction-wrapper'],
    ];

    $order_type = $form_state->getValue('order_type');

    if (!empty($order_type)) {
      $order_type_details = $this->parseOrderTypeKey($order_type);

      if ($order_type_details['op_type'] === 'UPLOAD') {
        $form['transaction_wrapper']['file_upload'] = [
          '#type' => 'managed_file',
          '#title' => $this->t('Upload file'),
          '#upload_location' => 'private://ebics/',
          '#upload_validators' => [
            'file_validate_size' => [10 * 1024 * 1024],
          ],
          '#required' => TRUE,
        ];
      }
      elseif ($order_type_details['op_type'] === 'DOWNLOAD') {
        $form['transaction_wrapper']['date_from'] = [
          '#type' => 'date',
          '#title' => $this->t('Date from'),
          '#default_value' => date('Y-m-01'),
          '#required' => TRUE,
        ];

        $form['transaction_wrapper']['date_to'] = [
          '#type' => 'date',
          '#title' => $this->t('Date to'),
          '#default_value' => date('Y-m-d'),
          '#required' => TRUE,
        ];
      }
    }

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Submit'),
    ];

    return $form;
  }

  /**
   * AJAX callback: reload order types.
   */
  public function loadOrderTypes(array &$form, FormStateInterface $form_state): array {
    return $form['order_type_wrapper'];
  }

  /**
   * AJAX callback: reload upload/download fields.
   */
  public function loadTransactionFields(array &$form, FormStateInterface $form_state): array {
    return $form['transaction_wrapper'];
  }

  /**
   * Fetches available connections from the API.
   *
   * @return array
   * An array of connection names keyed by ID.
   */
  protected function getConnectionOptions(): array {
    $connections = $this->clientService->api()->connectionList()->body;

    $options = [];
    foreach ($connections as $connection) {
      $options[$connection['id']] = $connection['name'];
    }

    return $options;
  }

  /**
   * Returns order types for a given connection.
   *
   * @param string|null $connection_id
   * The ID of the connection.
   *
   * @return array
   * An array of order types formatted for a select field.
   */
  protected function getOrderTypes(?string $connection_id): array {
    if (!$connection_id) {
      return [];
    }

    try {
      $order_types = $this->clientService->api()->keyringOrderTypes([
        'connection_id' => $connection_id,
      ]);
    }
    catch (\Exception $e) {
      return [];
    }

    $options = [];
    foreach ($order_types as $order_type) {
      $options[$this->buildOrderTypeKey($order_type)] = $order_type['name'] . ' - ' . $order_type['description'];
    }

    return $options;
  }

  /**
   * Builds a unique key for an order type.
   *
   * @param array $order_type
   * The order type data.
   *
   * @return string
   * The generated key.
   */
  private function buildOrderTypeKey(array $order_type): string {
    $key = $order_type['op_type'] . '|' . $order_type['name'];

    if (!empty($order_type['service'])) {
      $s = $order_type['service'];

      $svc = [
        $s['service_name'] ?? '',
        $s['scope'] ?? '',
        $s['container'] ?? '',
        $s['msg_name'] ?? '',
        $s['msg_name_version'] ?? '',
      ];

      $key .= '|' . implode(':', $svc);
    }

    return $key;
  }

  /**
   * Parses the custom order type key back into an array.
   *
   * @param string $key
   * The key to parse.
   *
   * @return array
   * The parsed order type details.
   */
  private function parseOrderTypeKey(string $key): array {
    [$op_type, $name, $svc_part] = array_pad(explode('|', $key, 3), 3, NULL);

    $order_type_details = [
      'op_type' => $op_type,
      'name' => $name,
      'service' => NULL,
    ];

    if ($svc_part !== NULL) {
      [
        $service_name,
        $scope,
        $container,
        $msg_name,
        $msg_version,
      ] = array_pad(explode(':', $svc_part), 5, NULL);

      $order_type_details['service'] = [
        'service_name' => $service_name ?: NULL,
        'scope' => $scope ?: NULL,
        'container' => $container ?: NULL,
        'msg_name' => $msg_name ?: NULL,
        'msg_name_version' => $msg_version ?: NULL,
      ];
    }

    return $order_type_details;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->messenger()->addStatus($this->t(
      'Connection: @c, Order type: @o',
      [
        '@c' => $form_state->getValue('connection_id'),
        '@o' => $form_state->getValue('order_type'),
      ]
    ));
  }

}
