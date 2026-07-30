<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Login | Perpustakaan Anak</title>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;600;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <!-- Tailwind -->
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <script>
      tailwind.config = {
        theme: {
          extend: {
            colors: {
                primary: "#002045",
                secondary: "#775a19",
                mint: "#E0F2F1",
                "soft-yellow": "#FFFDE7",
                "sky-blue": "#E3F2FD",
                "candy-pink": "#FCE4EC"
            },
            fontFamily: {
                kids: ["Quicksand", "sans-serif"]
            }
          }
        }
      }
    </script>
    <style>
        body { font-family: 'Quicksand', sans-serif; background-color: #f9f9ff; }
        .soft-shadow { box-shadow: 0 10px 30px -10px rgba(0, 32, 69, 0.1); }
        .floating-anim { animation: floating 3s ease-in-out infinite; }
        @keyframes floating {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center relative overflow-hidden bg-sky-blue/30">
    <!-- Background Decor -->
    <div class="absolute inset-0 z-0">
        <div class="absolute top-10 left-10 w-32 h-32 bg-candy-pink/60 rounded-full blur-3xl"></div>
        <div class="absolute bottom-10 right-10 w-64 h-64 bg-soft-yellow/60 rounded-full blur-3xl"></div>
        <div class="absolute top-1/2 left-1/4 w-48 h-48 bg-mint/60 rounded-full blur-3xl"></div>
    </div>

    <div class="w-full max-w-md relative z-10 p-6">
        <div class="text-center mb-8 flex flex-col items-center gap-2 group cursor-pointer">
            
            <h1 class="font-kids font-bold text-2xl text-primary mt-2">Perpustakaan Anak</h1>
        </div>

        <div class="bg-white/80 backdrop-blur-md shadow-2xl rounded-[32px] p-8 border border-white">
            <h2 class="text-2xl font-bold text-center text-primary mb-2">Selamat Datang!</h2>
            <p class="text-center text-gray-500 text-sm mb-8">Masuk untuk memulai petualangan membaca</p>
            
            <form method="POST" action="{{ route('login') }}" class="space-y-5">
                @csrf
                
                <div>
                    <label class="block text-primary text-sm font-bold mb-2 ml-2" for="username">
                        Username / Email
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <span class="material-symbols-outlined text-gray-400 text-sm">person</span>
                        </div>
                        <input class="w-full pl-12 pr-4 py-3 rounded-full bg-white text-primary border border-gray-200 focus:border-transparent focus:ring-4 focus:ring-sky-blue/50 outline-none transition-all @error('username') border-red-500 @enderror" 
                               id="username" 
                               type="text" 
                               name="username" 
                               value="{{ old('username') }}"
                               placeholder="Masukkan Username atau Email" 
                               required autofocus>
                    </div>
                    @error('username')
                        <p class="text-red-500 text-xs italic mt-2 ml-2">{{ $message }}</p>
                    @enderror
                </div>
                
                <div>
                    <label class="block text-primary text-sm font-bold mb-2 ml-2" for="password">
                        Kata Sandi
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <span class="material-symbols-outlined text-gray-400 text-sm">lock</span>
                        </div>
                        <input class="w-full pl-12 pr-4 py-3 rounded-full bg-white text-primary border border-gray-200 focus:border-transparent focus:ring-4 focus:ring-sky-blue/50 outline-none transition-all @error('password') border-red-500 @enderror" 
                               id="password" 
                               type="password" 
                               name="password" 
                               placeholder="********" 
                               required>
                    </div>
                    @error('password')
                        <p class="text-red-500 text-xs italic mt-2 ml-2">{{ $message }}</p>
                    @enderror
                </div>
                
                <div class="pt-4">
                    <button class="w-full bg-primary text-white font-bold py-3.5 px-4 rounded-full shadow-lg shadow-primary/20 hover:-translate-y-1 hover:shadow-xl transition-all active:scale-95" type="submit">
                        Mulai Jelajah!
                    </button>
                </div>
            </form>
            
            <p class="text-center text-gray-500 text-sm mt-8">
                Belum punya tiket masuk? 
                <a class="font-bold text-secondary hover:text-primary transition-colors" href="{{ route('register') }}">
                    Daftar di sini
                </a>
            </p>
        </div>

        
    </div>
</body>
</html>
