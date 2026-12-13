@extends('layouts.admin')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')
    <x-card>
        <h2 class="text-sub font-bold">Selamat datang, {{ auth()->user()->name }}</h2>
        <p class="mt-2 text-sm text-ink-soft">
            Layout admin dan perlindungan akses sudah aktif. Ringkasan reservasi, pendapatan, dan grafik dibuat di Tahap 5.
        </p>
    </x-card>
@endsection
