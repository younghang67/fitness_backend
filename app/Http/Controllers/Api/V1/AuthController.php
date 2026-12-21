<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->safe()->only(['name', 'email', 'password']);

        $user = DB::transaction(function () use ($validated): User {
            $user = User::create($validated);
            $memberRole = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web']);
            $user->assignRole($memberRole);

            return $user;
        });

        $deviceName = $request->string('device_name')->toString() ?: 'api-token';
        $token = $user->createToken($deviceName)->plainTextToken;

        return UserResource::make($user->loadMissing('roles'))
            ->additional(['token' => $token])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->string('email')->toString())->first();

        if (! $user || ! Hash::check($request->string('password')->toString(), $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if ($user->isDeactivated()) {
            abort(Response::HTTP_FORBIDDEN, 'This account has been deactivated.');
        }

        $deviceName = $request->string('device_name')->toString() ?: 'api-token';
        $token = $user->createToken($deviceName)->plainTextToken;

        return UserResource::make($user->loadMissing(['profile', 'roles']))
            ->additional(['token' => $token])
            ->response()
            ->setStatusCode(Response::HTTP_OK);
    }

    public function logout(Request $request): Response
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->noContent();
    }

    public function me(Request $request): UserResource
    {
        /** @var User $user */
        $user = $request->user();

        return UserResource::make($user->loadMissing(['profile', 'roles']));
    }
}
