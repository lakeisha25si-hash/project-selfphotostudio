@extends('errors.layout')

@section('title', 'Akses ditolak')
@section('code', '403')
@section('heading', 'Akses ditolak')
@section('message', $exception->getMessage() ?: 'Kamu tidak memiliki akses ke halaman ini.')
