<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Config;

use Kwarcek\FurgonetkaApi\Auth\TokenProviderInterface;
use Kwarcek\FurgonetkaApi\Enum\Language;
use SensitiveParameter;

final readonly class FurgonetkaConfig
{
    public function __construct(
        public Environment $environment = Environment::Production,
        #[SensitiveParameter]
        public ?string $accessToken = null,
        public ?TokenProviderInterface $tokenProvider = null,
        #[SensitiveParameter]
        public ?string $applicationToken = null,
        public int|string|null $companyId = null,
        public ?Language $language = null,
        public ?string $baseUriOverride = null,
        public ?string $webBaseUriOverride = null,
    ) {
    }

    public function apiBaseUrl(): string
    {
        if ($this->baseUriOverride !== null && $this->baseUriOverride !== '') {
            return rtrim($this->baseUriOverride, '/');
        }

        return $this->environment->value;
    }

    public function webBaseUrl(): string
    {
        if ($this->webBaseUriOverride !== null && $this->webBaseUriOverride !== '') {
            return rtrim($this->webBaseUriOverride, '/');
        }

        return $this->environment->webBaseUrl();
    }

    public function resolveAccessToken(): ?string
    {
        if ($this->tokenProvider instanceof \Kwarcek\FurgonetkaApi\Auth\TokenProviderInterface) {
            return $this->tokenProvider->getAccessToken();
        }

        return $this->accessToken;
    }

    public function companyIdHeader(): ?string
    {
        if ($this->companyId === null) {
            return null;
        }

        return (string) $this->companyId;
    }

    /**
     * Clears any configured TokenProviderInterface so the explicit static access token takes precedence.
     */
    public function withAccessToken(#[SensitiveParameter] ?string $accessToken): self
    {
        return new self(
            environment: $this->environment,
            accessToken: $accessToken,
            applicationToken: $this->applicationToken,
            companyId: $this->companyId,
            language: $this->language,
            baseUriOverride: $this->baseUriOverride,
            webBaseUriOverride: $this->webBaseUriOverride,
        );
    }

    public function withEnvironment(Environment $environment): self
    {
        return new self(
            environment: $environment,
            accessToken: $this->accessToken,
            tokenProvider: $this->tokenProvider,
            applicationToken: $this->applicationToken,
            companyId: $this->companyId,
            language: $this->language,
            baseUriOverride: $this->baseUriOverride,
            webBaseUriOverride: $this->webBaseUriOverride,
        );
    }

    public function withTokenProvider(?TokenProviderInterface $tokenProvider): self
    {
        return new self(
            environment: $this->environment,
            accessToken: $this->accessToken,
            tokenProvider: $tokenProvider,
            applicationToken: $this->applicationToken,
            companyId: $this->companyId,
            language: $this->language,
            baseUriOverride: $this->baseUriOverride,
            webBaseUriOverride: $this->webBaseUriOverride,
        );
    }

    public function withApplicationToken(#[SensitiveParameter] ?string $applicationToken): self
    {
        return new self(
            environment: $this->environment,
            accessToken: $this->accessToken,
            tokenProvider: $this->tokenProvider,
            applicationToken: $applicationToken,
            companyId: $this->companyId,
            language: $this->language,
            baseUriOverride: $this->baseUriOverride,
            webBaseUriOverride: $this->webBaseUriOverride,
        );
    }

    public function withCompanyId(int|string|null $companyId): self
    {
        return new self(
            environment: $this->environment,
            accessToken: $this->accessToken,
            tokenProvider: $this->tokenProvider,
            applicationToken: $this->applicationToken,
            companyId: $companyId,
            language: $this->language,
            baseUriOverride: $this->baseUriOverride,
            webBaseUriOverride: $this->webBaseUriOverride,
        );
    }

    public function withLanguage(?Language $language): self
    {
        return new self(
            environment: $this->environment,
            accessToken: $this->accessToken,
            tokenProvider: $this->tokenProvider,
            applicationToken: $this->applicationToken,
            companyId: $this->companyId,
            language: $language,
            baseUriOverride: $this->baseUriOverride,
            webBaseUriOverride: $this->webBaseUriOverride,
        );
    }
}
