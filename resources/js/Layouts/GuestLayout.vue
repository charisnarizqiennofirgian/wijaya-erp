<script setup>
</script>

<template>
    <div class="min-h-screen flex font-sans">

        <!-- Left Brand Panel (desktop only) -->
        <div class="hidden lg:flex lg:w-5/12 xl:w-2/5 flex-col justify-between p-10 bg-wap-green-dark relative overflow-hidden">
            <!-- Decorative circles -->
            <div class="absolute -top-16 -right-16 w-64 h-64 rounded-full bg-white/5 pointer-events-none"></div>
            <div class="absolute bottom-0 -left-20 w-72 h-72 rounded-full bg-white/5 pointer-events-none"></div>
            <div class="absolute top-1/2 right-8 w-32 h-32 rounded-full bg-white/[0.03] pointer-events-none"></div>

            <!-- Logo -->
            <div class="relative z-10">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-wap-green-mid flex items-center justify-center shadow-lg flex-shrink-0">
                        <i class="ti ti-leaf text-white text-xl"></i>
                    </div>
                    <div>
                        <div class="text-white font-bold text-lg leading-tight">Wijaya Agro</div>
                        <div class="text-white/40 text-[10px] uppercase tracking-widest">ERP System</div>
                    </div>
                </div>
            </div>

            <!-- Center Content -->
            <div class="relative z-10 space-y-5">
                <h2 class="text-white text-3xl font-bold leading-snug">
                    Kelola bisnis<br>lebih efisien
                </h2>
                <p class="text-white/55 text-sm leading-relaxed max-w-xs">
                    Sistem ERP terintegrasi untuk manajemen stok, penjualan, pembelian, dan keuangan PT Wijaya Agro Perkasa.
                </p>
                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <div class="flex items-center gap-2 text-white/60 text-xs bg-white/5 rounded-xl px-3 py-2">
                        <i class="ti ti-box text-sm text-wap-green-mid"></i>
                        Manajemen Stok
                    </div>
                    <div class="flex items-center gap-2 text-white/60 text-xs bg-white/5 rounded-xl px-3 py-2">
                        <i class="ti ti-chart-bar text-sm text-wap-green-mid"></i>
                        Laporan Real-time
                    </div>
                    <div class="flex items-center gap-2 text-white/60 text-xs bg-white/5 rounded-xl px-3 py-2">
                        <i class="ti ti-users text-sm text-wap-green-mid"></i>
                        Multi Pengguna
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="relative z-10 text-white/20 text-xs">
                © {{ new Date().getFullYear() }} PT Wijaya Agro Perkasa
            </div>
        </div>

        <!-- Right Form Panel -->
        <div class="flex-1 flex flex-col items-center justify-center bg-wap-silver p-6 min-h-screen">
            <div class="w-full max-w-md">

                <!-- Mobile Logo -->
                <div class="lg:hidden flex items-center justify-center gap-3 mb-8">
                    <div class="w-10 h-10 rounded-xl bg-wap-green-mid flex items-center justify-center shadow-md">
                        <i class="ti ti-leaf text-white text-xl"></i>
                    </div>
                    <div>
                        <div class="text-wap-green-dark font-bold text-base leading-tight">Wijaya Agro</div>
                        <div class="text-wap-text-muted text-[10px] uppercase tracking-widest">ERP System</div>
                    </div>
                </div>

                <!-- Form Card -->
                <div class="bg-white rounded-2xl shadow-xl border border-wap-silver-border/30 p-8">
                    <slot />
                </div>

                <!-- Copyright mobile -->
                <p class="lg:hidden text-center text-[10px] text-wap-text-muted mt-6">
                    © {{ new Date().getFullYear() }} PT Wijaya Agro Perkasa
                </p>
            </div>
        </div>

    </div>
</template>
