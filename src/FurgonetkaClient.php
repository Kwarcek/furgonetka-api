<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi;

use Kwarcek\FurgonetkaApi\Config\FurgonetkaConfig;
use Kwarcek\FurgonetkaApi\Http\HttpTransport;
use Kwarcek\FurgonetkaApi\Resource\AccountResource;
use Kwarcek\FurgonetkaApi\Resource\AuctionsResource;
use Kwarcek\FurgonetkaApi\Resource\CarriersResource;
use Kwarcek\FurgonetkaApi\Resource\ConfigurationResource;
use Kwarcek\FurgonetkaApi\Resource\EcommerceMapResource;
use Kwarcek\FurgonetkaApi\Resource\EcommerceReturnsResource;
use Kwarcek\FurgonetkaApi\Resource\FilesResource;
use Kwarcek\FurgonetkaApi\Resource\PackagesResource;
use Kwarcek\FurgonetkaApi\Resource\ParcelLockersResource;
use Kwarcek\FurgonetkaApi\Resource\PartnerResource;
use Kwarcek\FurgonetkaApi\Resource\PaymentsResource;
use Kwarcek\FurgonetkaApi\Resource\PointsResource;
use Kwarcek\FurgonetkaApi\Resource\PrintingResource;
use Kwarcek\FurgonetkaApi\Resource\PudoResource;
use Kwarcek\FurgonetkaApi\Resource\QueueResource;
use Kwarcek\FurgonetkaApi\Resource\RegulationsResource;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

final readonly class FurgonetkaClient
{
    private HttpTransport $transport;
    private AccountResource $account;
    private PartnerResource $partner;
    private CarriersResource $carriers;
    private PackagesResource $packages;
    private ConfigurationResource $configuration;
    private AuctionsResource $auctions;
    private PudoResource $pudo;
    private ParcelLockersResource $parcelLockers;
    private QueueResource $queue;
    private EcommerceMapResource $ecommerceMap;
    private EcommerceReturnsResource $ecommerceReturns;
    private FilesResource $files;
    private PointsResource $points;
    private PrintingResource $printing;
    private RegulationsResource $regulations;
    private PaymentsResource $payments;

    public function __construct(
        private ClientInterface $httpClient,
        private RequestFactoryInterface $requestFactory,
        private StreamFactoryInterface $streamFactory,
        private FurgonetkaConfig $config = new FurgonetkaConfig(),
    ) {
        $this->transport = new HttpTransport(
            $this->httpClient,
            $this->requestFactory,
            $this->streamFactory,
            $this->config,
        );
        $this->account = new AccountResource($this->transport);
        $this->partner = new PartnerResource($this->transport);
        $this->carriers = new CarriersResource($this->transport);
        $this->packages = new PackagesResource($this->transport);
        $this->configuration = new ConfigurationResource($this->transport);
        $this->auctions = new AuctionsResource($this->transport);
        $this->pudo = new PudoResource($this->transport);
        $this->parcelLockers = new ParcelLockersResource($this->transport);
        $this->queue = new QueueResource($this->transport);
        $this->ecommerceMap = new EcommerceMapResource($this->transport);
        $this->ecommerceReturns = new EcommerceReturnsResource($this->transport);
        $this->files = new FilesResource($this->transport);
        $this->points = new PointsResource($this->transport);
        $this->printing = new PrintingResource($this->transport);
        $this->regulations = new RegulationsResource($this->transport);
        $this->payments = new PaymentsResource($this->transport);
    }

    public function withConfig(FurgonetkaConfig $config): self
    {
        return new self(
            $this->httpClient,
            $this->requestFactory,
            $this->streamFactory,
            $config,
        );
    }

    public function config(): FurgonetkaConfig
    {
        return $this->config;
    }

    public function transport(): HttpTransport
    {
        return $this->transport;
    }

    public function account(): AccountResource
    {
        return $this->account;
    }

    public function partner(): PartnerResource
    {
        return $this->partner;
    }

    public function carriers(): CarriersResource
    {
        return $this->carriers;
    }

    public function packages(): PackagesResource
    {
        return $this->packages;
    }

    public function configuration(): ConfigurationResource
    {
        return $this->configuration;
    }

    public function auctions(): AuctionsResource
    {
        return $this->auctions;
    }

    public function pudo(): PudoResource
    {
        return $this->pudo;
    }

    public function parcelLockers(): ParcelLockersResource
    {
        return $this->parcelLockers;
    }

    public function queue(): QueueResource
    {
        return $this->queue;
    }

    public function ecommerceMap(): EcommerceMapResource
    {
        return $this->ecommerceMap;
    }

    public function ecommerceReturns(): EcommerceReturnsResource
    {
        return $this->ecommerceReturns;
    }

    public function files(): FilesResource
    {
        return $this->files;
    }

    public function points(): PointsResource
    {
        return $this->points;
    }

    public function printing(): PrintingResource
    {
        return $this->printing;
    }

    public function regulations(): RegulationsResource
    {
        return $this->regulations;
    }

    public function payments(): PaymentsResource
    {
        return $this->payments;
    }
}
