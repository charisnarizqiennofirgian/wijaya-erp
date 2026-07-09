<script setup>
import { ref, computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const user = computed(() => page.props.auth.user);
const sidebarOpen = ref(false);

const navGroups = computed(() => {
    const groups = [
        {
            label: '🌟 Utama',
            items: [
                { name: 'Dashboard',     href: '/dashboard', emoji: '🏡' },
            ],
        },
        {
            label: '🗂️ Data Stok',
            items: [
                { name: 'Master Barang', href: '/barang',  emoji: '📦' },
                { name: 'Supplier',      href: '/kontak',  emoji: '👥' },
            ],
        },
        {
            label: '💼 Transaksi',
            items: [
                { name: 'Pembelian',     href: '/pembelian',   emoji: '🛒' },
                { name: 'Penjualan',     href: '/penjualan',   emoji: '🧾' },
                { name: 'Rekap Surat Jalan', href: '/rekap-surat-jalan', emoji: '🚚' },
                { name: 'Kasbon',        href: '/kasbon',      emoji: '💰' },
                { name: 'Pengeluaran',   href: '/pengeluaran', emoji: '💸' },
            ],
        },
        {
            label: '🔧 Lainnya',
            items: [
                { name: 'Catatan Kerja', href: '/catatan-kerja', emoji: '📝' },
            ],
        },
    ];

    if (user.value?.is_admin) {
        groups.push({
            label: '⚙️ Administrasi',
            items: [
                { name: 'Manajemen User', href: '/users', emoji: '👥' },
            ],
        });
    }

    return groups;
});

const bottomNav = [
    { name: 'Home',    href: '/dashboard', emoji: '🏠' },
    { name: 'Stok',    href: '/barang',    emoji: '📦' },
    { name: 'Laporan', href: '#',        emoji: '📊' },
    { name: 'Akun',    href: '/profile', emoji: '👤' },
];

// page.url adalah path saja (/barang), bukan full URL
const isActive = (href) => href !== '#' && page.url.split('?')[0] === href;
</script>

<template>
    <div class="min-h-screen bg-wap-silver font-sans">

        <!-- ===== SIDEBAR DESKTOP ===== -->
        <aside class="hidden lg:flex lg:flex-col lg:fixed lg:inset-y-0 lg:w-60 z-50 bg-wap-green-dark">

            <!-- Brand -->
            <div class="flex items-center gap-3 px-5 py-5 border-b border-white/10">
                <img src="/logo.jpeg" alt="Logo" class="w-12 h-12 rounded-xl object-cover flex-shrink-0" />
                <div>
                    <div class="text-white font-bold text-base tracking-wide leading-tight">Wijaya Agro Perkasa</div>
                    <div class="text-white/50 text-[10px] uppercase tracking-widest">ERP System</div>
                </div>
            </div>

            <!-- Nav Groups -->
            <nav class="flex-1 px-3 py-4 overflow-y-auto space-y-4">
                <div v-for="group in navGroups" :key="group.label">
                    <div class="px-2 mb-1.5 text-[10px] font-semibold text-white/30 select-none">
                        {{ group.label }}
                    </div>
                    <div class="space-y-0.5">
                        <Link
                            v-for="item in group.items"
                            :key="item.name"
                            :href="item.href"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-white/60 hover:bg-white/10 hover:text-white transition-all duration-200 group"
                            :class="{ '!bg-white/15 !text-white': isActive(item.href) }"
                        >
                            <div
                                class="w-8 h-8 rounded-xl flex items-center justify-center flex-shrink-0 text-base leading-none transition-all duration-200"
                                :class="isActive(item.href)
                                    ? 'bg-white/20 shadow-sm scale-105'
                                    : 'bg-white/5 group-hover:bg-white/10'"
                            >
                                {{ item.emoji }}
                            </div>
                            <span class="text-xs font-medium flex-1">{{ item.name }}</span>
                            <div v-if="isActive(item.href)" class="w-1.5 h-1.5 rounded-full bg-wap-green-mid"></div>
                        </Link>
                    </div>
                </div>
            </nav>

            <!-- User -->
            <div class="px-3 pb-4 pt-2 border-t border-white/10 space-y-1.5">
                <div class="flex items-center gap-3 px-3 py-2.5 rounded-xl bg-white/5">
                    <div class="w-8 h-8 rounded-lg bg-wap-green-mid flex items-center justify-center text-white text-xs font-bold flex-shrink-0">
                        {{ user?.name?.charAt(0).toUpperCase() }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="text-white/80 text-xs font-semibold truncate">{{ user?.name }}</div>
                        <div class="text-white/35 text-[10px]">{{ user?.is_admin ? '👑 Admin' : '👤 User' }}</div>
                    </div>
                </div>
                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-red-500/10 hover:bg-red-500/25 text-red-300 hover:text-red-200 transition-all duration-200 text-xs font-semibold"
                >
                    <i class="ti ti-logout text-sm"></i>
                    Keluar
                </Link>
            </div>
        </aside>

        <!-- ===== MAIN AREA ===== -->
        <div class="lg:pl-60 flex flex-col min-h-screen">

            <!-- Topbar Mobile -->
            <header class="lg:hidden bg-wap-green-dark px-4 py-3.5 flex items-center gap-3 sticky top-0 z-40 shadow-md">
                <img src="/logo.jpeg" alt="Logo" class="w-10 h-10 rounded-xl object-cover flex-shrink-0" />
                <div class="flex-1">
                    <div class="text-white text-base font-bold tracking-wide">Wijaya Agro Perkasa</div>
                    <div class="text-white/50 text-[10px] uppercase tracking-widest">ERP System</div>
                </div>
                <button
                    @click="sidebarOpen = true"
                    class="flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white/15 active:bg-white/25 text-white text-sm font-semibold transition-all"
                >
                    <span class="text-base leading-none">☰</span>
                    <span class="text-xs">Menu</span>
                </button>
            </header>

            <!-- Topbar Desktop -->
            <header class="hidden lg:flex bg-white border-b border-wap-silver-border/50 px-6 py-3.5 items-center justify-between sticky top-0 z-30 shadow-sm">
                <slot name="header">
                    <div>
                        <h1 class="text-sm font-bold text-wap-green-dark">Dashboard</h1>
                        <p class="text-[10px] text-wap-text-muted">Sistem ERP PT Wijaya Agro Perkasa</p>
                    </div>
                </slot>

                <div class="flex items-center gap-2">
                    <button class="w-9 h-9 rounded-xl bg-wap-silver hover:bg-wap-silver-border/40 flex items-center justify-center text-wap-text-muted transition-all duration-200">
                        <i class="ti ti-search text-base"></i>
                    </button>
                    <button class="relative w-9 h-9 rounded-xl bg-wap-silver hover:bg-wap-silver-border/40 flex items-center justify-center text-wap-text-muted transition-all duration-200">
                        <i class="ti ti-bell text-base"></i>
                        <span class="absolute top-2 right-2 w-1.5 h-1.5 bg-wap-green-mid rounded-full ring-1 ring-white"></span>
                    </button>

                    <div class="w-px h-6 bg-wap-silver-border/60 mx-1"></div>

                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-wap-green-light border border-wap-green-mid/30 flex items-center justify-center text-wap-green-dark text-xs font-bold flex-shrink-0">
                            {{ user?.name?.charAt(0).toUpperCase() }}
                        </div>
                        <div class="hidden xl:block">
                            <div class="text-xs font-semibold text-wap-text leading-tight">{{ user?.name }}</div>
                            <div class="text-[10px] text-wap-text-muted">{{ user?.is_admin ? '👑 Admin' : '👤 User' }}</div>
                        </div>
                    </div>

                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="flex items-center gap-1.5 px-3 py-2 rounded-xl bg-red-50 hover:bg-red-100 border border-red-200 text-red-600 hover:text-red-700 transition-all duration-200 text-xs font-semibold"
                    >
                        <i class="ti ti-logout text-sm"></i>
                        <span class="hidden xl:inline">Keluar</span>
                    </Link>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 p-4 pb-24 lg:pb-6 lg:p-6">
                <slot />
            </main>
        </div>

        <!-- ===== BOTTOM NAV MOBILE ===== -->
        <nav class="lg:hidden fixed bottom-0 left-0 right-0 bg-white border-t border-wap-silver-border/50 z-40 grid grid-cols-5 shadow-[0_-4px_20px_rgba(0,0,0,0.07)]">
            <Link
                v-for="item in bottomNav"
                :key="item.name"
                :href="item.href"
                class="flex flex-col items-center gap-0.5 py-2.5 text-wap-silver-dark transition-all duration-200"
                :class="{ '!text-wap-green': isActive(item.href) }"
            >
                <div
                    class="w-10 h-7 rounded-lg flex items-center justify-center text-lg leading-none transition-all duration-200"
                    :class="isActive(item.href) ? 'bg-wap-green-light scale-110' : ''"
                >
                    {{ item.emoji }}
                </div>
                <span class="text-[10px] font-medium">{{ item.name }}</span>
            </Link>

            <!-- Tombol buka sidebar -->
            <button
                @click="sidebarOpen = true"
                class="flex flex-col items-center gap-0.5 py-2.5 transition-all duration-200"
                :class="sidebarOpen ? 'text-wap-green' : 'text-wap-silver-dark'"
            >
                <div
                    class="w-10 h-7 rounded-lg flex items-center justify-center text-lg leading-none transition-all duration-200"
                    :class="sidebarOpen ? 'bg-wap-green-light scale-110' : ''"
                >
                    ☰
                </div>
                <span class="text-[10px] font-medium">Menu</span>
            </button>
        </nav>

        <!-- ===== MOBILE SIDEBAR OVERLAY ===== -->
        <Transition
            enter-active-class="transition-opacity duration-250 ease-out"
            enter-from-class="opacity-0"
            leave-active-class="transition-opacity duration-200 ease-in"
            leave-to-class="opacity-0"
        >
            <div v-if="sidebarOpen" class="lg:hidden fixed inset-0 z-50 flex">
                <!-- Backdrop -->
                <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="sidebarOpen = false"></div>

                <!-- Drawer -->
                <aside class="relative w-72 bg-wap-green-dark flex flex-col h-full shadow-2xl">
                    <!-- Brand -->
                    <div class="flex items-center justify-between px-5 py-5 border-b border-white/10">
                        <div class="flex items-center gap-3">
                            <img src="/logo.jpeg" alt="Logo" class="w-12 h-12 rounded-xl object-cover flex-shrink-0" />
                            <div>
                                <div class="text-white font-bold text-base">Wijaya Agro Perkasa</div>
                                <div class="text-white/50 text-[10px] uppercase tracking-widest">ERP System</div>
                            </div>
                        </div>
                        <button
                            @click="sidebarOpen = false"
                            class="flex items-center gap-1 px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white/80 text-xs font-semibold transition-all active:scale-95"
                        >
                            <span class="text-sm leading-none">✕</span>
                            <span>Tutup</span>
                        </button>
                    </div>

                    <!-- Nav Groups -->
                    <nav class="flex-1 px-3 py-4 overflow-y-auto space-y-4">
                        <div v-for="group in navGroups" :key="group.label">
                            <div class="px-2 mb-1.5 text-[10px] font-semibold text-white/30">
                                {{ group.label }}
                            </div>
                            <div class="space-y-0.5">
                                <Link
                                    v-for="item in group.items"
                                    :key="item.name"
                                    :href="item.href"
                                    @click="sidebarOpen = false"
                                    class="flex items-center gap-3 px-3 py-3 rounded-xl text-white/60 hover:bg-white/10 hover:text-white transition-all duration-200 group"
                                    :class="{ '!bg-white/15 !text-white': isActive(item.href) }"
                                >
                                    <div
                                        class="w-8 h-8 rounded-xl flex items-center justify-center flex-shrink-0 text-base leading-none"
                                        :class="isActive(item.href) ? 'bg-white/20 shadow-sm' : 'bg-white/5 group-hover:bg-white/10'"
                                    >
                                        {{ item.emoji }}
                                    </div>
                                    <span class="text-sm font-medium">{{ item.name }}</span>
                                </Link>
                            </div>
                        </div>
                    </nav>

                    <!-- User -->
                    <div class="px-3 pb-8 pt-2 border-t border-white/10 space-y-1.5">
                        <div class="flex items-center gap-3 px-3 py-3 rounded-xl bg-white/5">
                            <div class="w-9 h-9 rounded-lg bg-wap-green-mid flex items-center justify-center text-white text-sm font-bold flex-shrink-0">
                                {{ user?.name?.charAt(0).toUpperCase() }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-white/80 text-sm font-semibold truncate">{{ user?.name }}</div>
                                <div class="text-white/35 text-xs">{{ user?.is_admin ? '👑 Admin' : '👤 User' }}</div>
                            </div>
                        </div>
                        <Link
                            :href="route('logout')"
                            method="post"
                            as="button"
                            class="w-full flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl bg-red-500/10 hover:bg-red-500/25 text-red-300 hover:text-red-200 transition-all duration-200 text-sm font-semibold"
                        >
                            <i class="ti ti-logout"></i>
                            Keluar
                        </Link>
                    </div>
                </aside>
            </div>
        </Transition>

    </div>
</template>
