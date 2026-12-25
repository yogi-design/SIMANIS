<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SIMANIS - Pusat Kendali Produksi Maklon')</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Anti-flicker Theme Initialization (Dark / Light / Kansei / System) -->
    <script>
        (function() {
            const savedTheme = localStorage.getItem('simanis_theme') || 'system';
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            
            document.documentElement.classList.remove('dark', 'light', 'theme-kansei');
            
            if (savedTheme === 'kansei') {
                document.documentElement.classList.add('light', 'theme-kansei');
                document.documentElement.setAttribute('data-theme', 'kansei');
            } else if (savedTheme === 'dark' || (savedTheme === 'system' && prefersDark)) {
                document.documentElement.classList.add('dark');
                document.documentElement.setAttribute('data-theme', 'dark');
            } else {
                document.documentElement.classList.add('light');
                document.documentElement.setAttribute('data-theme', 'light');
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] {
            display: none !important;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }
        .bg-grid-subtle {
            background-size: 40px 40px;
            background-image: 
                linear-gradient(to right, rgba(20, 184, 166, 0.025) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(20, 184, 166, 0.025) 1px, transparent 1px);
        }
    </style>
</head>
<body class="h-full bg-[#070D1A] text-slate-100 selection:bg-teal-500 selection:text-white antialiased transition-colors duration-200">

    <!-- Root Alpine Layout Container -->
    <div 
        x-data="{ 
            sidebarCollapsed: localStorage.getItem('simanis_sidebar_collapsed') === 'true',
            mobileSidebarOpen: false,
            toggleSidebar() {
                this.sidebarCollapsed = !this.sidebarCollapsed;
                localStorage.setItem('simanis_sidebar_collapsed', this.sidebarCollapsed);
            }
        }"
        class="min-h-screen flex flex-col relative"
    >
        <!-- Background Industrial Grid Pattern -->
        <div class="print:hidden fixed inset-0 bg-grid-subtle pointer-events-none z-0"></div>

        <!-- Mobile Drawer Backdrop -->
        <div 
            x-show="mobileSidebarOpen" 
            @click="mobileSidebarOpen = false" 
            x-transition.opacity.duration.300ms 
            class="fixed inset-0 z-30 bg-black/75 backdrop-blur-sm lg:hidden"
            style="display: none;"
        ></div>

        <!-- SIDEBAR -->
        @include('layouts.partials.sidebar')

        <!-- MAIN LAYOUT WRAPPER (Dynamic Left Margin based on Collapse state) -->
        <div 
            :class="{
                'lg:pl-68': !sidebarCollapsed,
                'lg:pl-20': sidebarCollapsed
            }"
            class="print:pl-0 flex-1 flex flex-col transition-all duration-300 ease-in-out relative z-10"
        >
            <!-- TOPBAR -->
            @include('layouts.partials.topbar')

            <!-- PAGE CONTENT AREA -->
            <main class="flex-1 p-4 sm:p-6 lg:p-8 print:p-0">
                @yield('content')
            </main>

            <!-- FOOTER -->
            @include('layouts.partials.footer')
        </div>
    </div>

</body>
</html>
