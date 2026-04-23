<?php

declare(strict_types = 1);

namespace Raketa\BackendTestTask\Repository;

final class SessionProvider implements SessionProviderInterface
{
    public function getSessionId(): string
    {
        return session_id();
    }
}