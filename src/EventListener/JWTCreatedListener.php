<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Repository\UserRepository;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTCreatedEvent;

final class JWTCreatedListener
{
    public function __construct(
        private readonly UserRepository $userRepository
    ) {
    }

    public function onJWTCreated(JWTCreatedEvent $event): void
    {
        $payload = $event->getData();
        $user = $this->userRepository->findOneByEmail($payload['username']);

        if ($user) {
            $payload['firstname'] = $user->getFirstname();
            $payload['lastname'] = $user->getLastname();
            $event->setData($payload);
        }
    }
}
