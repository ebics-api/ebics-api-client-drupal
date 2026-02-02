<?php

namespace Drupal\ebics_api\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\ebics_api\Service\EbicsApiClientService;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a list of EBICS connections.
 */
class EbicsApiConnectionsController extends ControllerBase {

  /**
   * The EBICS API client service.
   *
   * @var \Drupal\ebics_api\Service\EbicsApiClientService
   */
  protected EbicsApiClientService $clientService;

  /**
   * Constructs an EbicsApiConnectionsController object.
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
   * Builds the connections table.
   *
   * @return array
   * A render array representing the connections table.
   */
  public function build(): array {
    try {
      $connections = $this->clientService->api()->connectionList()->body;

      $header = [
        'id' => $this->t('ID'),
        'name' => $this->t('Name'),
        'user_id' => $this->t('User ID'),
        'keyring_status' => $this->t('Status'),
        'created_at' => $this->t('Created At'),
      ];

      $rows = [];
      foreach ($connections as $connection) {
        $rows[] = [
          'id' => $connection['id'] ?? '',
          'name' => $connection['name'] ?? '',
          'user_id' => $connection['user_id'] ?? '',
          'keyring_status' => $connection['keyring_status'] ?? '',
          'created_at' => $connection['created_at'] ?? '',
        ];
      }

      return [
        '#type' => 'table',
        '#header' => $header,
        '#rows' => $rows,
        '#empty' => $this->t('No connections found.'),
      ];
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Unexpected error: @message', [
        '@message' => $e->getMessage(),
      ]));

      return [
        '#type' => 'markup',
        '#markup' => $this->t('Something went wrong. Please try again later.'),
      ];
    }
  }

}
