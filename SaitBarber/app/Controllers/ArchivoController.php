<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Models\Archivo;
use PDOException;

final class ArchivoController extends Controller
{
    private const TAMANO_MAXIMO = 5242880;
    private const TIPOS_PERMITIDOS = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
    ];

    public function index(): void
    {
        $usuarioId = $this->usuarioAutenticado();
        $esAdmin = Auth::rol() === 'admin';

        $this->render('archivos.index', [
            'titulo' => 'Archivos',
            'archivos' => Archivo::listar($usuarioId, $esAdmin),
            'esAdmin' => $esAdmin,
        ]);
    }

    public function subir(): void
    {
        $usuarioId = $this->usuarioAutenticado();
        Csrf::verificar($_POST['csrf_token'] ?? null);

        $archivo = $_FILES['archivo'] ?? null;
        if (!\is_array($archivo)) {
            $this->errorYVolver('Selecciona un archivo para subir.');
        }

        $codigoError = filter_var($archivo['error'] ?? null, FILTER_VALIDATE_INT);
        if ($codigoError !== UPLOAD_ERR_OK) {
            $mensaje = match ($codigoError) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'El archivo supera el tamaño permitido.',
                UPLOAD_ERR_PARTIAL => 'La carga quedó incompleta. Inténtalo de nuevo.',
                UPLOAD_ERR_NO_FILE => 'Selecciona un archivo para subir.',
                default => 'No se pudo recibir el archivo. Inténtalo de nuevo.',
            };
            $this->errorYVolver($mensaje);
        }

        $temporal = $archivo['tmp_name'] ?? null;
        $nombreInput = $archivo['name'] ?? null;
        $tamano = filter_var($archivo['size'] ?? null, FILTER_VALIDATE_INT);
        if (!\is_string($temporal) || !\is_string($nombreInput) || $tamano === false
            || $tamano < 1 || $tamano > self::TAMANO_MAXIMO
            || !is_uploaded_file($temporal)
        ) {
            $this->errorYVolver('El archivo no es válido o supera el límite de 5 MB.');
        }

        $nombreOriginal = basename(str_replace('\\', '/', $nombreInput));
        $nombreOriginal = preg_replace('/[\x00-\x1F\x7F]/', '', $nombreOriginal) ?? '';
        if ($nombreOriginal === '' || \strlen($nombreOriginal) > 255) {
            $this->errorYVolver('El nombre del archivo no es válido.');
        }

        $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporal);
        if (!isset(self::TIPOS_PERMITIDOS[$extension])
            || !\is_string($mime)
            || $mime !== self::TIPOS_PERMITIDOS[$extension]
        ) {
            $this->errorYVolver('Tipo de archivo no permitido. Usa PDF, JPG o PNG.');
        }

        $directorio = BASE_PATH . DIRECTORY_SEPARATOR . 'storage'
            . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'archivos';
        if (!is_dir($directorio) && !mkdir($directorio, 0750, true) && !is_dir($directorio)) {
            error_log('No se pudo crear el directorio privado de archivos.');
            $this->errorYVolver('No se pudo guardar el archivo en este momento.');
        }
        if (!is_writable($directorio)) {
            error_log('El directorio privado de archivos no permite escritura.');
            $this->errorYVolver('No se pudo guardar el archivo en este momento.');
        }

        $nombreAlmacenado = bin2hex(random_bytes(16)) . '.' . $extension;
        $ruta = $directorio . DIRECTORY_SEPARATOR . $nombreAlmacenado;
        if (!move_uploaded_file($temporal, $ruta)) {
            error_log('No se pudo mover un archivo cargado al almacenamiento privado.');
            $this->errorYVolver('No se pudo guardar el archivo. Inténtalo de nuevo.');
        }

        try {
            Archivo::crear($usuarioId, $nombreOriginal, $nombreAlmacenado, $mime, $tamano);
        } catch (PDOException $e) {
            if (is_file($ruta) && !unlink($ruta)) {
                error_log('No se pudo limpiar un archivo sin registro de base de datos.');
            }
            error_log('Error al registrar un archivo: ' . $e->getMessage());
            $this->errorYVolver('No se pudo registrar el archivo. Inténtalo de nuevo.');
        }

        $_SESSION['flash_success'] = 'El archivo se guardó correctamente.';
        $this->redirect('/archivos');
    }

    public function ver(string $id): void
    {
        $this->entregar($id, true);
    }

    public function descargar(string $id): void
    {
        $this->entregar($id, false);
    }

    private function entregar(string $idInput, bool $enLinea): void
    {
        $usuarioId = $this->usuarioAutenticado();
        $id = filter_var($idInput, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            $this->noEncontrado();
        }

        $archivo = Archivo::buscarPorId((int) $id);
        if ($archivo === null
            || ((int) $archivo['usuario_id'] !== $usuarioId && Auth::rol() !== 'admin')
        ) {
            $this->noEncontrado();
        }

        $nombreAlmacenado = (string) $archivo['nombre_almacenado'];
        if (!preg_match('/\A[a-f0-9]{32}\.(?:pdf|jpg|jpeg|png)\z/', $nombreAlmacenado)) {
            error_log('Se encontró un nombre de archivo almacenado inválido.');
            http_response_code(500);
            $this->render('errors.500', ['titulo' => '500 · Error interno']);
            return;
        }

        $ruta = BASE_PATH . DIRECTORY_SEPARATOR . 'storage'
            . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'archivos'
            . DIRECTORY_SEPARATOR . $nombreAlmacenado;
        if (!is_file($ruta) || !is_readable($ruta)) {
            $this->noEncontrado();
        }

        $mime = self::TIPOS_PERMITIDOS[pathinfo($nombreAlmacenado, PATHINFO_EXTENSION)] ?? null;
        if ($mime === null || $mime !== $archivo['tipo_mime']) {
            error_log('El tipo MIME del archivo guardado no coincide con su extensión.');
            http_response_code(500);
            $this->render('errors.500', ['titulo' => '500 · Error interno']);
            return;
        }

        $nombreSeguro = str_replace(["\r", "\n", '"', '\\'], '_', (string) $archivo['nombre_original']);
        $nombreAscii = preg_replace('/[^A-Za-z0-9._-]/', '_', $nombreSeguro) ?: 'archivo';
        $disposicion = $enLinea ? 'inline' : 'attachment';
        header('Content-Type: ' . $mime);
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: sandbox; default-src 'none'");
        header('Cache-Control: private, no-store, max-age=0');
        header(
            'Content-Disposition: ' . $disposicion
            . '; filename="' . $nombreAscii . '"; filename*=UTF-8\'\'' . rawurlencode($nombreSeguro)
        );
        header('Content-Length: ' . (string) filesize($ruta));
        readfile($ruta);
        exit;
    }

    private function usuarioAutenticado(): int
    {
        if (!Auth::check()) {
            $this->redirect('/login');
        }
        $usuarioId = (int) ($_SESSION['user_id'] ?? 0);
        if ($usuarioId < 1) {
            $this->redirect('/login');
        }

        return $usuarioId;
    }

    private function errorYVolver(string $mensaje): void
    {
        $_SESSION['flash_error'] = $mensaje;
        $this->redirect('/archivos');
    }

    private function noEncontrado(): void
    {
        http_response_code(404);
        $this->render('errors.404', ['titulo' => '404 · Archivo no encontrado']);
        exit;
    }
}