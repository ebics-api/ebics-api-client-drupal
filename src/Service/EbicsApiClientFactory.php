<?php

namespace Drupal\ebics_api\Service;

use Drupal\Core\Config\ConfigFactoryInterface;

/**
 * Factory class for creating the EBICS API client service.
 */
class EbicsApiClientFactory {

  /**
   * The config factory service.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected ConfigFactoryInterface $configFactory;

  /**
   * Constructs an EbicsApiClientFactory object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   * The config factory service.
   */
  public function __construct(ConfigFactoryInterface $config_factory) {
    $this->configFactory = $config_factory;
  }

  /**
   * Creates an instance of the EbicsApiClientService.
   *
   * @return \Drupal\ebics_api\Service\EbicsApiClientService
   * The initialized API client service.
   */
  public function create(): EbicsApiClientService {
    $config = $this->configFactory->get('ebics_api.settings');
    $api_host = $config->get('api_host');
    $api_key = $config->get('api_key');

    return new EbicsApiClientService($api_host, $api_key);
  }

}
