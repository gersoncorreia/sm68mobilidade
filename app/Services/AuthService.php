<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Models\Driver;
use App\Models\AppSetting;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function login(string $email, string $password, ?string $fcmToken = null): array
    {
        $user = User::where('email', $email)
            ->orWhere('phone', $email)
            ->first();

        if (!$user || !Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Credenciais informadas inválidas.'],
            ]);
        }

        if ($user->status === 'suspended') {
            throw ValidationException::withMessages([
                'email' => ['Esta conta encontra-se suspensa pela administração.'],
            ]);
        }

        if ($fcmToken) {
            $user->fcm_token = $fcmToken;
            $user->save();
        }

        $token = $user->createToken('mobile_app_token')->plainTextToken;

        return [
            'user' => $this->formatUser($user),
            'token' => $token,
        ];
    }

    public function registerPassenger(array $data): array
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role' => 'passenger',
            'status' => 'active',
            'fcm_token' => $data['fcm_token'] ?? null,
        ]);

        $token = $user->createToken('mobile_passenger_token')->plainTextToken;

        return [
            'user' => $this->formatUser($user),
            'token' => $token,
        ];
    }

    public function registerDriver(array $data, ?string $cnhPhotoPath = null, ?string $crlvPhotoPath = null): array
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role' => 'driver',
            'status' => 'active',
            'fcm_token' => $data['fcm_token'] ?? null,
        ]);

        return $this->attachDriverProfile($user, $data, $cnhPhotoPath, $crlvPhotoPath);
    }

    public function attachDriverProfile(User $user, array $data, ?string $cnhPhotoPath = null, ?string $crlvPhotoPath = null): array
    {
        if (!empty($data['fcm_token'])) {
            $user->fcm_token = $data['fcm_token'];
            $user->save();
        }

        $gender = $data['gender'] ?? 'male';
        $propulsion = $data['propulsion_type'] ?? 'electric';
        $defaultCategory = match (true) {
            $gender === 'female' => 'eco_mulher',
            $propulsion === 'hybrid' => 'eco_hibrido',
            default => 'eco_eletrico',
        };

        $requireDocs = AppSetting::getBool('require_driver_docs_approval', false);

        Driver::create([
            'user_id' => $user->id,
            'gender' => $gender,
            'propulsion_type' => $propulsion,
            'cnh_number' => !empty($data['cnh_number']) ? $data['cnh_number'] : ('PEND-' . strtoupper(substr(md5((string) microtime(true)), 0, 8))),
            'cnh_photo_path' => $cnhPhotoPath,
            'crlv_number' => $data['crlv_number'] ?? null,
            'crlv_photo_path' => $crlvPhotoPath,
            'vehicle_model' => $data['vehicle_model'],
            'vehicle_plate' => strtoupper($data['vehicle_plate']),
            'vehicle_color' => $data['vehicle_color'] ?? 'Branco',
            'vehicle_year' => (int) ($data['vehicle_year'] ?? date('Y')),
            'category' => $data['category'] ?? $defaultCategory,
            'is_approved' => !$requireDocs,
            'is_online' => !$requireDocs,
        ]);

        $user->unsetRelation('driver');

        $token = $user->createToken('mobile_driver_token')->plainTextToken;

        return [
            'user' => $this->formatUser($user),
            'token' => $token,
        ];
    }

    public function formatUser(User $user): array
    {
        $driver = $user->driver;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'avatar_url' => $user->avatar_url,
            'has_driver_profile' => $driver !== null,
            'driver_profile' => $driver ? [
                'id' => $driver->id,
                'gender' => $driver->gender ?? 'male',
                'propulsion_type' => $driver->propulsion_type ?? 'electric',
                'vehicle_model' => $driver->vehicle_model,
                'vehicle_plate' => $driver->vehicle_plate,
                'category' => $driver->category,
                'is_approved' => $driver->is_approved,
                'is_online' => $driver->is_online,
                'rating_avg' => $driver->rating_avg,
                'wallet_balance_cents' => $driver->wallet_balance_cents,
            ] : null,
        ];
    }
}
