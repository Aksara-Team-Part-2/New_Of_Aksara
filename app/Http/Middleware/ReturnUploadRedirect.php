<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Unggahan dengan progress bar dikirim lewat XHR (resources/js/berkas.js).
 *
 * XHR mengikuti redirect sendiri, sehingga pesan sukses dan pesan kesalahan
 * habis terpakai sebelum halaman dibuka. Karena itu alamat tujuannya dikirim
 * sebagai JSON, lalu browser yang membukanya.
 */
class ReturnUploadRedirect
{
    public const HEADER = 'X-Unggah';

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->hasHeader(self::HEADER) && $response instanceof RedirectResponse) {
            return new JsonResponse(['redirect' => $response->getTargetUrl()]);
        }

        return $response;
    }
}
