<?php

namespace App\Http\Requests\Auth;

use App\Models\Customer;
use App\Models\IndonesiaRegion;
use App\Models\Spammer;
use App\Models\SpammerIp;
use App\Models\User;
use App\Services\Admin\AdminNotificationService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class RegisterRequest extends FormRequest
{
    /**
     * Error validasi yang dihitung sebagai sinyal spam (PRD 10.8).
     *
     * Hanya anchor identitas yang dipakai Spammer: email dan no_hp yang formatnya
     * rusak. Kesalahan form manusia — password/password_confirmation, agree_tnc,
     * agree_privacy, tgl_lahir, name, provinsi/kota/kecamatan, alamat, kode_pos,
     * referral_code — sengaja TIDAK dihitung supaya user sah yang salah isi form
     * tiga kali tidak berakhir di ban permanen.
     */
    private const SPAM_ERROR_KEYS = ['email', 'no_hp'];

    /**
     * Satu pesan untuk semua kondisi identitas tidak tersedia (akun, pelanggan,
     * diblokir, batas daftar) supaya status sebuah email tidak bisa ditebak.
     */
    private const IDENTITY_TAKEN_MESSAGE = 'Email atau nomor WhatsApp tidak dapat digunakan untuk mendaftar.';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Email adalah identitas tunggal lintas peran (buyer/reseller): simpan
     * huruf kecil supaya pengecekan unik tidak bisa dikelabui beda kapital.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('email')) {
            $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'tgl_lahir' => ['required', 'date', 'before:today', 'after:1900-01-01'],
            'no_hp' => ['required', 'string', 'regex:/^(?:\+?62|0)8[1-9][0-9]{6,11}$/'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'provinsi' => ['required', 'string', 'max:100'],
            'provinsi_id' => ['nullable', 'integer'],
            'kota' => ['required', 'string', 'max:100'],
            'kota_id' => ['nullable', 'integer'],
            'kecamatan' => ['required', 'string', 'max:100'],
            'kecamatan_id' => ['nullable', 'integer'],
            'alamat' => ['required', 'string', 'max:500'],
            'kode_pos' => ['required', 'string', 'regex:/^[0-9]{5}$/'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'agree_tnc' => ['accepted'],
            'agree_privacy' => ['accepted'],
            'referral_code' => ['nullable', 'string', 'exists:users,referral_code'],
        ];
    }

    public function messages(): array
    {
        return [
            'no_hp.regex' => 'Format nomor HP harus 08xxx atau 628xxx.',
            'agree_tnc' => 'Kamu harus menyetujui Syarat & Ketentuan.',
            'agree_privacy' => 'Kamu harus menyetujui Kebijakan Privasi.',
            'referral_code.exists' => 'Kode undangan tidak ditemukan.',
            // Pesan seragam: jangan bocorkan apakah email sudah jadi akun/pelanggan/diblokir.
            'email.unique' => self::IDENTITY_TAKEN_MESSAGE,
        ];
    }

    /**
     * Buyer Protection (PRD 11) + spammer (PRD 10) + batas 3x daftar (PRD 7.3).
     */
    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $email = (string) $this->input('email');
            $noHp = normalize_phone((string) $this->input('no_hp'));

            $blockedEmail = Spammer::query()
                ->where('status', Spammer::STATUS_BLOCKED)
                ->where('email', $email)
                ->exists();

            $blockedPhone = Spammer::query()
                ->where('status', Spammer::STATUS_BLOCKED)
                ->where('no_hp', $noHp)
                ->exists();

            if ($blockedEmail || $blockedPhone) {
                // PRD 10.5: IP yang mencoba pakai identitas ter-block ikut dicatat,
                // ditautkan ke baris spammers-nya supaya admin tahu IP mana yang
                // perlu dibebaskan setelah unban (P1 #17).
                if ($ip = get_real_ip($this)) {
                    SpammerIp::recordAttempt($ip, (string) $this->userAgent(), $this->blockedSpammerId($email, $noHp));
                }
            }

            if ($blockedEmail) {
                $validator->errors()->add('email', self::IDENTITY_TAKEN_MESSAGE);
            }

            if ($blockedPhone) {
                $validator->errors()->add('no_hp', self::IDENTITY_TAKEN_MESSAGE);
            }

            $isExistingCustomer = Customer::query()
                ->where('email', $email)
                ->orWhere('no_hp', $noHp)
                ->exists();

            if ($isExistingCustomer) {
                $validator->errors()->add('email', self::IDENTITY_TAKEN_MESSAGE);
                $this->session()->flash('buyer_protection', true);
            }

            $registrationCount = User::query()
                ->where('email', $email)
                ->orWhere('no_hp', $noHp)
                ->count();

            if ($registrationCount >= 3) {
                $validator->errors()->add('no_hp', self::IDENTITY_TAKEN_MESSAGE);
            }

            // Self-referral: kode undangan milik orang dengan no HP yang sama ditolak.
            if ($this->filled('referral_code')) {
                $referrer = User::where('referral_code', $this->input('referral_code'))->first();

                if ($referrer && normalize_phone((string) $referrer->no_hp) === $noHp) {
                    $validator->errors()->add('referral_code', 'Kode undangan tidak dapat digunakan untuk diri sendiri.');
                }
            }

            // Dropdown berantai alamat: rantai provinsi -> kota -> kecamatan harus valid.
            foreach (IndonesiaRegion::chainErrors(
                $this->input('provinsi_id'),
                $this->input('kota_id'),
                $this->input('kecamatan_id')
            ) as $field => $messages) {
                foreach ($messages as $message) {
                    $validator->errors()->add($field, $message);
                }
            }

            // PRD 7.3 + 10.8: auto-ban hanya dipicu error identitas (lihat SPAM_ERROR_KEYS),
            // dan hanya anchor yang benar-benar error yang dihitung.
            $failingIdentityKeys = array_intersect(
                array_keys($validator->errors()->toArray()),
                self::SPAM_ERROR_KEYS
            );

            if ($failingIdentityKeys !== []) {
                $this->recordRegistrationFailure($failingIdentityKeys, $email, $noHp);
            }
        });
    }

    /**
     * Baris spammers yang memblokir email atau no HP ini, untuk penautan IP (P1 #17).
     */
    private function blockedSpammerId(string $email, string $noHp): ?int
    {
        return Spammer::query()
            ->where('status', Spammer::STATUS_BLOCKED)
            ->where(fn ($q) => $q->where('email', $email)->orWhere('no_hp', $noHp))
            ->value('id');
    }

    /**
     * Identitas lolos validasi: hitungan gagal daftar untuk email/no HP ini di-reset,
     * supaya sisa percobaan lama tidak menumpuk jadi auto-ban di masa depan.
     */
    protected function passedValidation(): void
    {
        $email = strtolower(trim((string) $this->input('email')));

        foreach ([$email, normalize_phone((string) $this->input('no_hp'))] as $anchor) {
            if ($anchor !== '') {
                Cache::forget('register_fail:'.sha1($anchor));
            }
        }
    }

    /**
     * Hitung gagal daftar per identitas yang belum terdaftar (PRD 10.8).
     * Identitas yang sudah punya akun/pelanggan tidak dihitung: pemilik akun yang lupa
     * lalu mencoba daftar ulang tidak boleh kena ban permanen.
     * Hanya anchor yang error yang dinaikkan — salah no_hp tidak menambah counter email.
     * Mencapai 3x -> Spammer::create (reason=auto_ban, status=blocked) permanen.
     *
     * @param  array<int, string>  $failingKeys  subset dari SPAM_ERROR_KEYS
     */
    private function recordRegistrationFailure(array $failingKeys, string $email, string $noHp): void
    {
        $ownsAccount = User::where('email', $email)->orWhere('no_hp', $noHp)->exists()
            || Customer::where('email', $email)->orWhere('no_hp', $noHp)->exists();

        if ($ownsAccount) {
            return;
        }

        $anchors = array_filter([
            'email' => in_array('email', $failingKeys, true) ? strtolower(trim($email)) : '',
            'no_hp' => in_array('no_hp', $failingKeys, true) ? $noHp : '',
        ]);

        foreach ($anchors as $anchor) {
            $key = 'register_fail:'.sha1($anchor);
            Cache::add($key, 0, now()->addDays(7));

            if (Cache::increment($key) < 3) {
                continue;
            }

            $spammer = Spammer::firstOrCreate(
                ['email' => $email],
                [
                    'no_hp' => $noHp,
                    'reason' => Spammer::REASON_AUTO_BAN,
                    'status' => Spammer::STATUS_BLOCKED,
                    'unblock_count' => 0,
                    'banned_at' => now(),
                ]
            );

            if ($spammer->wasRecentlyCreated) {
                app(AdminNotificationService::class)->notify(
                    'spammer_baru',
                    'Spammer baru (auto-ban): '.$email,
                    '/office/spammers'
                );
            }

            return;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function userData(): array
    {
        // Id wilayah (dropdown berantai) melengkapi kolom string; nama diisi dari tabel bila id dikirim.
        $regionNames = IndonesiaRegion::namesFor(
            $this->input('provinsi_id'),
            $this->input('kota_id'),
            $this->input('kecamatan_id')
        );

        return [
            'name' => $this->input('name'),
            'tgl_lahir' => $this->input('tgl_lahir'),
            'no_hp' => normalize_phone((string) $this->input('no_hp')),
            'email' => $this->input('email'),
            'provinsi' => $regionNames['provinsi'] ?? $this->input('provinsi'),
            'provinsi_id' => $this->input('provinsi_id') ?: null,
            'kota' => $regionNames['kota'] ?? $this->input('kota'),
            'kota_id' => $this->input('kota_id') ?: null,
            'kecamatan' => $regionNames['kecamatan'] ?? $this->input('kecamatan'),
            'kecamatan_id' => $this->input('kecamatan_id') ?: null,
            'alamat' => $this->input('alamat'),
            'kode_pos' => $this->input('kode_pos'),
            'password' => $this->input('password'),
        ];
    }
}
