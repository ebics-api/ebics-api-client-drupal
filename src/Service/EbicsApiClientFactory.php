<?php

namespace Drupal\ebics_api\Service;

use Drupal\Core\Config\ConfigFactoryInterface;

class EbicsApiClientFactory
{

  protected ConfigFactoryInterface $configFactory;

  public function __construct(ConfigFactoryInterface $configFactory)
  {
    $this->configFactory = $configFactory;
  }

  public function create(): EbicsApiClientService
  {
    $config = $this->configFactory->get('ebics_api.settings');
    $apiHost = $config->get('api_host');
    $apiKey = $config->get('api_key');

    return new EbicsApiClientService($apiHost, $apiKey);
  }

}
