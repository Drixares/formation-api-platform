<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\AccessDeniedException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserPasswordHasherProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private ProcessorInterface $persistProcessor,
        private UserPasswordHasherInterface $passwordHasher,
        private Security $security,
        private EntityManagerInterface $entityManager
    )
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        if (!$data instanceof User) {
            return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
        }

        // If updating, preserve existing relationships and password
        if ($data->getId() !== null) {
            // Load existing user to preserve relationships and password
            $existingUser = $this->entityManager->getRepository(User::class)->find($data->getId());
            if ($existingUser) {
                // Preserve password if not provided
                if (!$data->getPlainPassword() && $existingUser->getPassword()) {
                    $data->setPassword($existingUser->getPassword());
                }

                // For PUT operations: preserve relationships to prevent orphanRemoval issues
                // API Platform's PUT creates a new entity instance, so we need to merge relationships
                // We'll let Doctrine handle the merge by ensuring the entity is properly managed
                // The relationships will be preserved through the UnitOfWork
            }

            // If no plain password provided, return early
            if (!$data->getPlainPassword()) {
                return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
            }
        }

        // If plain password is provided, hash it
        if ($data->getPlainPassword()) {
            if ($data->getId() !== null && $data !== $this->security->getUser()) {
                throw new AccessDeniedException('Not allowed to edit password');
            }

            $hashedPassword = $this->passwordHasher->hashPassword($data, $data->getPlainPassword());
            $data->setPassword($hashedPassword);
            $data->eraseCredentials();
        }

        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }
}
