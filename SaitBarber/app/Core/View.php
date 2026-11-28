<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $vista, array $datos = []): void
    {
        $archivo = VIEW_PATH . '/' . str_replace('.', '/', $vista) . '.php';

        if (!is_file($archivo)) {
            http_response_code(500);
            echo 'Vista no encontrada: ' . htmlspecialchars($vista);
            return;
        }

        // Hacer disponibles los datos como variables en la vista
        extract($datos, EXTR_SKIP);

        require VIEW_PATH . '/layouts/header.php';
        require $archivo;
        require VIEW_PATH . '/layouts/footer.php';
    }
}