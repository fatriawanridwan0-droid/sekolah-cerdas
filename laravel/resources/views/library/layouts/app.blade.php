<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sekolah Cerdas - Library Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/alpinejs"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            darkMode: 'class',
            content: [
                {
                    primary: './storage/**/*.html',
                    secondary: './resources/**/*.html'
                }
           ],
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                },
            },
        }
    </script>
    <script>
        // Initialize TailwindCS
        document.documentElement.classList.remove('dark');
    </script>
    <style>
        :root {
            --bg: #f8f9fa;
            --fg: #212529;
            --muted: #6c757d;
            --accent: #3b82f6;
            --accent-hover: #2563eb;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --card: #ffffff;
            --border: #e5e7eb;
        }
        
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #1e293b;
                --fg: #f1f5f9;
                --muted: #94a3b8;
                --accent: #60a5fa;
                --accent-hover: #3b82f6;
                --success: #34d399;
                --warning: #fbbf24;
                --danger: f87171;
                --card: #334155;
                --border: #475569;
            }
        }
        
        * {
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg);
            color: var(--fg);
            min-height: 100vh;
        }
        
        .btn {
            transition: all 0.2s ease;
        }
        
        .btn:hover {
            transform: translateY(-1px);
        }
        
        .card {
            background-color: var(--card);
            border: 1px solid var(--border);
            border-radius: 8px;
        }
        
        .nav-link {
            position: relative;
        }
        
        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -4px;
            left: 0;
            width: 0;
            height: 2px;
            background-color: var(--accent);
            transition: width 0.3s ease;
        }
        
        .nav-link:hover::after {
            width: 100%;
        }
    </style>
</head>
<body class="bg-gray-50 antialiased">
    @yield('content')
</body>
</html>