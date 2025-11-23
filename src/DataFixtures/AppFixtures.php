<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\Todo;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // Create categories and products
        $category1 = (new Category())
            ->setTitle('Carton');
        $manager->persist($category1);

        $category2 = (new Category())
            ->setTitle('Film plastique');
        $manager->persist($category2);

        $product = (new Product())
            ->setTitle('Caisse américaine')
            ->setCategory($category1);
        $manager->persist($product);

        // Create test user
        $user = (new User())
            ->setEmail('test@example.com')
            ->setFirstname('Test')
            ->setLastname('User')
            ->setRoles(['ROLE_USER']);
        $user->setPassword($this->passwordHasher->hashPassword($user, 'password'));
        $manager->persist($user);

        // Create todos with various states
        $todo1 = (new Todo())
            ->setTitle('Implement user authentication')
            ->setDescription('Add JWT authentication to the API')
            ->setPriority(Todo::PRIORITY_HIGH)
            ->setDueDate(new \DateTimeImmutable('+7 days'))
            ->setUser($user);
        $manager->persist($todo1);

        $todo2 = (new Todo())
            ->setTitle('Design landing page')
            ->setDescription('Create mockups for the new landing page')
            ->setPriority(Todo::PRIORITY_MEDIUM)
            ->setDueDate(new \DateTimeImmutable('+3 days'))
            ->setUser($user);
        $manager->persist($todo2);

        $todo3 = (new Todo())
            ->setTitle('Fix login bug')
            ->setDescription('Users cannot log in with special characters in password')
            ->setPriority(Todo::PRIORITY_HIGH)
            ->setCompletedAt(new \DateTimeImmutable('-1 day'))
            ->setUser($user);
        $manager->persist($todo3);

        $todo4 = (new Todo())
            ->setTitle('Create social media campaign')
            ->setDescription('Plan and schedule posts for Q1')
            ->setPriority(Todo::PRIORITY_LOW)
            ->setUser($user);
        $manager->persist($todo4);

        $todo5 = (new Todo())
            ->setTitle('Old completed task')
            ->setDescription('This task was completed')
            ->setPriority(Todo::PRIORITY_MEDIUM)
            ->setCompletedAt(new \DateTimeImmutable('-10 days'))
            ->setUser($user);
        $manager->persist($todo5);

        $manager->flush();
    }
}
