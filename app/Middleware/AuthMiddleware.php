<?php

class AuthMiddleware
{
    public static function handle(): void
    {
        SessionManager::start();

        if (empty($_SESSION['user'])) {
            header('Location: /?page=login');
            exit;
        }
    }
}
