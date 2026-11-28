<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use Throwable;

final class HomeController extends Controller
{
    public function welcome(): void
    {
        // Comprobamos que la BD responda (sin romper la vista si falla)
        $estadoBd = 'ok';
        try {
            Database::pdo()->query('SELECT 1');
        } catch (Throwable $e) {
            $estadoBd = 'error';
            error_log('BD: ' . $e->getMessage());
        }

        $this->render('home.welcome', [
            'titulo' => 'Bienvenido a SaitBarber',
            'estadoBd' => $estadoBd,
            'appName' => APP_NAME,
        ]);
    }
}