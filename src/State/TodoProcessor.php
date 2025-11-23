<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Todo;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class TodoProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private ProcessorInterface $persistProcessor,
        private Security $security,
        private RequestStack $requestStack
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        if (!$data instanceof Todo) {
            return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
        }

        $user = $this->security->getUser();
        if (!$user) {
            throw new UnauthorizedHttpException('Bearer', 'User must be authenticated');
        }

        // Set user if not already set (for new todos)
        if ($data->getUser() === null) {
            $data->setUser($user);
        }

        // Ensure user owns this todo
        if ($data->getId() !== null && $data->getUser() !== $user) {
            throw new \Symfony\Component\HttpKernel\Exception\AccessDeniedException('You can only modify your own todos');
        }

        // Set createdAt on creation
        if ($data->getId() === null) {
            $data->setCreatedAt(new \DateTimeImmutable());
            // Ensure completedAt is null for new todos
            // This should only be set via explicit Complete action
            $data->setCompletedAt(null);
        }

        // Set updatedAt on updates
        if ($data->getId() !== null) {
            $data->setUpdatedAt(new \DateTimeImmutable());
        }

        // Handle dueDate conversion from string (YYYY-MM-DD) to DateTimeImmutable
        // This allows accepting date-only format without time
        $request = $this->requestStack->getCurrentRequest();
        if ($request && $request->getContentTypeFormat() === 'json') {
            $content = json_decode($request->getContent(), true);
            if (is_array($content) && array_key_exists('dueDate', $content)) {
                if ($content['dueDate'] === null) {
                    $data->setDueDate(null);
                } elseif (is_string($content['dueDate'])) {
                    // Try to parse as date (YYYY-MM-DD) or datetime
                    try {
                        // First try to parse as date only (YYYY-MM-DD)
                        $date = \DateTimeImmutable::createFromFormat('Y-m-d', $content['dueDate']);
                        if ($date === false) {
                            // If that fails, try ISO 8601 format
                            $date = new \DateTimeImmutable($content['dueDate']);
                        }
                        // Set time to midnight to ensure it's a date-only value
                        $data->setDueDate($date->setTime(0, 0, 0));
                    } catch (\Exception $e) {
                        // If parsing fails, keep the existing value or null
                        // The validator will catch invalid dates
                    }
                }
            }
        }

        // Handle PATCH operations - ensure null values are properly set
        // This is needed because merge-patch might not properly deserialize null for DateTimeImmutable
        if ($operation instanceof Patch) {
            if ($request && $request->getContentTypeFormat() === 'json') {
                $content = json_decode($request->getContent(), true);
                if (is_array($content)) {
                    if (array_key_exists('completedAt', $content) && $content['completedAt'] === null) {
                        // Explicitly set completedAt to null when it's in the request
                        $data->setCompletedAt(null);
                    }
                    if (array_key_exists('dueDate', $content) && $content['dueDate'] === null) {
                        // Explicitly set dueDate to null when it's in the request
                        $data->setDueDate(null);
                    }
                }
            }
        }

        return $this->persistProcessor->process($data, $operation, $uriVariables, $context);
    }
}

