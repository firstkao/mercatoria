@extends('admin.layouts.admin')

@section('title', $user->exists ? 'Edit User' : 'Tambah User')

@section('content')
<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <p style="margin:0; font-size:13px; color:#6B7280;">
                <a href="{{ route('office.users.index') }}" style="color:#6B7280; text-decoration:none;">Pengguna</a>
                <span style="margin:0 4px;">/</span>
                {{ $user->exists ? 'Edit' : 'Tambah' }}
            </p>
            <h1 style="margin:4px 0 0; font-size:24px; font-weight:700; color:#111827;">
                {{ $user->exists ? 'Edit: '.$user->name : 'Tambah User' }}
            </h1>
        </div>
        <div style="display:flex; align-items:center; gap:8px;">
            @if ($user->exists)
                <span style="background:{{ $user->isAdmin() ? '#ECFDF5' : '#F3F4F6' }}; color:{{ $user->isAdmin() ? '#047857' : '#6B7280' }}; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">
                    {{ \Illuminate\Support\Str::headline($user->role) }}
                </span>
            @endif
            <a href="{{ route('office.users.index') }}"
               style="border:1px solid #E5E7EB; background:#fff; color:#374151; border-radius:8px; padding:8px 14px; font-size:13px; font-weight:500; text-decoration:none;">
                ← Kembali
            </a>
        </div>
    </div>

    {{-- Form --}}
    <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="padding:16px 20px; border-bottom:1px solid #F3F4F6;">
            <h2 style="margin:0; font-size:16px; font-weight:600; color:#111827;">
                {{ $user->exists ? 'Edit Data User' : 'Data User Baru' }}
            </h2>
        </div>

        <form method="POST" action="{{ $user->exists ? route('office.users.update', $user) : route('office.users.store') }}" style="padding:20px;">
            @csrf
            @if ($user->exists) @method('PUT') @endif

            @if ($errors->any())
                <div style="background:#FEF2F2; border:1px solid #FECACA; color:#991B1B; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13px;">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <p style="margin:0 0 12px; font-size:13px; font-weight:600; color:#6B7280;">Info Akun</p>

            <div style="display:flex; flex-wrap:wrap; gap:12px; margin-bottom:20px;">
                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Nama <span style="color:#DC2626;">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required placeholder="Nama lengkap"
                           style="width:220px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                </div>
                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Email <span style="color:#DC2626;">*</span></label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required placeholder="user@email.com"
                           style="width:250px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                </div>
                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">
                        Password
                        @if ($user->exists)
                            <span style="color:#9CA3AF; font-weight:400;">(kosongkan bila tetap)</span>
                        @else
                            <span style="color:#DC2626;">*</span>
                        @endif
                    </label>
                    <input type="password" name="password" {{ $user->exists ? '' : 'required' }} placeholder="••••••••"
                           style="width:200px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                </div>
                <div>
                    <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Role</label>
                    @if (! $user->exists)
                        <select name="role" style="border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; background:#fff;">
                            <option value="customer" @selected(old('role', 'customer') === 'customer')>Customer</option>
                        </select>
                    @elseif (auth()->user()->can('changeRole', $user))
                        <select name="role" style="border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; background:#fff;">
                            @foreach (['crush' => 'Crush', 'customer' => 'Customer', 'admin' => 'Admin', 'super_admin' => 'Super Admin'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('role', $user->role) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    @else
                        <span style="display:inline-flex; align-items:center; height:38px; background:#F3F4F6; color:#6B7280; font-size:13px; font-weight:600; padding:0 12px; border-radius:8px;">
                            {{ \Illuminate\Support\Str::headline($user->role) }}
                        </span>
                    @endif
                </div>
            </div>

            {{-- Alamat (hanya untuk create) --}}
            @unless ($user->exists)
                <div style="border-top:1px solid #F3F4F6; padding-top:20px; margin-bottom:20px;">
                    <p style="margin:0 0 12px; font-size:13px; font-weight:600; color:#6B7280;">Info Alamat</p>

                    <div style="display:flex; flex-wrap:wrap; gap:12px; margin-bottom:12px;">
                        <div>
                            <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Tanggal Lahir <span style="color:#DC2626;">*</span></label>
                            <input type="date" name="tgl_lahir" value="{{ old('tgl_lahir') }}" required
                                   style="width:160px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                        </div>
                        <div>
                            <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">No HP <span style="color:#DC2626;">*</span></label>
                            <input type="text" name="no_hp" value="{{ old('no_hp') }}" required placeholder="08xxxxxxxxxx"
                                   inputmode="numeric" oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                                   style="width:180px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                        </div>
                        <div>
                            <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Provinsi <span style="color:#DC2626;">*</span></label>
                            <input type="text" name="provinsi" value="{{ old('provinsi') }}" required placeholder="cth: DKI Jakarta"
                                   style="width:170px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                        </div>
                        <div>
                            <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Kota <span style="color:#DC2626;">*</span></label>
                            <input type="text" name="kota" value="{{ old('kota') }}" required placeholder="cth: Jakarta Selatan"
                                   style="width:170px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                        </div>
                    </div>

                    <div style="display:flex; flex-wrap:wrap; gap:12px;">
                        <div>
                            <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Kecamatan <span style="color:#DC2626;">*</span></label>
                            <input type="text" name="kecamatan" value="{{ old('kecamatan') }}" required placeholder="cth: Tebet"
                                   style="width:170px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                        </div>
                        <div>
                            <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Kode Pos <span style="color:#DC2626;">*</span></label>
                            <input type="text" name="kode_pos" value="{{ old('kode_pos') }}" required placeholder="12xxx"
                                   inputmode="numeric" oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                                   style="width:130px; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                        </div>
                        <div style="flex:1; min-width:200px;">
                            <label style="display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px;">Alamat <span style="color:#DC2626;">*</span></label>
                            <textarea name="alamat" rows="1" required placeholder="Jl. ..."
                                      style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; resize:none; min-height:38px; box-sizing:border-box;"></textarea>
                        </div>
                    </div>
                </div>
            @endunless

            <div style="border-top:1px solid #F3F4F6; padding-top:20px; display:flex; gap:12px;">
                <button type="submit" style="background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:10px 20px; font-size:14px; font-weight:600; cursor:pointer;">
                    {{ $user->exists ? 'Simpan Perubahan' : 'Simpan User' }}
                </button>
                @if ($user->exists)
                    <a href="{{ route('office.users.index') }}"
                       style="border:1px solid #E5E7EB; background:#fff; color:#374151; border-radius:8px; padding:10px 20px; font-size:14px; font-weight:500; text-decoration:none;">
                        Batal
                    </a>
                @endif
            </div>
        </form>
    </div>

    @if ($user->exists && $user->role === \App\Models\User::ROLE_CUSTOMER && isset($vouchers))
        <div style="margin-top:20px;">
            @include('admin.customers._gift-modal', ['user' => $user, 'vouchers' => $vouchers])
        </div>
    @endif

    {{-- Referral Info --}}
    @isset($visit)
        @if (data_get($visit, 'source') || data_get($visit, 'landing_page'))
            <div style="margin-top:20px; background:#F9FAFB; border:1px solid #F3F4F6; border-radius:12px; padding:16px;">
                <p style="margin:0; font-size:13px; font-weight:600; color:#374151;">Sumber Referral</p>
                @if (data_get($visit, 'source'))
                    <p style="margin:8px 0 0; font-size:14px; color:#111827;">{{ data_get($visit, 'source') }}</p>
                @endif
                @if (data_get($visit, 'landing_page'))
                    <p style="margin:4px 0 0; font-size:13px; color:#6B7280;">{{ data_get($visit, 'landing_page') }}</p>
                @endif
            </div>
        @endif
    @endisset

</div>
@endsection