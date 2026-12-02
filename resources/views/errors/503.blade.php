<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">

    <title>503 - Service Unavailable</title>
    <link rel="icon" type="image/png" href="https://cloud.asianbay.co.id/index.php/s/CHRczpYqozMHjoD/download">

    {{-- Tailwind --}}
    @include('components.theme-init')
    @vite('resources/css/app.css')
</head>

<body class="bg-slate-950 text-gray-100">

    {{-- APP CONTAINER --}}
    <div class="min-h-screen bg-slate-900 flex flex-col
        mx-auto w-full
        max-w-md md:max-w-full
        px-4 md:px-0">

        {{-- Header --}}
        <header class="px-6 py-4 border-b border-slate-800">
            <div class="flex items-center space-x-3">
                <img src="https://cloud.asianbay.co.id/index.php/s/fMMRXmq5cdkApNc/download"
                    class="w-15 h-15 select-none pointer-events-none" draggable="false" alt="icon">
                <div>
                    <h2 class="text-sm font-medium text-ink">BD Departments</h2>
                    <p class="text-xs text-slate-400 font-medium">Ticketing</p>
                </div>
            </div>
        </header>

        {{-- Main Content --}}
        <main class="flex-1 flex items-center justify-center px-6 py-12">
            <div class="text-center space-y-6 w-full max-w-md mx-auto">

                {{-- Status code --}}
                <p class="font-mono tabular-nums text-7xl md:text-8xl leading-none text-ink" aria-hidden="true">503</p>

                {{-- Error Message --}}
                <div class="space-y-3 pt-6">
                    <h1 class="text-2xl font-medium text-ink">Sedang Dalam Perbaikan</h1>
                    <p class="text-slate-400 text-sm leading-relaxed max-w-sm mx-auto">
                        Pembuat sedang lembur memperbaiki sistem :(
                    </p>
                </div>

                {{-- Info Card --}}
                <div class="bg-slate-800/50 border border-slate-700 rounded-[10px] p-5 text-left space-y-3">
                    <div class="flex items-center space-x-2 text-blue-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <h3 class="font-medium">Sementara menunggu</h3>
                    </div>
                    <ul class="space-y-2 text-sm text-slate-400">
                        <li class="flex items-start space-x-2">
                            <svg class="w-4 h-4 text-blue-500 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            <span>Sistem akan kembali normal sebentar lagi</span>
                        </li>
                        <li class="flex items-start space-x-2">
                            <svg class="w-4 h-4 text-blue-500 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            <span>Silakan coba muat ulang halaman beberapa menit lagi</span>
                        </li>
                        <li class="flex items-start space-x-2">
                            <svg class="w-4 h-4 text-blue-500 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            <span>Kirimkan kopi biar programmernya semangat ☕</span>
                        </li>
                    </ul>
                </div>

                {{-- Action Button --}}
                <div class="space-y-3 pt-4">
                    <button onclick="location.reload()" class="block w-full py-3.5 font-medium rounded-[10px] transition-colors duration-300 bg-accent hover:bg-accent-2 text-accent-ink">
                        <div class="flex items-center justify-center space-x-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            <span>Coba Lagi</span>
                        </div>
                    </button>
                </div>

            </div>
        </main>

        {{-- Footer --}}
        <footer class="px-6 py-4 border-t border-slate-800 text-center">
            <p class="text-xs text-slate-500">&copy; 2025 BD SerTix, Developed by Edwin Sirait</p>
        </footer>

    </div>

</body>
</html>
