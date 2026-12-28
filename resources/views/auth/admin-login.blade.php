<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-950">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Sign In - Grab A Hand</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="min-h-full flex items-center justify-center bg-slate-950 text-slate-100 antialiased px-4 py-12">
    <div class="w-full max-w-sm">
        <div class="flex items-center justify-center space-x-3 mb-8">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-sky-400 to-indigo-500 flex items-center justify-center font-bold text-slate-950 shadow-lg shadow-indigo-500/30">GH</div>
            <div>
                <span class="block text-lg font-bold tracking-tight text-white">Grab A Hand</span>
                <span class="block text-[11px] font-semibold uppercase tracking-wider text-sky-400">Administration</span>
            </div>
        </div>

        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-7 shadow-2xl">
            <h1 class="text-xl font-bold text-white">Admin Sign In</h1>
            <p class="text-sm text-slate-400 mt-1 mb-6">For Grab A Hand platform administrators only.</p>

            @if ($errors->any())
                <div data-error-summary class="mb-5 p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-400 text-sm">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login.post') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-sm font-medium text-slate-300 mb-2">Email Address</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                        class="w-full px-4 py-3 rounded-xl bg-slate-950 border border-slate-700 text-white focus:outline-none focus:ring-2 focus:ring-sky-400 focus:border-transparent transition">
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-slate-300 mb-2">Password</label>
                    <input type="password" id="password" name="password" required autocomplete="current-password"
                        class="w-full px-4 py-3 rounded-xl bg-slate-950 border border-slate-700 text-white focus:outline-none focus:ring-2 focus:ring-sky-400 focus:border-transparent transition">
                </div>
                <label class="flex items-center space-x-2 text-sm text-slate-400 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded bg-slate-950 border-slate-700 text-sky-500 focus:ring-sky-400">
                    <span>Remember me</span>
                </label>
                <button type="submit" class="w-full py-3 px-4 bg-gradient-to-r from-sky-400 to-indigo-500 hover:brightness-110 text-slate-950 font-bold rounded-xl shadow-lg shadow-indigo-500/20 transition">
                    Sign In
                </button>
            </form>
        </div>

        <p class="mt-6 text-center text-xs text-slate-500">&copy; {{ date('Y') }} Grab A Hand</p>
    </div>
    <x-clear-errors-on-input />
</body>
</html>
