<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class TelemetriaAccionesMiddleware
{
    /**
     * Intercepta y registra todas las acciones y peticiones HTTP en tiempo real.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);
        $response = $next($request);
        $duration = round((microtime(true) - $startTime) * 1000, 1);

        // Ignorar polling frecuente de la propia terminal de logs para no ensuciar la bitácora
        if ($request->is('deploy_runner*') || $request->has('action')) {
            return $response;
        }

        $user = $request->user();
        $userDesc = $user ? "Usuario #{$user->id_usuario} ({$user->nombre_completo} - " . ($user->rol?->nombre ?? 'Rol ' . $user->id_rol) . ")" : "Anonimo/Publico";
        $method = $request->method();
        $path = $request->path();
        $status = $response->getStatusCode();
        $ip = $request->ip();

        if ($status >= 500) {
            Log::error("[ERROR_CRITICO_5XX] {$method} /{$path} | HTTP {$status} ({$duration}ms) | {$userDesc} | IP: {$ip}");
        } elseif ($status >= 400) {
            $tag = $status === 404 ? '[RUTA_O_ARCHIVO_NO_ENCONTRADO_404]' : "[ERROR_CLIENTE_{$status}]";
            Log::warning("{$tag} {$method} /{$path} | HTTP {$status} ({$duration}ms) | {$userDesc} | IP: {$ip}");
        } else {
            // Acciones exitosas (GET, POST, PUT, PATCH, DELETE)
            $tipoAccion = match($method) {
                'POST'   => '[ACCION_CREAR/ENVIAR_POST]',
                'PUT', 'PATCH' => '[ACCION_ACTUALIZAR_' . $method . ']',
                'DELETE' => '[ACCION_ELIMINAR_DELETE]',
                default  => '[NAVEGACION_GET]',
            };

            Log::info("{$tipoAccion} /{$path} | HTTP {$status} ({$duration}ms) | {$userDesc} | IP: {$ip}");
        }

        return $response;
    }
}
