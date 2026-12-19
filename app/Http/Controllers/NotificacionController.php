<?php

namespace App\Http\Controllers;

use App\Support\PanelNotificaciones;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * La campana y su panel en vivo.
 *
 * Leer una notificación NO la borra: queda como leída. Solo se borra cuando
 * el usuario lo pide (una por una, o todas las leídas).
 */
class NotificacionController extends Controller
{
    /** Lo que pinta el panel; se consulta cada 20 s. */
    public function panel(Request $request): JsonResponse
    {
        return response()->json(PanelNotificaciones::datos($request->user()));
    }

    public function abrir(Request $request, string $id): RedirectResponse
    {
        $n = $request->user()->notifications()->whereKey($id)->first();

        if (! $n) {
            return redirect()->route('dashboard');
        }

        $n->markAsRead();

        return redirect()->to($n->data['url'] ?? route('dashboard'));
    }

    public function leer(Request $request, string $id): JsonResponse
    {
        $request->user()->notifications()->whereKey($id)->first()?->markAsRead();

        return response()->json(['ok' => true]);
    }

    public function noLeida(Request $request, string $id): JsonResponse
    {
        $request->user()->notifications()->whereKey($id)->update(['read_at' => null]);

        return response()->json(['ok' => true]);
    }

    public function leerTodas(Request $request): RedirectResponse|JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('status', 'Notificaciones marcadas como leídas.');
    }

    public function borrar(Request $request, string $id): JsonResponse
    {
        $request->user()->notifications()->whereKey($id)->delete();

        return response()->json(['ok' => true]);
    }

    public function borrarLeidas(Request $request): JsonResponse
    {
        $n = $request->user()->readNotifications()->delete();

        return response()->json(['ok' => true, 'borradas' => $n]);
    }
}
