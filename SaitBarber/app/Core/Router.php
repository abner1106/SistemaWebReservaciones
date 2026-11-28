<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class Router
{
    /** @var array<string, array<string, array{0:class-string,1:string}>> */
    private array $rutas = [
        'GET' => [],
        'POST' => [],
    ];

    public function get(string $ruta, array $accion): void
    {
        $this->rutas['GET'][$this->normalizar($ruta)] = $accion;
    }

    public function post(string $ruta, array $accion): void
    {
        $this->rutas['POST'][$this->normalizar($ruta)] = $accion;
    }

    public function dispatch(string $metodo, string $uri): void
    {
        // Quitar query string
        $uri = parse_url($uri, PHP_URL_PATH) ?? '/';

        // Quitar la parte del subdirectorio (ej. /SaitBarber/public)
        $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
        if ($scriptDir !== '' && $scriptDir !== '/' && str_starts_with($uri, $scriptDir)) {
            $uri = substr($uri, strlen($scriptDir));
        }

        $uri = $this->normalizar($uri);

        $metodo = strtoupper($metodo);
        if (!isset($this->rutas[$metodo])) {
            $this->notFound();
            return;
        }

        // Coincidencia exacta
        if (isset($this->rutas[$metodo][$uri])) {
            $this->ejecutar($this->rutas[$metodo][$uri], []);
            return;
        }

        // Coincidencia con parámetros {id}
        foreach ($this->rutas[$metodo] as $patron => $accion) {
            $regex = $this->patronARegex($patron);
            if (preg_match($regex, $uri, $coincidencias)) {
                array_shift($coincidencias); // quitar el match completo
                $this->ejecutar($accion, $coincidencias);
                return;
            }
        }

        $this->notFound();
    }

    private function ejecutar(array $accion, array $params): void
    {
        [$clase, $metodo] = $accion;

        if (!class_exists($clase)) {
            $this->error("Controlador no encontrado: {$clase}");
            return;
        }

        $controlador = new $clase();
        if (!method_exists($controlador, $metodo)) {
            $this->error("Método no encontrado: {$clase}::{$metodo}");
            return;
        }

        try {
            $controlador->{$metodo}(...$params);
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $this->error('Error interno del servidor.');
        }
    }

    private function normalizar(string $ruta): string
    {
        $ruta = '/' . trim($ruta, '/');
        return $ruta === '/' ? '/' : rtrim($ruta, '/');
    }

    private function patronARegex(string $patron): string
    {
        // '/citas/{id}'  →  '#^/citas/([^/]+)$#'
        $regex = preg_replace('#\{[a-zA-Z_][a-zA-Z0-9_]*\}#', '([^/]+)', $patron);
        return '#^' . $regex . '$#';
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('errors.404', ['titulo' => '404 · Página no encontrada']);
    }

    private function error(string $msg): void
    {
        http_response_code(500);
        View::render('errors.500', [
            'titulo' => '500 · Error interno',
            'mensaje' => APP_ENV === 'local'
                ? $msg
                : 'Ocurrió un error inesperado. Inténtalo de nuevo más tarde.',
        ]);
    }
}