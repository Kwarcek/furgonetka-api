<?php

declare(strict_types=1);

namespace Kwarcek\FurgonetkaApi\Enum;

enum OAuthGrantType: string
{
    case AuthorizationCode = 'authorization_code';
    case RefreshToken = 'refresh_token';
    case Password = 'password';
    case ClientCredentials = 'client_credentials';
}
