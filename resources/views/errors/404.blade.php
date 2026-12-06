@extends('errors.layout')

@section('title', 'Halaman tidak ditemukan')
@section('code', '404')
@section('icon', 'search-x')
@section('heading', 'Ups, halamannya tidak ada')
@section('message', 'Mungkin tautannya salah ketik atau halamannya sudah dipindahkan. Coba cari dari beranda.')

@section('actions')
    <a href="{{ url('/') }}" class="btn-dark-pill">Kembali ke beranda</a>
    @if (Route::has('site.search'))
        <a href="{{ route('site.search') }}" class="btn-outline-pill">Cari di website</a>
    @endif
@endsection
