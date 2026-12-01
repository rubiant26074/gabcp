@extends('layouts.guest')

@section('title', 'Masuk Sistem')

@section('content')
<div
    class="sm:mx-auto sm:w-full sm:max-w-md"
    x-data="{
        email: @js(old('email', '')),
        password: '',
        fillDemo(role = 'admin') {
            this.email = role === 'manpower' ? 'staff@ga.test' : 'admin@ga.test';
            this.password = 'password';
        }
    }"
>
    <div class="text-center mb-6">
        <div class="mx-auto h-12 w-12 rounded-xl bg-blue-600 text-white flex items-center justify-center font-bold text-lg shadow-md">
            GA
        </div>
        <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">
            GA Manpower &amp; Task Monitoring
        </h1>
        <p class="mt-1.5 text-sm text-slate-600">
            Masuk untuk memantau tim General Affair dan progres tugas harian.
        </p>
    </div>

    <div class="bg-white py-8 px-6 shadow-sm ring-1 ring-slate-200 rounded-2xl sm:px-10">
        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-700">
                <p class="font-semibold mb-1">Gagal masuk:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1.5">
                    Alamat Email
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    autocomplete="email"
                    required
                    autofocus
                    x-model="email"
                    placeholder="admin@ga.test"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 mb-1.5">
                    Kata Sandi
                </label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="current-password"
                    required
                    x-model="password"
                    placeholder="••••••••"
                    class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                >
            </div>

            <div class="flex items-center justify-between">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input
                        type="checkbox"
                        name="remember"
                        value="1"
                        checked
                        class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                    >
                    <span class="text-xs text-slate-600">Tetap masuk (kecuali keluar)</span>
                </label>
            </div>

            <button
                type="submit"
                class="w-full flex justify-center items-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors cursor-pointer"
            >
                Masuk ke Dashboard
            </button>
        </form>

        {{-- Info Akun Demo --}}
        <div class="mt-6 pt-5 border-t border-slate-100 space-y-2.5">
            <p class="text-xs font-semibold text-slate-700">Akun Demo Pengujian</p>

            <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3 flex items-center justify-between gap-3">
                <div class="text-xs text-slate-600 space-y-0.5 min-w-0">
                    <p class="font-semibold text-slate-800">Admin / Supervisor</p>
                    <p class="truncate">Email: <code class="font-mono text-slate-900 bg-white px-1.5 py-0.5 rounded border border-slate-200">admin@ga.test</code></p>
                    <p>Password: <code class="font-mono text-slate-900 bg-white px-1.5 py-0.5 rounded border border-slate-200">password</code></p>
                </div>
                <button
                    type="button"
                    @click="fillDemo('admin')"
                    class="shrink-0 rounded-lg bg-white border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer"
                >
                    Isi Admin
                </button>
            </div>

            <div class="rounded-xl bg-teal-50/50 border border-teal-200/80 p-3 flex items-center justify-between gap-3">
                <div class="text-xs text-slate-600 space-y-0.5 min-w-0">
                    <p class="font-semibold text-teal-900">Staff Manpower (Portal Lapangan)</p>
                    <p class="truncate">Email: <code class="font-mono text-slate-900 bg-white px-1.5 py-0.5 rounded border border-teal-200">staff@ga.test</code></p>
                    <p>Password: <code class="font-mono text-slate-900 bg-white px-1.5 py-0.5 rounded border border-teal-200">password</code></p>
                </div>
                <button
                    type="button"
                    @click="fillDemo('manpower')"
                    class="shrink-0 rounded-lg bg-teal-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-teal-700 transition-colors cursor-pointer"
                >
                    Isi Staff
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
