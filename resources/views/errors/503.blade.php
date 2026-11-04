@extends('errors.layout')

@section('code', '503')
@section('title', 'Sistem sedang dalam pemeliharaan')
@section('message', 'Kami sedang melakukan pemeliharaan sistem. Silakan kembali beberapa saat lagi.')
@section('actions')
    <button type="button" class="button" onclick="location.reload()">Coba lagi</button>
@endsection
