<div class="fixed left-0 top-0 h-full w-64 bg-white shadow-2xl border-r border-gray-200 flex flex-col min-h-screen z-20 transform transition-transform duration-300" x-data="{ open: false }" :class="{ 'translate-x-full': !open }">
    <!-- Logo -->
    <div class="py-4 px-6 border-b border-gray-200">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 rounded bg-blue-600 flex items-center justify-center">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
            </div>
            <div>
                <h1 class="font-bold text-xl">Perpustakaan</h1>
                <p class="text-xs text-gray-500">Sekolah Cerdas</p>
            </div>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 py-2">
        <ul class="space-y-1">
            <!-- Books -->
            <li>
                <a href="/library/books" class="nav-link block px-4 py-3 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2v-6a2 2 0 00-2-2m0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m6 3a2 2 0 11-4 0 2 2 0 014 0m-.3-3H9a2 2 0 00-2-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2h2a2 2 0 002-2v-6a2 2 0 00-2-2"/>
                    </svg>
                    Buku
                </a>
            </li>
            
            <!-- Loans -->
            <li>
                <a href="/library/loans" class="nav-link block px-4 py-3 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.778a1 1 0 011.004.878l-5.928 3.635a1 1 0 01-.805 1.581l5.928 3.637a1 1 0 01-.806-1.58l-5.928-3.635a1 1 0 011.004-.878l4.553 2.778c.463.281.753.765.808 1.253z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.882 19h12.355a2 2 0 001.866-1.801L19.136 8a4.5 4.5 0 01-2.293 2.07H7.418a4.5 4.5 0 01-2.293-2.07L5.882 19z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 10h.5a1 1 0 011 1v3m0 0h.5a1 1 0 011 1v3m0 0H5.5v-6a1 1 0 011-1h3a1 1 0 011 1v6z"/>
                        <line x1="12" y1="15" x2="12.01" y2="15"/>
                    </svg>
                    Peminjaman
                </a>
            </li>
            
            <!-- Fines -->
            <li>
                <a href="/library/fines" class="nav-link block px-4 py-3 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2"/>
                    </svg>
                    Denda
                </a>
            </li>
            
            <!-- Budget -->
            <li>
                <a href="/library/budget" class="nav-link block px-4 py-3 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2"/>
                    </svg>
                    Anggaran
                </a>
            </li>
            
            <!-- Reports -->
            <li>
                <a href="/library/reports" class="nav-link block px-4 py-3 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 11l3 3l4-4m6 4a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l3 3l4-4"/>
                    </svg>
                    Laporan
                </a>
            </li>
        </ul>
    </nav>

    <!-- Footer -->
    <footer class="px-6 py-3 border-t border-gray-200 text-xs text-gray-500">
        <p class="text-center">Sekolah Cerdas Library System © 2026</p>
    </footer>
</div>