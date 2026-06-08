<?php

namespace App\Modules\Identity\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Http\Requests\LoginRequest;
use App\Modules\Identity\Http\Resources\UserResource;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AuthController extends Controller
{
    public function __construct(private TwoFactorService $twoFactor) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $throttleKey = strtolower($request->input('email')) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw new HttpException(429, 'Too many login attempts. Try again later.');
        }

        $user = User::where('email', $request->input('email'))->first();

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            RateLimiter::hit($throttleKey, 15 * 60);
            throw new HttpException(401, 'Invalid credentials.');
        }

        if ($user->status !== 'active') {
            throw new HttpException(403, 'Account is not active.');
        }

        if ($user->two_factor_secret) {
            $challenge = $this->twoFactor->createChallenge($user);
            return response()->json([
                'data' => [
                    'mfa_required'   => true,
                    'challenge_id'   => $challenge->id,
                ],
            ]);
        }

        RateLimiter::clear($throttleKey);

        $token = $user->createToken(
            name: $request->input('device_name', 'web'),
            abilities: ['*'],
        )->plainTextToken;

        $user->forceFill(['last_login_at' => now()])->save();

        return response()->json([
            'data' => [
                'token' => $token,
                'user'  => new UserResource($user),
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => new UserResource($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['data' => ['ok' => true]]);
    }

    public function enable2fa(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->twoFactor->setup($request->user())]);
    }

    public function verify2fa(Request $request): JsonResponse
    {
        $request->validate([
            'challenge_id' => ['required', 'string'],
            'code'         => ['required', 'digits:6'],
        ]);

        $user = $this->twoFactor->verifyChallenge(
            $request->input('challenge_id'),
            $request->input('code'),
        );

        $token = $user->createToken('web')->plainTextToken;

        return response()->json([
            'data' => [
                'token' => $token,
                'user'  => new UserResource($user),
            ],
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        // Dispatched in queue; always 200 to avoid user enumeration.
        \App\Modules\Identity\Jobs\SendPasswordResetEmail::dispatch($request->input('email'));
        return response()->json(['data' => ['ok' => true]]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'token'    => ['required', 'string'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        // delegated to a service – stub
        return response()->json(['data' => ['ok' => true]]);
    }
}
