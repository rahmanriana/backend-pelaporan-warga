<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        $this->renderable(function (Throwable $e, Request $request) {
            if (!($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            // Validation errors
            if ($e instanceof ValidationException) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'data' => [
                        'errors' => $e->errors(),
                    ],
                ], 422);
            }

            // Unauthenticated (missing/invalid token)
            if ($e instanceof AuthenticationException) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.',
                    'data' => null,
                ], 401);
            }

            // HTTP exceptions (404/405/etc)
            if ($e instanceof HttpExceptionInterface) {
                $status = $e->getStatusCode();
                $message = 'Terjadi kesalahan pada server';

                if ($status === 404) {
                    $message = 'Endpoint tidak ditemukan';
                } elseif ($status === 405) {
                    $message = 'Method tidak diizinkan';
                }

                $payload = [
                    'success' => false,
                    'message' => $message,
                    'data' => null,
                ];

                if (config('app.debug')) {
                    $payload['data'] = [
                        'exception' => class_basename($e),
                        'message' => $e->getMessage(),
                    ];
                }

                return response()->json($payload, $status);
            }

            $payload = [
                'success' => false,
                'message' => 'Terjadi kesalahan pada server',
                'data' => null,
            ];

            if (config('app.debug')) {
                $payload['data'] = [
                    'exception' => class_basename($e),
                    'message' => $e->getMessage(),
                ];
            }

            return response()->json($payload, 500);
        });
    }
}
