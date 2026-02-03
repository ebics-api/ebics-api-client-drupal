<?php

namespace Drupal\ebics_api\Form;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\ebics_api\Service\EbicsApiClientService;
use Drupal\file\Entity\File;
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
   *   The EBICS API client service.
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
      '#options' => $this->getOrderTypeOptions($selected_connection),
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

    $order_type = $form_state->getValue('order_type') ?: $form_state->getUserInput()['order_type'] ?? NULL;

    if (!empty($order_type)) {
      $order_type_details = $this->parseOrderTypeKey($order_type);

      if ($order_type_details['op_type'] === 'UPLOAD') {
        $form['transaction_wrapper']['es_flag'] = [
          '#type' => 'checkbox',
          '#title' => $this->t('ES Flag'),
          '#description' => $this->t('Process upload with EDS'),
          '#default_value' => 0,
          '#required' => FALSE,
        ];

        $form['transaction_wrapper']['file_upload'] = [
          '#type' => 'managed_file',
          '#title' => $this->t('Upload file'),
          '#upload_location' => 'temporary://ebics_api/',
          '#upload_validators' => [
            'file_validate_size' => [10 * 1024 * 1024],
            'file_validate_extensions' => ['csv xml txt zip'],
          ],
          '#required' => TRUE,
        ];
      }
      elseif ($order_type_details['op_type'] === 'DOWNLOAD') {
        $form['transaction_wrapper']['start_date'] = [
          '#type' => 'date',
          '#title' => $this->t('Start date'),
          '#default_value' => date('Y-m-01'),
          '#required' => TRUE,
        ];

        $form['transaction_wrapper']['end_date'] = [
          '#type' => 'date',
          '#title' => $this->t('End date'),
          '#default_value' => date('Y-m-d'),
          '#required' => TRUE,
        ];
      }
    }

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Submit'),
      '#ajax' => [
        'callback' => '::submitCallback',
        'wrapper' => 'result-message-wrapper',
      ],
    ];

    $form['result_message'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'result-message-wrapper'],
    ];

    if ($msg = $form_state->get('result_message')) {
      $form['result_message']['content'] = [
        '#markup' => '<pre><code>' . htmlspecialchars($msg) . '</code></pre>',
      ];
    }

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
   * AJAX callback: submit form.
   */
  public function submitCallback(array &$form, FormStateInterface $form_state) {
    return $form['result_message'];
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
  protected function getOrderTypeOptions(?string $connection_id): array {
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
        $s['service_option'] ?? '',
        $s['scope'] ?? '',
        $s['container'] ?? '',
        $s['msg_name'] ?? '',
        $s['msg_name_version'] ?? '',
        $s['msg_name_format'] ?? '',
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
        $service_option,
        $scope,
        $container,
        $msg_name,
        $msg_version,
        $msg_name_format,
      ] = array_pad(explode(':', $svc_part), 7, NULL);

      $order_type_details['service'] = [
        'service_name' => $service_name ?: NULL,
        'service_option' => $service_option ?: NULL,
        'scope' => $scope ?: NULL,
        'container' => $container ?: NULL,
        'msg_name' => $msg_name ?: NULL,
        'msg_name_version' => $msg_version ?: NULL,
        'msg_name_format' => $msg_name_format ?: NULL,
      ];
    }

    return $order_type_details;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $order_type = $form_state->getValue('order_type') ?: $form_state->getUserInput()['order_type'] ?? NULL;
    $order_type_details = $this->parseOrderTypeKey($order_type);
    $connection_id = $form_state->getValue('connection_id');

    try {
      $message = match ($order_type_details['op_type']) {
        'DOWNLOAD' => $this->handleDownload($connection_id, $order_type_details, $form_state),
        'INFO' => $this->handleInfo($connection_id, $order_type_details),
        'UPLOAD' => $this->handleUpload($connection_id, $order_type_details, $form_state),
        default => $this->t('Connection: @c, Order type: @o', [
          '@c' => $connection_id,
          '@o' => (string) $order_type,
        ]),
      };
    }
    catch (\Exception $e) {
      $message = $this->t(
        'Response: @r',
        [
          '@r' => $e->getMessage(),
        ]
      );
    }

    $form_state->set('result_message', $message);
    $form_state->setRebuild();
  }

  /**
   * Handles DOWNLOAD operations.
   */
  protected function handleDownload($connection_id, array $details, FormStateInterface $form_state) {
    if ($details['name'] === 'BTD') {
      $result = $this->clientService->api()->orderTypeBtd(array_filter([
        'connection_id' => $connection_id,
        'service_name' => $details['service']['service_name'],
        'service_option' => $details['service']['service_option'],
        'scope' => $details['service']['scope'],
        'msg_name' => $details['service']['msg_name'],
        'msg_name_version' => $details['service']['msg_name_version'],
        'msg_name_format' => $details['service']['msg_name_format'],
        'container' => $details['service']['container'],
        'start_date' => $form_state->getValue('start_date'),
        'end_date' => $form_state->getValue('end_date'),
      ]));
      return $result['txt'];
    }

    if ($details['name'] === 'HAC') {
      $result = $this->clientService->api()->orderTypeHac([
        'connection_id' => $connection_id,
        'start_date' => $form_state->getValue('start_date'),
        'end_date' => $form_state->getValue('end_date'),
      ]);
      return $result['xml'];
    }

    return $this->t('Connection: @c, Order type is not supported: @o', [
      '@c' => $connection_id,
      '@o' => $details['name'],
    ]);
  }

  /**
   * Handles INFO operations.
   */
  protected function handleInfo($connection_id, array $details) {
    if ($details['name'] === 'HAA') {
      $result = $this->clientService->api()->orderTypeHaa(['connection_id' => $connection_id]);
      return $result['xml'];
    }
    elseif ($details['name'] === 'HKD') {
      $result = $this->clientService->api()->orderTypeHkd(['connection_id' => $connection_id]);
      return $result['xml'];
    }
    elseif ($details['name'] === 'HTD') {
      $result = $this->clientService->api()->orderTypeHtd(['connection_id' => $connection_id]);
      return $result['xml'];
    }

    return $this->t('Connection: @c, Order type is not supported: @o', [
      '@c' => $connection_id,
      '@o' => $details['name'],
    ]);
  }

  /**
   * Handles UPLOAD operations.
   */
  protected function handleUpload($connection_id, array $details, FormStateInterface $form_state) {
    $file_data = NULL;
    $fids = $form_state->getValue('file_upload');
    if (!empty($fids)) {
      $fid = reset($fids);
      $file = File::load($fid);
      if ($file) {
        $file_data = fopen($file->getFileUri(), 'r');
      }
    }

    if ($details['name'] === 'BTU') {
      $result = $this->clientService->api()->orderTypeBtu(array_filter([
        'connection_id' => $connection_id,
        'service_name' => $details['service']['service_name'],
        'service_option' => $details['service']['service_option'],
        'scope' => $details['service']['scope'],
        'msg_name' => $details['service']['msg_name'],
        'msg_name_version' => $details['service']['msg_name_version'],
        'file_data' => $file_data,
        'with_es' => $form_state->getValue('es_flag'),
      ]));
      return $this->t(
        'File Transaction: @t',
        [
          '@t' => $result['txt'],
        ]
      );
    }

    return $this->t(
      'Connection: @c, Order type is not supported: @o',
      [
        '@c' => $connection_id,
        '@o' => $details['name'],
      ]
    );
  }
}
