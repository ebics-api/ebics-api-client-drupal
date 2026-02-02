<?php

namespace Drupal\ebics_api\Controller;

use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\ebics_api\Service\EbicsApiClientService;

class EbicsApiConnectionsController extends ControllerBase
{

  protected EbicsApiClientService $clientService;

  public function __construct(EbicsApiClientService $clientService)
  {
    $this->clientService = $clientService;
  }

  public static function create(ContainerInterface $container)
  {
    return new static(
      $container->get('ebics_api.client')
    );
  }

  public function build()
  {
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
    } catch (\Exception $e) {
      \Drupal::messenger()->addError($this->t('Unexpected error: @message', [
        '@message' => $e->getMessage(),
      ]));

      return [
        '#type' => 'markup',
        '#markup' => $this->t('Something went wrong. Please try again later.'),
      ];
    }
  }
}
