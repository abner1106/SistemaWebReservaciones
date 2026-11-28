<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Models\Paquete;
use App\Models\Producto;

final class DashboardController extends Controller
{
    private const ESTILOS_CORTE = [
        [
            'nombre' => 'Mullet con diseño',
            'descripcion' => 'Una opción moderna con diseño lateral.',
            'imagen' => 'mullet_mas diseño.jpg',
        ],
        [
            'nombre' => 'Mid fade',
            'descripcion' => 'Degradado medio con acabado limpio.',
            'imagen' => 'mid_fade.jpg',
        ],
        [
            'nombre' => 'Taper con greca',
            'descripcion' => 'Degradado bajo con diseño al costado.',
            'imagen' => 'taper_greca.jpg',
        ],
        [
            'nombre' => 'Mohicano con diseño',
            'descripcion' => 'Volumen al centro y laterales definidos.',
            'imagen' => 'moicano_mas_diseño.jpg',
        ],
        [
            'nombre' => 'Taper clásico',
            'descripcion' => 'Un corte versátil para cualquier ocasión.',
            'imagen' => 'taper.png',
        ],
    ];

    private const COMPLEMENTOS = [
        [
            'nombre' => 'Diseño en ceja',
            'descripcion' => 'Personaliza tu corte con un detalle en la ceja.',
            'imagen' => 'cejas.png',
        ],
        [
            'nombre' => 'Mascarilla',
            'descripcion' => 'Cuidado facial para complementar tu visita.',
            'imagen' => 'mascarilla.png',
        ],
        [
            'nombre' => 'Grecas y diseños',
            'descripcion' => 'Pregunta por el diseño que quieres realizar.',
            'imagen' => 'grecas.png',
        ],
    ];

    public function index(): void
    {
        if (!Auth::check()) {
            $this->redirect('/login');
        }

        $rol = Auth::rol();
        if ($rol === 'admin') {
            $this->redirect('/admin');
        }

        if ($rol === 'cliente') {
            $paquetes = Paquete::obtenerActivos();
            $productos = [];
            $stockBebidas = 0;
            $hayBebidas = false;
            foreach (Producto::obtenerCatalogo() as $producto) {
                $categoria = self::categoriaProducto((string) $producto['nombre']);
                if ($categoria === 'Bebidas') {
                    $hayBebidas = true;
                    $stockBebidas += (int) $producto['stock'];
                    continue;
                }

                $producto['imagen_url'] = self::imagenUrl(
                    $producto['imagen'] ?? null,
                    self::imagenProducto($producto)
                );
                $producto['categoria_etiqueta'] = $categoria;
                $producto['nombre_mostrar'] = (string) $producto['nombre'];
                $productos[] = $producto;
            }
            if ($hayBebidas) {
                $productos[] = [
                    'nombre_mostrar' => 'Bebidas variadas',
                    'categoria_etiqueta' => 'Bebidas',
                    'imagen_url' => self::imagenUrl(null, 'coca.jpg'),
                    'stock' => $stockBebidas,
                ];
            }

            $estilosCorte = array_map(static function (array $estilo): array {
                $estilo['imagen_url'] = self::imagenUrl(null, $estilo['imagen']);
                return $estilo;
            }, self::ESTILOS_CORTE);

            $complementos = array_map(static function (array $complemento): array {
                $complemento['imagen_url'] = self::imagenUrl(null, $complemento['imagen']);
                return $complemento;
            }, self::COMPLEMENTOS);

            $paquetes = array_map(static function (array $paquete): array {
                $nombre = strtolower((string) $paquete['nombre']);
                $arte = str_contains($nombre, 'gold')
                    ? 'gold'
                    : (str_contains($nombre, 'premium') ? 'premium' : 'standard');
                $imagen = match ($arte) {
                    'gold' => 'paquetegold.jpg',
                    'premium' => 'paquetepremium.png',
                    default => 'mascarilla_dorada.png',
                };
                $paquete['imagen_url'] = self::imagenUrl(null, $imagen);
                $paquete['mostrar_como_promocion'] = false;
                $paquete['arte_paquete'] = $arte;
                return $paquete;
            }, $paquetes);

            $hayPaquetePremium = false;
            foreach ($paquetes as $paquete) {
                if (str_contains(strtolower((string) $paquete['nombre']), 'premium')) {
                    $hayPaquetePremium = true;
                    break;
                }
            }
            if (!$hayPaquetePremium) {
                $paquetes[] = [
                    'nombre' => 'Mascarilla facial + bebida',
                    'descripcion' => 'Mascarilla facial acompañada de una bebida.',
                    'imagen_url' => self::imagenUrl(null, 'paquetepremium.png'),
                    'duracion_min' => null,
                    'mostrar_como_promocion' => true,
                    'arte_paquete' => 'premium',
                ];
            }

            $this->render('dashboard.cliente', [
                'titulo' => 'Inicio',
                'productos' => $productos,
                'paquetes' => $paquetes,
                'estilosCorte' => $estilosCorte,
                'complementos' => $complementos,
            ]);
            return;
        }

        $this->render("dashboard.{$rol}", ['titulo' => 'Mi Panel']);
    }

    private static function imagenUrl(?string $imagen, string $fallback): string
    {
        $nombreArchivo = trim((string) ($imagen ?? ''));
        if ($nombreArchivo === '') {
            $nombreArchivo = $fallback;
        }

        $nombreArchivo = basename(str_replace('\\', '/', $nombreArchivo));
        return APP_URL . '/assets/img/' . rawurlencode($nombreArchivo);
    }

    private static function imagenProducto(array $producto): string
    {
        $nombre = strtolower((string) $producto['nombre']);
        if (str_contains($nombre, 'shampoo')) {
            return 'shampoo_crecimiento_pelo.png';
        }
        if (str_contains($nombre, 'pomada') || str_contains($nombre, 'cera')) {
            return 'cera_textura_acabado mate.png';
        }

        if (str_contains($nombre, 'after')) {
            return 'after_aromatizante.png';
        }

        return 'logo.png';
    }



    private static function categoriaProducto(string $nombre): string
    {
        return preg_match('/bebida|refresco|coca|agua|lata/', strtolower($nombre)) === 1
            ? 'Bebidas'
            : 'Cuidado del cabello';
    }
}