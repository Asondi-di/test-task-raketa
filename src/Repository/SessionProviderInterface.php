<?php

declare(strict_types = 1);

namespace Raketa\BackendTestTask\Repository;

interface SessionProviderInterface
{
    public function getSessionId(): string;
}