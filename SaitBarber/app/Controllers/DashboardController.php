<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;

final class DashboardController extends Controller
{
    public function index(): void
    {
        if (!Auth::check()) {
            $this->redirect('/login');
        }

        $rol = Auth::rol();
        $this->render("dashboard.{$rol}", ['titulo' => 'Mi Panel']);
    }
}