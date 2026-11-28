<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'EmoLearn — Multitask IndoBERT-CNN & Explainable AI' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col">
    <!-- Top Header Navigation -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="{{ url('/') }}" class="flex items-center gap-2 font-bold text-lg text-indigo-700">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-indigo-600 text-white text-sm font-extrabold">EL</span>
                    <span>EmoLearn <span class="text-xs font-medium bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded border border-indigo-200">Multitask IndoBERT-CNN + XAI</span></span>
                </a>
                @auth
                    <nav class="hidden md:flex items-center gap-4 ml-6 text-sm font-medium">
                        @if(auth()->user()->role === 'murid')
                            <a href="{{ route('murid.dashboard') }}" class="text-slate-700 hover:text-indigo-600">Refleksi Saya</a>
                        @endif
                        @if(in_array(auth()->user()->role, ['guru', 'admin']))
                            <a href="{{ route('guru.dashboard') }}" class="text-slate-700 hover:text-indigo-600">Dashboard Analitik & XAI</a>
                            <a href="{{ route('guru.import.form') }}" class="text-slate-700 hover:text-indigo-600">Impor CSV Google Forms</a>
                        @endif
                        @if(auth()->user()->role === 'admin')
                            <a href="{{ route('admin.dashboard') }}" class="text-slate-700 hover:text-indigo-600">Panel Admin & Model MTL</a>
                        @endif
                    </nav>
                @endauth
            </div>

            @auth
                <div class="flex items-center gap-3">
                    <!-- Quick Demo Switcher untuk kemudahan pengujian Tesis -->
                    <div class="hidden sm:flex items-center gap-1 bg-slate-100 px-2 py-1 rounded-lg text-xs">
                        <span class="text-slate-500 mr-1">Demo Role:</span>
                        <form action="{{ route('login.demo') }}" method="POST" class="inline">
                            @csrf
                            <input type="hidden" name="email" value="murid1@emolearn.id">
                            <button type="submit" class="px-2 py-0.5 rounded {{ auth()->user()->role === 'murid' ? 'bg-indigo-600 text-white font-semibold' : 'text-slate-600 hover:bg-slate-200' }}">Murid</button>
                        </form>
                        <form action="{{ route('login.demo') }}" method="POST" class="inline">
                            @csrf
                            <input type="hidden" name="email" value="guru@emolearn.id">
                            <button type="submit" class="px-2 py-0.5 rounded {{ auth()->user()->role === 'guru' ? 'bg-indigo-600 text-white font-semibold' : 'text-slate-600 hover:bg-slate-200' }}">Guru</button>
                        </form>
                        <form action="{{ route('login.demo') }}" method="POST" class="inline">
                            @csrf
                            <input type="hidden" name="email" value="admin@emolearn.id">
                            <button type="submit" class="px-2 py-0.5 rounded {{ auth()->user()->role === 'admin' ? 'bg-indigo-600 text-white font-semibold' : 'text-slate-600 hover:bg-slate-200' }}">Admin</button>
                        </form>
                    </div>

                    <div class="text-right text-xs">
                        <div class="font-semibold text-slate-800">{{ auth()->user()->name }}</div>
                        <div class="text-slate-500 uppercase">{{ auth()->user()->role }}</div>
                    </div>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="text-xs px-3 py-1.5 rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-100">
                            Keluar
                        </button>
                    </form>
                </div>
            @endauth
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @if(session('status'))
            <div class="mb-6 rounded-lg bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800 flex items-center justify-between">
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 rounded-lg bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800">
                <div class="font-semibold mb-1">Periksa kembali isian berikut:</div>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="bg-white border-t border-slate-200 py-4 mt-10 text-center text-xs text-slate-500">
        Purwarupa Tesis S2 FTII UNISBANK Semarang (2026) — <strong>Pengembangan Multitask IndoBERT-CNN Berbasis Explainable AI untuk Analisis Sentimen dan Deteksi Emosi Siswa pada Interaksi Pembelajaran Digital</strong>
    </footer>
</body>
</html>

