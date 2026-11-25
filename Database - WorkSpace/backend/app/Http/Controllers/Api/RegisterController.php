<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        foreach (['name', 'email'] as $field) {
            if (is_string($request->input($field))) {
                $request->merge([$field => trim($request->input($field))]);
            }
        }

        $validated = $request->validate([
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'password' => [
                'bail',
                'required',
                'string',
                'min:8',
                'max:72',
                'confirmed',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (strlen($value) > 72) {
                        $fail('密碼不得超過 72 bytes');
                    }
                },
            ],
            'password_confirmation' => [
                'required',
                'string',
            ],
        ], [
            'email.required' => '請輸入電子郵件',
            'email.email' => '電子郵件格式錯誤',
            'email.max' => '電子郵件不得超過 255 字',
            'email.unique' => '此電子郵件已被註冊',
            'name.required' => '請輸入玩家名稱',
            'name.max' => '玩家名稱不得超過 255 字',
            'password.required' => '請輸入密碼',
            'password.min' => '密碼至少需要 8 字',
            'password.max' => '密碼不得超過 72 字',
            'password.confirmed' => '兩次輸入密碼不一致',
            'password_confirmation.required' => '請再次輸入密碼',
        ]);

        try {
            $user = DB::transaction(function () use ($validated): User {
                $user = User::create([
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'wallet' => 0,
                    'register_date' => now(),
                ]);

                $player = $user->player()->create([
                    'name' => $validated['name'],
                ]);

                $player->library()->firstOrCreate([]);

                $user->setRelation('player', $player);

                return $user;
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (User::where('email', $validated['email'])->exists()) {
                throw ValidationException::withMessages([
                    'email' => ['此電子郵件已被註冊'],
                ]);
            }

            throw $exception;
        }

        return response()->json([
            'message' => '註冊成功',
            'data' => [
                'user_id' => $user->id,
                'email' => $user->email,
                'player' => [
                    'user_id' => $user->player->user_id,
                    'name' => $user->player->name,
                ],
                'register_date' => $user->register_date->toIso8601String(),
            ],
        ], 201);
    }
}
