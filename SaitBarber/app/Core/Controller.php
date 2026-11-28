<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    /**
     * Renderiza una vista dentro del layout.
     * @param string $vista   Ruta relativa a app/Views (ej. 'home/welcome')
     * @param array  $datos   Variables disponibles en la vista
     */
    protected function render(string $vista, array $datos = []): void
    {
        View::render($vista, $datos);
    }

    protected function redirect(string $ruta): void
    {
        header('Location: ' . APP_URL . '/' . ltrim($ruta, '/'));
        exit;
    }

    protected function json(mixed $data, int $codigo = 200): void
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}