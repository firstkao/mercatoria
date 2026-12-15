<?php

// Terjemahan status password broker Laravel (bawaan vendor berbahasa Inggris).
// Dipakai ForgotPasswordController ("Kami telah mengirim...") dan
// ResetPasswordController (token invalid / email tak terdaftar / throttle).
return [
    'reset'     => 'Kata sandi Anda sudah direset.',
    'sent'      => 'Kami telah mengirim tautan reset kata sandi ke email Anda. Jika emailnya tidak muncul, cek folder spam.',
    'throttled' => 'Terlalu banyak percobaan. Coba lagi dalam :seconds detik.',
    'token'     => 'Tautan reset kata sandi tidak valid atau sudah kedaluwarsa.',
    'user'      => 'Kami tidak dapat menemukan akun dengan email tersebut.',
];
