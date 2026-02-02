<?php

namespace Drupal\ebics_api\Service;

use EbicsApi\Client\EbicsApiClient;

class EbicsApiClientService
{

  protected string $apiHost;
  protected string $apiKey;

  protected ?EbicsApiClient $client = NULL;

  public function __construct(string $apiHost, string $apiKey)
  {
    $this->apiHost = $apiHost;
    $this->apiKey = $apiKey;
  }

  public function api(): EbicsApiClient
  {
    if ($this->client === NULL) {
      $this->client = new EbicsApiClient($this->apiKey, $this->apiHost);
    }

    return $this->client;
  }

}
