@extends('errors.layout')

@section('title', 'Sesi berakhir')
@section('code', '419')
@section('icon', 'hourglass')
@section('heading', 'Sesi Anda sudah berakhir')
@section('message', 'Halaman terlalu lama dibiarkan terbuka. Muat ulang halaman, lalu coba kirim sekali lagi.')

@section('actions')
    <button type="button" onclick="location.reload()" class="btn-dark-pill">Muat ulang</button>
    <a href="{{ url('/') }}" class="btn-outline-pill">Kembali ke beranda</a>
@endsection
