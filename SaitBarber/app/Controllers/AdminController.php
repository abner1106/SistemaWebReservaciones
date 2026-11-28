<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Models\Usuario;
use App\Models\Venta;

final class AdminController extends Controller
{
    public function index(): void
    {
        if (!Auth::check() || Auth::rol() !== 'admin') {
            $this->redirect('/dashboard');
        }

        $this->render('admin.index', [
            'titulo' => 'Panel de Administración',
            'ingresos' => Venta::ingresosGlobales(),
            'totalBarberos' => \count(Usuario::obtenerBarberos()),
            'totalCitas' => (int) Database::pdo()->query('SELECT COUNT(*) FROM citas')->fetchColumn()
        ]);
    }

    public function barberos(): void
    {
        if (!Auth::check() || Auth::rol() !== 'admin') {
            $this->redirect('/dashboard');
        }

        $this->render('admin.barberos', [
            'titulo' => 'Gestión de Barberos',
            'barberos' => Usuario::obtenerBarberos()
        ]);
    }

    public function guardarBarbero(): void
    {
        if (!Auth::check() || Auth::rol() !== 'admin') {
            $this->redirect('/dashboard');
        }

        Csrf::verificar($_POST['csrf_token'] ?? null);

        $datos = $this->datosBarberoDesdePost();
        $password = $_POST['password'] ?? null;

        if ($datos === null || !\is_string($password)) {
            if ($datos !== null) {
                $_SESSION['flash_error'] = 'Completa correctamente los datos del barbero.';
            }
            $this->redirect('/admin/barberos');
        }

        if (\strlen($password) < 8 || \strlen($password) > 72) {
            $_SESSION['flash_error'] = 'La contraseña inicial debe tener entre 8 y 72 bytes.';
            $this->redirect('/admin/barberos');
        }

        $pdo = Database::pdo();

        try {
            $pdo->beginTransaction();

            if (Usuario::buscarPorUsername($datos['username'])) {
                $pdo->rollBack();
                $_SESSION['flash_error'] = 'Ese nombre de usuario ya está en uso.';
                $this->redirect('/admin/barberos');
            }

            $usuarioId = Usuario::crear([
                'username' => $datos['username'],
                'password' => $password,
                'nombre_completo' => $datos['nombre'],
                'rol' => 'barbero'
            ]);

            $stmt = $pdo->prepare('INSERT INTO barberos (usuario_id, especialidad) VALUES (?, ?)');
            $stmt->execute([$usuarioId, $datos['especialidad']]);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if (!($e instanceof \PDOException)) {
                throw $e;
            }

            $this->manejarErrorBaseDeDatos($e, 'crear un barbero', 'No se pudo crear el barbero. Inténtalo de nuevo.');
        }

        $_SESSION['flash_success'] = 'Barbero creado correctamente. Deberá cambiar su contraseña al iniciar sesión.';
        $this->redirect('/admin/barberos');
    }

    public function actualizarBarbero(): void
    {
        if (!Auth::check() || Auth::rol() !== 'admin') {
            $this->redirect('/dashboard');
        }

        Csrf::verificar($_POST['csrf_token'] ?? null);
        $barberoId = $this->barberoIdDesdePost();
        $datos = $this->datosBarberoDesdePost();

        if ($barberoId === null || $datos === null) {
            if ($barberoId === null) {
                $_SESSION['flash_error'] = 'El barbero seleccionado no es válido.';
            }
            $this->redirect('/admin/barberos');
        }

        $pdo = Database::pdo();

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                "SELECT u.id
                 FROM barberos b
                 JOIN usuarios u ON u.id = b.usuario_id
                 WHERE b.id = ? AND u.rol = 'barbero'
                 FOR UPDATE"
            );
            $stmt->execute([$barberoId]);
            $usuarioId = $stmt->fetchColumn();

            if ($usuarioId === false) {
                $pdo->rollBack();
                $_SESSION['flash_error'] = 'No se encontró el barbero seleccionado.';
                $this->redirect('/admin/barberos');
            }

            $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE username = ? AND id <> ? LIMIT 1');
            $stmt->execute([$datos['username'], $usuarioId]);
            if ($stmt->fetchColumn() !== false) {
                $pdo->rollBack();
                $_SESSION['flash_error'] = 'Ese nombre de usuario ya está en uso.';
                $this->redirect('/admin/barberos');
            }

            $stmt = $pdo->prepare('UPDATE usuarios SET username = ?, nombre_completo = ? WHERE id = ?');
            $stmt->execute([$datos['username'], $datos['nombre'], $usuarioId]);

            $stmt = $pdo->prepare('UPDATE barberos SET especialidad = ? WHERE id = ?');
            $stmt->execute([$datos['especialidad'], $barberoId]);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if (!($e instanceof \PDOException)) {
                throw $e;
            }

            $this->manejarErrorBaseDeDatos($e, 'actualizar un barbero', 'No se pudo actualizar el barbero. Inténtalo de nuevo.');
        }

        $_SESSION['flash_success'] = 'Los datos del barbero se actualizaron correctamente.';
        $this->redirect('/admin/barberos');
    }

    public function eliminarBarbero(): void
    {
        if (!Auth::check() || Auth::rol() !== 'admin') {
            $this->redirect('/dashboard');
        }

        Csrf::verificar($_POST['csrf_token'] ?? null);
        $this->guardarEstadoBarbero(0);
    }

    public function cambiarEstadoBarbero(): void
    {
        if (!Auth::check() || Auth::rol() !== 'admin') {
            $this->redirect('/dashboard');
        }

        Csrf::verificar($_POST['csrf_token'] ?? null);
        $accion = $_POST['accion'] ?? null;

        if (!\is_string($accion) || !\in_array($accion, ['activar', 'desactivar'], true)) {
            $_SESSION['flash_error'] = 'La acción solicitada no es válida.';
            $this->redirect('/admin/barberos');
        }

        $this->guardarEstadoBarbero($accion === 'activar' ? 1 : 0);
    }

    private function guardarEstadoBarbero(int $activo): void
    {
        $barberoId = $this->barberoIdDesdePost();

        if ($barberoId === null) {
            $_SESSION['flash_error'] = 'El barbero seleccionado no es válido.';
            $this->redirect('/admin/barberos');
        }

        $pdo = Database::pdo();

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                "SELECT u.id
                 FROM barberos b
                 JOIN usuarios u ON u.id = b.usuario_id
                 WHERE b.id = ? AND u.rol = 'barbero'
                 FOR UPDATE"
            );
            $stmt->execute([$barberoId]);
            $usuarioId = $stmt->fetchColumn();

            if ($usuarioId === false) {
                $pdo->rollBack();
                $_SESSION['flash_error'] = 'No se encontró el barbero seleccionado.';
                $this->redirect('/admin/barberos');
            }

            $pdo->prepare('UPDATE usuarios SET activo = ? WHERE id = ?')->execute([$activo, $usuarioId]);
            $pdo->prepare('UPDATE barberos SET activo = ? WHERE id = ?')->execute([$activo, $barberoId]);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if (!($e instanceof \PDOException)) {
                throw $e;
            }

            $this->manejarErrorBaseDeDatos($e, 'cambiar el estado del barbero', 'No se pudo cambiar el estado del barbero. Inténtalo de nuevo.');
        }

        $_SESSION['flash_success'] = $activo === 1
            ? 'Barbero activado correctamente.'
            : 'Barbero desactivado correctamente. Se conservaron sus citas y ventas.';
        $this->redirect('/admin/barberos');
    }

    private function datosBarberoDesdePost(): ?array
    {
        $usernameInput = $_POST['username'] ?? null;
        $nombreInput = $_POST['nombre'] ?? null;
        $especialidadInput = $_POST['especialidad'] ?? '';

        if (!\is_string($usernameInput) || !\is_string($nombreInput) || !\is_string($especialidadInput)) {
            $_SESSION['flash_error'] = 'Completa correctamente los datos del barbero.';
            return null;
        }

        $username = trim($usernameInput);
        $nombre = trim($nombreInput);
        $especialidad = trim($especialidadInput);
        $longitud = static fn (string $valor): int => \function_exists('mb_strlen')
            ? \mb_strlen($valor, 'UTF-8')
            : \strlen($valor);

        if (!preg_match('/\A[A-Za-z0-9._-]{3,50}\z/', $username)) {
            $_SESSION['flash_error'] = 'El usuario debe tener entre 3 y 50 caracteres: letras, números, punto, guion o guion bajo.';
            return null;
        }

        if ($nombre === '' || $longitud($nombre) > 100) {
            $_SESSION['flash_error'] = 'Escribe un nombre completo de hasta 100 caracteres.';
            return null;
        }

        if ($longitud($especialidad) > 100) {
            $_SESSION['flash_error'] = 'La especialidad no puede superar los 100 caracteres.';
            return null;
        }

        return [
            'username' => $username,
            'nombre' => $nombre,
            'especialidad' => $especialidad === '' ? null : $especialidad
        ];
    }

    private function barberoIdDesdePost(): ?int
    {
        $input = $_POST['barbero_id'] ?? null;
        if (!\is_string($input) && !\is_int($input)) {
            return null;
        }

        $id = filter_var((string) $input, FILTER_VALIDATE_INT);
        return $id !== false && $id > 0 ? $id : null;
    }

    private function manejarErrorBaseDeDatos(\PDOException $e, string $operacion, string $mensaje): void
    {
        $errorInfo = $e->errorInfo ?? null;
        if (\is_array($errorInfo) && (int) ($errorInfo[1] ?? 0) === 1062) {
            $_SESSION['flash_error'] = 'Ese nombre de usuario ya está en uso.';
        } else {
            error_log('Error al ' . $operacion . ': ' . $e->getMessage());
            $_SESSION['flash_error'] = $mensaje;
        }

        $this->redirect('/admin/barberos');
    }
}
