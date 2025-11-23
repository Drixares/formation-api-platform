<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class FrontendController extends AbstractController
{
    #[Route('/', name: 'app_frontend_home')]
    public function index(): Response
    {
        // Redirect logic is handled client-side based on token presence
        return $this->render('auth/login.html.twig');
    }

    #[Route('/login', name: 'app_frontend_login')]
    public function login(): Response
    {
        return $this->render('auth/login.html.twig');
    }

    #[Route('/register', name: 'app_frontend_register')]
    public function register(): Response
    {
        return $this->render('auth/register.html.twig');
    }

    #[Route('/todos', name: 'app_frontend_todos')]
    public function todos(): Response
    {
        // Authentication is handled client-side via JWT tokens
        return $this->render('todo/list.html.twig');
    }

    #[Route('/todos/create', name: 'app_frontend_todo_create')]
    public function createTodo(): Response
    {
        // Authentication is handled client-side via JWT tokens
        return $this->render('todo/create.html.twig');
    }

    #[Route('/todos/{id}/edit', name: 'app_frontend_todo_edit')]
    public function editTodo(int $id): Response
    {
        // Authentication is handled client-side via JWT tokens
        return $this->render('todo/edit.html.twig', [
            'todoId' => $id,
        ]);
    }

    #[Route('/logout', name: 'app_frontend_logout')]
    public function logout(): Response
    {
        // This will be handled by JavaScript to clear the token
        return $this->redirectToRoute('app_frontend_login');
    }
}

