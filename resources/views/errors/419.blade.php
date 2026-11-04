@extends('errors.layout')

@section('code', '419')
@section('title', 'Sesi Anda sudah berakhir')
@section('message', 'Halaman terlalu lama dibiarkan terbuka sehingga sesinya kedaluwarsa. Muat ulang halaman lalu coba lagi.')
@section('actions')
    <button type="button" class="button" onclick="location.reload()">Muat ulang halaman</button>
    <a href="{{ url('/') }}" class="button button--ghost">Kembali ke beranda</a>
@endsection
