<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\Administracion\CuentasDeUsuario;
use App\Services\SessionManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Panel de usuarios. Lo que cambia una cuenta (aprobar, desactivar, admin,
 * datos de RH) vive en CuentasDeUsuario, que comparte con la API.
 */
class UserController extends Controller
{
    public function __construct(private CuentasDeUsuario $cuentas)
    {
    }

    /**
     * Lista de todos los usuarios con métricas.
     */
    public function index(SessionManager $sessions, Request $request): View
    {
        // Los eliminados con historial ya no aparecen
        $query = User::withCount('loginLogs')->with('roles', 'employeeDocuments')
            ->where('status', '!=', User::STATUS_DELETED);

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('payroll_number', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        if ($position = $request->get('position')) {
            $query->where('position', $position);
        }

        $users = $query->orderByDesc('created_at')->get();

        $activeCounts = $sessions->activeCountsForAll();

        $positions = User::whereNotNull('position')
            ->where('position', '!=', '')
            ->distinct()
            ->pluck('position')
            ->sort()
            ->values();

        return view('admin.users.index', [
            'users'        => $users,
            'activeCounts' => $activeCounts,
            'positions'    => $positions,
            'roles'        => Role::orderBy('label')->get(),
            'filters'      => $request->only(['search', 'status', 'position']),
        ]);
    }

    /**
     * Completa/edita los datos de RH (puesto, teléfono, nómina, datos personales,
     * contactos de emergencia y roles) de un usuario que ya está registrado en
     * el sistema. No crea cuentas nuevas: solo puede seleccionarse entre los
     * usuarios existentes.
     */
    public function updateHrProfile(Request $request): RedirectResponse
    {
        // Nombre y correo son opcionales aquí: si no vienen (clientes viejos),
        // la cuenta se queda como está.
        if ($request->has('email')) {
            $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        }

        $data = $request->validate(
            ['user_id' => ['required', 'exists:users,id']]
            + [
                'name' => ['sometimes', 'required', 'string', 'max:255'],
                'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($request->input('user_id'))],
                'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            ]
            + CuentasDeUsuario::REGLAS_RH
            + CuentasDeUsuario::REGLAS_ROLES
            + CuentasDeUsuario::REGLAS_DOCUMENTOS
        );

        $user = User::findOrFail($data['user_id']);
        $data['name'] ??= $user->name;
        $data['email'] ??= mb_strtolower($user->email);

        // Nombre, correo y contraseña: a un administrador solo lo cambia otro.
        $tocaCuenta = trim(preg_replace('/\s+/', ' ', $data['name'])) !== $user->name
            || $data['email'] !== mb_strtolower($user->email)
            || ! empty($data['password']);
        if ($tocaCuenta && ($rechazo = $this->cuentas->rechazoAlEditarCuenta($user, $request->user()))) {
            return back()->withInput($request->except('password', 'password_confirmation'))->withErrors(['cuenta' => $rechazo]);
        }

        // La foto nueva reemplaza a la anterior; el archivo viejo se borra
        // para no llenar el disco de retratos que ya no se usan.
        $guardarFoto = function () use ($request, $user) {
            if (! $request->hasFile('avatar')) {
                return;
            }
            $disco = Storage::disk(config('filesystems.fotos_disk', 'public'));
            $anterior = $user->avatar;
            $path = $request->file('avatar')->store("avatars/{$user->id}", config('filesystems.fotos_disk', 'public'));
            abort_unless($path, 500, 'No se pudo guardar la foto.');
            $user->forceFill(['avatar' => $path])->save();
            if ($anterior && $anterior !== $path) {
                DB::afterCommit(fn () => $disco->delete($anterior));
            }
        };

        // El formulario es completo: lo que no viene se limpia.
        $rh = [];
        foreach (CuentasDeUsuario::CAMPOS_RH as $campo) {
            $rh[$campo] = $data[$campo] ?? null;
        }
        $rh['vacaciones_disponibles'] = $data['vacaciones_disponibles'] ?? 0;

        // Con quién hace el cambio: sin eso, cualquiera con usuarios.editar
        // podía darse a sí mismo (u otorgar) el rol de administrador.
        $cambiosCuenta = [];
        DB::transaction(function () use ($user, $rh, $data, $request, &$cambiosCuenta) {
            $propia = $user->id === $request->user()->id;
            $cambiosCuenta = $this->cuentas->actualizarCuenta($user, $data, $propia ? $request->session()->getId() : null);
            $this->cuentas->actualizarPerfilRh($user, $rh);
            $this->cuentas->sincronizarRoles($user, $data['roles'] ?? [], $request->user());
        });

        $guardarFoto();

        // El punto de enfoque se puede ajustar sin volver a subir la foto.
        $foco = $request->input('avatar_foco');
        if (is_string($foco) && preg_match('/^\d{1,3},\d{1,3}$/', $foco)) {
            $user->forceFill(['avatar_foco' => $foco])->save();
        }

        foreach (CuentasDeUsuario::DOCUMENTOS as $field => $documentName) {
            if ($request->hasFile($field)) {
                $this->cuentas->guardarDocumento($user, $documentName, $request->file($field));
            }
        }

        $aviso = in_array('contraseña', $cambiosCuenta, true)
            ? ' Se cambió su contraseña y se cerraron sus sesiones: díselo en persona.'
            : '';

        return back()->with('status', "Datos de RH actualizados para {$user->name}.".$aviso);
    }

    /**
     * Detalle de un usuario con su historial de conexiones.
     */
    public function show(User $user, SessionManager $sessions): View
    {
        $documents = $user->employeeDocuments()->latest()->get();
        $shifts = $user->employeeShifts()->orderByDesc('shift_date')->limit(10)->get();
        $shiftDates = $user->employeeShifts()
            ->where('shift_date', '>=', now()->startOfMonth())
            ->where('shift_date', '<=', now()->endOfMonth())
            ->get();

        return view('admin.users.show', [
            'user'        => $user,
            'logs'        => $user->loginLogs()->limit(50)->get(),
            'activeCount' => $sessions->activeCountFor($user->id),
            'documents'   => $documents,
            'shifts'      => $shifts,
            'shiftDates'  => $shiftDates,
        ]);
    }

    public function documento(User $user, int $documento, Request $request)
    {
        $doc = $user->employeeDocuments()->findOrFail($documento);
        $disk = Storage::disk('local');
        if (! $doc->file_path || ! $disk->exists($doc->file_path)) {
            $disk = Storage::disk('public');
        }
        abort_unless($doc->file_path && $disk->exists($doc->file_path), 404);

        $extension = pathinfo($doc->file_path, PATHINFO_EXTENSION);
        $nombre = \Illuminate\Support\Str::slug($doc->name) ?: 'documento';
        $nombre .= $extension ? '.'.$extension : '';
        $mime = $disk->mimeType($doc->file_path);
        $inline = ! $request->boolean('descargar')
            && in_array($mime, ['application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp'], true);

        return $disk->response($doc->file_path, $nombre, [
            'Content-Type' => $mime ?: 'application/octet-stream',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], $inline ? 'inline' : 'attachment');
    }

    /**
     * Da o quita el rol de administrador.
     */
    public function toggleAdmin(User $user, Request $request): RedirectResponse
    {
        if ($rechazo = $this->cuentas->rechazoAlCambiarAdmin($user, $request->user())) {
            return back()->with('status', $rechazo);
        }

        $this->cuentas->alternarAdmin($user);

        return back()->with('status', 'Rol actualizado para '.$user->name.'.');
    }

    /**
     * Corrige el nombre, el correo y (opcional) la contraseña de una cuenta.
     */
    public function actualizarCuenta(User $user, Request $request): RedirectResponse
    {
        if ($rechazo = $this->cuentas->rechazoAlEditarCuenta($user, $request->user())) {
            return back()->withErrors(['cuenta' => $rechazo]);
        }

        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        $data = $request->validateWithBag('cuenta', [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Escribe el nombre.',
            'email.required' => 'Escribe el correo.',
            'email.email' => 'Ese correo no es válido.',
            'email.unique' => 'Ese correo ya lo usa otra cuenta.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación no coincide con la contraseña.',
        ]);

        $propia = $user->id === $request->user()->id;
        $cambios = $this->cuentas->actualizarCuenta($user, $data, $propia ? $request->session()->getId() : null);

        if (! $cambios) {
            return back()->with('status', 'No había nada que cambiar.');
        }

        $mensaje = 'Se actualizó '.implode(', ', array_slice($cambios, 0, -1))
            .(count($cambios) > 1 ? ' y ' : '').end($cambios).' de '.$user->name.'.';

        if (in_array('contraseña', $cambios, true)) {
            $mensaje .= $propia
                ? ' Se cerraron tus otras sesiones.'
                : ' Se cerraron sus sesiones: tendrá que entrar con la nueva. Díselo en persona.';
        }

        return back()->with('status', $mensaje);
    }

    /**
     * Asigna (o cambia) el NIP de aprobación de un usuario. Solo admins: lo
     * piden las acciones delicadas, como corregir una etapa de salida
     * después de 72 horas.
     */
    public function asignarNip(User $user, Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nip' => ['required', 'digits_between:4,6', 'confirmed'],
        ], [
            'nip.required' => 'Escribe el NIP.',
            'nip.digits_between' => 'El NIP es de 4 a 6 números.',
            'nip.confirmed' => 'La confirmación no coincide con el NIP.',
        ]);

        $user->setApprovalPin($data['nip']);

        return back()->with('status', "NIP asignado a {$user->name}. Díselo en persona: no se puede volver a ver.");
    }

    public function quitarNip(User $user): RedirectResponse
    {
        $user->forceFill(['approval_pin_hash' => null])->save();

        return back()->with('status', "Se quitó el NIP de {$user->name}.");
    }

    /**
     * Aprueba una cuenta pendiente para darle acceso.
     */
    public function approve(User $user): RedirectResponse
    {
        $this->cuentas->aprobar($user);

        return back()->with('status', "Aprobaste el acceso de {$user->name}. Se le notificó por correo.");
    }

    /**
     * Banea / desactiva una cuenta y cierra sus sesiones activas (también
     * los tokens de la API).
     */
    public function ban(User $user, Request $request): RedirectResponse
    {
        if ($rechazo = $this->cuentas->rechazoAlBanear($user, $request->user())) {
            return back()->with('status', $rechazo);
        }

        $data = $request->validate([
            'banned_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $this->cuentas->banear($user, $data['banned_reason'] ?? null);

        return back()->with('status', "Desactivaste la cuenta de {$user->name}. Se le notificó por correo.");
    }

    /**
     * Elimina una cuenta. Sin historial se borra por completo; con historial
     * se retira (sale del sistema) y lo que registró conserva su nombre.
     */
    public function destroy(User $user, Request $request): RedirectResponse
    {
        if ($rechazo = $this->cuentas->rechazoAlEliminar($user, $request->user())) {
            return back()->withErrors(['usuario' => $rechazo]);
        }

        $nombre = $user->name;
        $completo = $this->cuentas->eliminar($user, $request->user());

        return redirect()->route('admin.users.index')->with('status', $completo
            ? "Eliminaste la cuenta de {$nombre}."
            : "Eliminaste la cuenta de {$nombre}. Ya no puede entrar ni aparece en el sistema; sus ventas, checadas y demás registros conservan su nombre.");
    }

    /**
     * Reactiva una cuenta baneada (le devuelve el acceso).
     */
    public function unban(User $user): RedirectResponse
    {
        $this->cuentas->desbanear($user);

        return back()->with('status', "Reactivaste la cuenta de {$user->name}. Se le notificó por correo.");
    }
}
