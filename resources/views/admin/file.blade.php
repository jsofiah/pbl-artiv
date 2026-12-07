@extends('layouts.admin')

@section('title', 'File')

@section('content')
    <h1 class="text-xl sm:text-2xl font-semibold text-gray-900 mb-6 break-words">
        Halo, {{ auth()->user()->full_name }}! 👋
    </h1>
@endsection