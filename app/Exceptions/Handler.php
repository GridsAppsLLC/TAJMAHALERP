<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Auth\AuthenticationException;
use Throwable;
use Exception;
use App\Http\Controllers\BaseController;
use App\Http\Responses\ApiResponse;




class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var arrays
     */
 
    protected $dontReport = [
        \Illuminate\Auth\AuthenticationException::class,
        \Illuminate\Auth\Access\AuthorizationException::class,
        \Symfony\Component\HttpKernel\Exception\HttpException::class,
        \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException::class,
        \Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class,
        \Illuminate\Database\Eloquent\ModelNotFoundException::class,
        \Illuminate\Session\TokenMismatchException::class,
        \Illuminate\Validation\ValidationException::class,
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array
     */
    protected $dontFlash = [
        'password',
        'password_confirmation',
    ];

    /**
     * Report or log an exception.
     *
     * @param  \Throwable  $exception
     * @return void
     *
     * @throws \Exception
     */
    public function report(Throwable $exception)
    {
        parent::report($exception);
    }

    /**
     * Render an exception into an HTTP response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Throwable  $exception
     * @return \Symfony\Component\HttpFoundation\Response
     *
     * @throws \Throwable
     */
      

        // public function destroyCookie($cookie_name){
        
        //     $domain = ($_SERVER['SERVER_NAME'] != 'localhost') ? $_SERVER['SERVER_NAME'] : '.'.$_SERVER['SERVER_NAME'];

        //     if (isset($_COOKIE[$cookie_name])) {
        //         unset($_COOKIE[$cookie_name]);  
        //         setcookie($cookie_name, '', time() - 2147483647, '/', $domain); // empty value and old timestamp
        //     }
        // }
        // protected function unauthenticated($request, AuthenticationException $exception)
        // {
        //     if ($request->expectsJson()) {
        //         $this->destroyCookie('Stocky_token');

        //         return response()->json([
        //             'message' => 'Unauthenticated.',
        //             'status' => 401,
        //         ], 401);
        //     }

        // }


        public function render($request, Throwable $exception)
        {
            if ($request->is('api/v1', 'api/v1/*')) {
                return $this->renderApiV1($exception);
            }

            if ($exception instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                return response()->json([
                    'message' => 'Not found',
                    'status' => 404,
                ], 404);

            }else  if ($exception instanceof \Illuminate\Auth\Access\AuthorizationException) {
                return response()->json([
                    'message' => 'You are not authorized',
                    'status' => 403,
                ], 403);
            }

            return parent::render($request, $exception);
        }

        /**
         * Every /api/v1 error in one shape: { "error": { "code", "message", "details"? } }.
         * Never exposes exception messages or stack traces for server errors.
         */
        protected function renderApiV1(Throwable $exception)
        {
            if ($exception instanceof \Illuminate\Validation\ValidationException) {
                return ApiResponse::error('validation_failed', 'The given data was invalid.', 422, $exception->errors());
            }
            if ($exception instanceof AuthenticationException) {
                return ApiResponse::error('unauthenticated', 'Authentication required.', 401);
            }
            if ($exception instanceof \Illuminate\Auth\Access\AuthorizationException) {
                return ApiResponse::error('forbidden', 'You are not allowed to do this.', 403);
            }
            if ($exception instanceof \Illuminate\Database\Eloquent\ModelNotFoundException
                || $exception instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
                return ApiResponse::error('not_found', 'Not found.', 404);
            }
            if ($exception instanceof \Illuminate\Http\Exceptions\ThrottleRequestsException) {
                return ApiResponse::error('too_many_requests', 'Too many requests. Try again later.', 429, [], $exception->getHeaders());
            }
            if ($exception instanceof \Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException) {
                return ApiResponse::error('method_not_allowed', 'Method not allowed.', 405, [], $exception->getHeaders());
            }
            if ($exception instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface
                && $exception->getStatusCode() < 500) {
                return ApiResponse::error('http_error', 'Request could not be processed.', $exception->getStatusCode(), [], $exception->getHeaders());
            }

            return ApiResponse::error('server_error', 'Something went wrong. Please try again later.', 500);
        }
       

    
}
