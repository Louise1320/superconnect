<?php

namespace App\Http\Responses;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): Response
    {
        $user = $request->user();

        $targetUrl = $user instanceof User
            ? route($user->dashboardRouteName())
            : route('dashboard');

        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false, 'redirect' => $targetUrl]);
        }

        return new RedirectResponse($targetUrl);
    }
}
