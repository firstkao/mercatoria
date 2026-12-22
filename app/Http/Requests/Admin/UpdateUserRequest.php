<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        // Role yang dikirim sama dengan role saat ini bukan perubahan (form edit massal selalu mengirim role).
        if ($this->changesRole($target)) {
            return $this->user()->can('changeRole', $target);
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email,'.$this->route('user')->id],
            'role' => ['sometimes', 'in:crush,customer,admin,super_admin,assistant'],
            'password' => ['nullable', 'string', Password::defaults()],
            // Keputusan desain: admin bisa konfigurasi alamat saat sunting —
            // aturan sama dengan create (UserController::store). Form selalu
            // mengirim (required di HTML); nullable di sini biar payload lama
            // tanpa alamat tetap lolos tanpa mengubah apa-apa.
            'tgl_lahir' => ['nullable', 'date', 'before:today', 'after:1900-01-01'],
            'no_hp' => ['nullable', 'regex:/^(?:\+?62|0)8[1-9][0-9]{6,11}$/'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'kota' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'provinsi_id' => ['nullable', 'integer'],
            'kota_id' => ['nullable', 'integer'],
            'kecamatan_id' => ['nullable', 'integer'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'kode_pos' => ['nullable', 'string', 'max:10'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $target = $this->route('user');

            if (! $this->changesRole($target) || ! $target->isSuperAdmin()) {
                return;
            }

            $otherSuperAdmins = User::where('role', User::ROLE_SUPER_ADMIN)->whereKeyNot($target->id)->count();

            if ($otherSuperAdmins === 0) {
                $validator->errors()->add('role', 'Minimal harus ada 1 super_admin aktif.');
            }
        }];
    }

    private function changesRole(User $target): bool
    {
        return $this->has('role') && $this->input('role') !== $target->role;
    }
}
