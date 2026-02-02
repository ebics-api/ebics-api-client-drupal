<?php

namespace Drupal\ebics_api\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Pager\PagerManagerInterface;
use Drupal\ebics_api\Service\EbicsApiClientService;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Provides a list of EBICS API access logs with pagination.
 */
class EbicsApiLogsController extends ControllerBase {

  /**
   * The EBICS API client service.
   *
   * @var \Drupal\ebics_api\Service\EbicsApiClientService
   */
  protected EbicsApiClientService $clientService;

  /**
   * The pager manager service.
   *
   * @var \Drupal\Core\Pager\PagerManagerInterface
   */
  protected PagerManagerInterface $pagerManager;

  /**
   * Constructs an EbicsApiLogsController object.
   *
   * @param \Drupal\ebics_api\Service\EbicsApiClientService $client_service
   * The EBICS API client service.
   * @param \Drupal\Core\Pager\PagerManagerInterface $pager_manager
   * The pager manager service.
   */
  public function __construct(EbicsApiClientService $client_service, PagerManagerInterface $pager_manager) {
    $this->clientService = $client_service;
    $this->pagerManager = $pager_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('ebics_api.client'),
      $container->get('pager.manager')
    );
  }

  /**
   * Builds the logs list table with a pager.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   * The current request.
   *
   * @return array
   * A render array representing the logs table and pager.
   */
  public function build(Request $request): array {
    $limit = 10;
    $element = 0;

    $current_page = $request->query->getInt('page');

    $logs_response = $this->clientService->api()->accessLogList([
      'page' => $current_page + 1,
      'limit' => $limit,
    ]);

    $logs = $logs_response->body;
    $total = (int) $logs_response->headers['x-total'];

    $this->pagerManager->createPager($total, $limit, $element);

    $header = [
      'id' => $this->t('ID'),
      'ebics_connection_id' => $this->t('C#'),
      'request_message' => $this->t('Request'),
      'response_message' => $this->t('Response'),
      'created_at' => $this->t('Created At'),
    ];

    $rows = [];
    foreach ($logs as $log) {
      $rows[] = [
        'id' => $log['id'] ?? '',
        'ebics_connection_id' => $log['ebics_connection_id'] ?? '',
        'request_message' => $log['request_message'] ?? '',
        'response_message' => $log['response_message'] ?? '',
        'created_at' => $log['created_at'] ?? '',
      ];
    }

    return [
      'table' => [
        '#type' => 'table',
        '#header' => $header,
        '#rows' => $rows,
        '#empty' => $this->t('No logs found.'),
      ],
      'pager' => [
        '#type' => 'pager',
        '#element' => $element,
      ],
    ];
  }

}
