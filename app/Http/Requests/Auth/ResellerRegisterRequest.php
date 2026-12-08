<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Pendaftaran Sócio (PRD §52 v4.21): form yang sama dengan buyer, tanpa
 * tanggal lahir dan kode undangan. Semua guard identitas/spam/buyer protection
 * tetap diwarisi dari RegisterRequest.
 */
class ResellerRegisterRequest extends RegisterRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        unset($rules['tgl_lahir'], $rules['referral_code']);

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = parent::messages();

        unset($messages['referral_code.exists']);

        return $messages;
    }

    /**
     * @return array<string, mixed>
     */
    public function userData(): array
    {
        $data = parent::userData();

        unset($data['tgl_lahir']);

        return $data;
    }
}
