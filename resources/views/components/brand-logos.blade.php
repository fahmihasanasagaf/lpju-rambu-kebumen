{{--
    Logo Kabupaten Kebumen dan Disperkimhub berdampingan, dipakai di landing dan login.
    <x-brand-logos nav />   ukuran kecil untuk navbar landing
--}}
@props(['nav' => false])

<span class="auth-brand__logos">
    <span @class(['auth-brand__mark', 'auth-brand__mark--nav' => $nav])><img src="{{ asset('images/logo-kabupaten-kebumen.png') }}" alt="Logo Kabupaten Kebumen"></span>
    <span @class(['auth-brand__mark', 'auth-brand__mark--nav' => $nav])><img src="{{ asset('images/logo-dishub.png') }}" alt="Logo Disperkimhub Kebumen"></span>
</span>
