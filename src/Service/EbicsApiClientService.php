<?php

namespace Drupal\ebics_api\Service;

use EbicsApi\Client\EbicsApiClient;

/**
 * Provides a wrapper service for the EBICS API client.
 */
class EbicsApiClientService {

  /**
   * The API host URL.
   *
   * @var string
   */
  protected string $apiHost;

  /**
   * The API authentication key.
   *
   * @var string
   */
  protected string $apiKey;

  /**
   * The EBICS API client instance.
   *
   * @var \EbicsApi\Client\EbicsApiClient|null
   */
  protected ?EbicsApiClient $client = NULL;

  /**
   * Constructs an EbicsApiClientService object.
   *
   * @param string $api_host
   * The API host URL.
   * @param string $api_key
   * The API authentication key.
   */
  public function __construct(string $api_host, string $api_key) {
    $this->apiHost = $api_host;
    $this->apiKey = $api_key;
  }

  /**
   * Gets or initializes the EBICS API client.
   *
   * @return \EbicsApi\Client\EbicsApiClient
   * The initialized API client.
   */
  public function api(): EbicsApiClient {
    if ($this->client === NULL) {
      $this->client = new EbicsApiClient($this->apiKey, $this->apiHost);
    }

    return $this->client;
  }

}
