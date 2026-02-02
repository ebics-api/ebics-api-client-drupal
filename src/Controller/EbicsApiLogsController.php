<?php

namespace Drupal\ebics_api\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Pager\PagerManagerInterface;
use Drupal\ebics_api\Service\EbicsApiClientService;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

class EbicsApiLogsController extends ControllerBase
{

  protected EbicsApiClientService $clientService;
  protected PagerManagerInterface $pagerManager;

  public function __construct(EbicsApiClientService $clientService, PagerManagerInterface $pagerManager)
  {
    $this->clientService = $clientService;
    $this->pagerManager = $pagerManager;
  }

  public static function create(ContainerInterface $container)
  {
    return new static(
      $container->get('ebics_api.client'),
      $container->get('pager.manager')
    );
  }

  public function build(Request $request)
  {
    $limit = 10;
    $element = 0;

    $currentPage = $request->query->getInt('page');

    $logsResponse = $this->clientService->api()->accessLogList([
      'page' => $currentPage + 1,
      'limit' => $limit,
    ]);

    $logs = $logsResponse->body;
    $total = (int)$logsResponse->headers['x-total'];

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
