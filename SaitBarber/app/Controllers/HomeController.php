<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

final class HomeController extends Controller
{
    public function welcome(): void
    {
        $this->render('home.welcome', [
            'titulo' => 'Bienvenido a SaitBarber',
            'appName' => APP_NAME,
        ]);
    }
}