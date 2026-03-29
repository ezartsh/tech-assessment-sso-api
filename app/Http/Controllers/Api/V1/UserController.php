<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    use ApiResponse;

    public function show(): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();

        return $this->successResponse('Profile retrieved', [
            'user' => new UserResource($user),
        ]);
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $user->update($request->validated());

        return $this->successResponse('Profile updated', [
            'user' => new UserResource($user->fresh()),
        ]);
    }
}
