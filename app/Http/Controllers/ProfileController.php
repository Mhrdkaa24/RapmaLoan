<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    /**
     * Menampilkan profil user yang sedang login.
     */
    public function show(Request $request): JsonResponse|View
    {
        $user = $request->user()->loadCount('loans');

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $user,
            ]);
        }

        return view('profil', ['user' => $user]);
    }

    /**
     * Memperbarui profil dan/atau password user yang sedang login.
     */
    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $rules = [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'no_hp' => ['sometimes', 'nullable', 'string', 'max:20'],
        ];

        if ($request->filled('password')) {
            $rules['password_lama'] = ['required', 'string'];
            $rules['password'] = ['required', 'string', 'confirmed', Password::min(8)];
        }

        $data = $request->validate($rules, [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'password_lama.required' => 'Password lama wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        if (isset($data['password'])) {
            if (! Hash::check((string) $request->input('password_lama'), $user->password)) {
                throw ValidationException::withMessages([
                    'password_lama' => 'Password lama salah.',
                ]);
            }
        }

        unset($data['password_lama']);

        $user->update($data);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Profil berhasil diperbarui.',
                'data' => $user->fresh()->loadCount('loans'),
            ]);
        }

        return redirect()
            ->route('profil.show')
            ->with('status', 'Profil berhasil diperbarui.');
    }
}
