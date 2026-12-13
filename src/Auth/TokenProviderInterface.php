<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Auth;

interface TokenProviderInterface
{
    public function getAccessToken(): ?string;
}
