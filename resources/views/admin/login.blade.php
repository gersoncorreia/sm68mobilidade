<!DOCTYPE html>
<html lang="pt-BR" class="h-full bg-slate-950 text-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SM68 Mobilidade | Login Administrativo</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css'])
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="min-h-full bg-slate-950 text-slate-100 antialiased selection:bg-emerald-500 selection:text-slate-950">
    <div class="relative min-h-screen flex items-center justify-center px-4 py-12 overflow-hidden">
        <!-- Ambient glow -->
        <div class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute -top-40 left-1/2 -translate-x-1/2 w-[36rem] h-[36rem] rounded-full bg-emerald-500/10 blur-3xl"></div>
            <div class="absolute -bottom-40 right-1/4 w-[28rem] h-[28rem] rounded-full bg-emerald-600/5 blur-3xl"></div>
        </div>

        <div class="relative w-full max-w-md">
            <!-- Brand Header -->
            <div class="flex flex-col items-center text-center mb-8">
                <div class="mb-5 p-3 rounded-2xl bg-slate-900/90 border border-slate-800 shadow-2xl shadow-emerald-950/30">
                    <img
                        src="/images/landing/logo-cliente.png"
                        alt="SM68 Mobilidade"
                        class="h-14 w-auto object-contain"
                    >
                </div>
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold tracking-wide uppercase bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 mb-3">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    Acesso Restrito
                </span>
                <h1 class="text-2xl font-extrabold tracking-tight text-white">
                    Painel Administrativo
                </h1>
                <p class="text-sm text-slate-400 mt-1">
                    Central Operacional • Rio Branco - AC
                </p>
            </div>

            <!-- Login Card -->
            <div class="rounded-2xl bg-slate-900/80 border border-slate-800/80 backdrop-blur-xl p-7 shadow-2xl shadow-black/50">
                @if ($errors->any())
                    <div class="mb-5 rounded-xl bg-red-500/10 border border-red-500/30 px-4 py-3 text-sm text-red-300">
                        <p class="font-semibold text-red-200 mb-0.5">Não foi possível entrar</p>
                        <p>{{ $errors->first() }}</p>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.login.submit') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">
                            E-mail Administrativo
                        </label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="email"
                            placeholder="admin@sm68mobilidade.com.br"
                            class="w-full rounded-xl bg-slate-950/80 border border-slate-800 px-4 py-3 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition"
                        >
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">
                            Senha
                        </label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••"
                            class="w-full rounded-xl bg-slate-950/80 border border-slate-800 px-4 py-3 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition"
                        >
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <label class="inline-flex items-center gap-2.5 cursor-pointer select-none text-sm text-slate-400 hover:text-slate-200 transition">
                            <input
                                type="checkbox"
                                name="remember"
                                value="1"
                                {{ old('remember') ? 'checked' : '' }}
                                class="h-4 w-4 rounded border-slate-700 bg-slate-950 text-emerald-500 focus:ring-emerald-500/30 focus:ring-offset-0"
                            >
                            <span>Manter conectado</span>
                        </label>
                    </div>

                    <button
                        type="submit"
                        class="w-full rounded-xl bg-emerald-500 hover:bg-emerald-400 active:bg-emerald-600 text-slate-950 font-bold text-sm py-3.5 px-4 shadow-lg shadow-emerald-500/20 transition cursor-pointer"
                    >
                        Entrar no Painel
                    </button>
                </form>
            </div>

            <!-- Footer Link -->
            <div class="mt-6 text-center">
                <a
                    href="{{ route('landing') }}"
                    class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-400 hover:text-emerald-400 transition"
                >
                    &larr; Voltar para a página inicial
                </a>
            </div>
        </div>
    </div>
</body>
</html>
