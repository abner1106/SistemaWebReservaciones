<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $view, array $data = []): void
    {
        $viewFile = dirname(__DIR__) . '/Views/' . str_replace('.', '/', $view) . '.php';
        if (!is_file($viewFile)) {
            http_response_code(500);
            exit('La vista solicitada no existe: ' . htmlspecialchars($view, ENT_QUOTES, 'UTF-8'));
        }

        extract($data, EXTR_SKIP);
        require $viewFile;
    }
}