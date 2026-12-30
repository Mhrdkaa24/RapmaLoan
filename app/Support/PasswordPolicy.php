<?php

namespace App\Support;

use Closure;
use Illuminate\Validation\Rules\Password;

class PasswordPolicy
{
    /**
     * Daftar password umum yang tidak boleh dipakai.
     *
     * @var list<string>
     */
    private const COMMON_PASSWORDS = [
        'password', 'password123', 'password1234', 'password12345', 'passwordbaru123',
        'rahasia123', 'rahasia1234', 'admin123', 'admin1234', 'qwerty123', 'qwerty1234',
        '1234567890', '12345678910', 'iloveyou123', 'welcome123', 'letmein123',
        'rapmafm123', 'rapma1234', 'peminjam123', 'bismillah123',
    ];

    /**
     * Aturan password kuat: minimal 10 karakter, huruf besar & kecil, angka, simbol,
     * serta bukan password umum.
     *
     * @return array<int, mixed>
     */
    public static function rules(): array
    {
        return [
            'required',
            'string',
            'max:255',
            Password::min(10)->letters()->mixedCase()->numbers()->symbols(),
            function (string $attribute, mixed $value, Closure $fail): void {
                $lower = strtolower((string) $value);

                if (in_array($lower, self::COMMON_PASSWORDS, true)) {
                    $fail('Password terlalu umum dan mudah ditebak. Gunakan kombinasi lain.');
                }

                if (preg_match('/^(.)\1+$/', (string) $value) === 1) {
                    $fail('Password tidak boleh terdiri dari satu karakter berulang.');
                }
            },
        ];
    }

    /**
     * Pesan validasi berbahasa Indonesia untuk aturan password.
     *
     * @return array<string, string>
     */
    public static function messages(string $prefix = 'password'): array
    {
        return [
            $prefix.'.required' => 'Password wajib diisi.',
            $prefix.'.string' => 'Password harus berupa teks.',
            $prefix.'.max' => 'Password maksimal 255 karakter.',
            $prefix.'.min' => 'Password minimal 10 karakter.',
            $prefix.'.letters' => 'Password harus mengandung huruf.',
            $prefix.'.mixed' => 'Password harus mengandung huruf besar dan huruf kecil.',
            $prefix.'.numbers' => 'Password harus mengandung angka.',
            $prefix.'.symbols' => 'Password harus mengandung simbol, misalnya ! @ # $ %.',
            $prefix.'.confirmed' => 'Konfirmasi password tidak cocok.',
        ];
    }

    /**
     * Aturan tambahan untuk password baru yang tidak boleh sama dengan password lama.
     */
    public static function notSameAsCurrent(string $hash): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($hash): void {
            if (is_string($value) && $value !== '' && password_verify($value, $hash)) {
                $fail('Password baru tidak boleh sama dengan password lama.');
            }
        };
    }
}
