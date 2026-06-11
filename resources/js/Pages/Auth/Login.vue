<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: { type: Boolean },
    status: { type: String },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Masuk" />

        <!-- Heading -->
        <div class="mb-7">
            <h1 class="text-xl font-bold text-wap-text">Selamat Datang</h1>
            <p class="text-sm text-wap-text-muted mt-1">Masuk ke akun Anda untuk melanjutkan</p>
        </div>

        <!-- Status -->
        <div v-if="status" class="mb-5 p-3.5 rounded-xl bg-wap-green-light border border-wap-green-mid/30 text-sm font-medium text-wap-green flex items-center gap-2">
            <i class="ti ti-circle-check text-wap-green-mid text-base flex-shrink-0"></i>
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-5">
            <!-- Email -->
            <div>
                <InputLabel for="email" value="Email" />
                <TextInput
                    id="email"
                    type="email"
                    class="mt-1.5 block w-full"
                    v-model="form.email"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="nama@email.com"
                />
                <InputError class="mt-1.5" :message="form.errors.email" />
            </div>

            <!-- Password -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <InputLabel for="password" value="Password" />
                    <Link
                        v-if="canResetPassword"
                        :href="route('password.request')"
                        class="text-xs font-medium text-wap-green hover:text-wap-green-dark transition-colors"
                    >
                        Lupa password?
                    </Link>
                </div>
                <TextInput
                    id="password"
                    type="password"
                    class="block w-full"
                    v-model="form.password"
                    required
                    autocomplete="current-password"
                    placeholder="••••••••"
                />
                <InputError class="mt-1.5" :message="form.errors.password" />
            </div>

            <!-- Remember Me -->
            <div class="flex items-center gap-2.5">
                <Checkbox name="remember" v-model:checked="form.remember" id="remember" />
                <label for="remember" class="text-sm text-wap-text-muted cursor-pointer select-none">
                    Ingat saya
                </label>
            </div>

            <!-- Submit -->
            <PrimaryButton
                class="w-full"
                :class="{ 'opacity-60 cursor-not-allowed': form.processing }"
                :disabled="form.processing"
            >
                <i v-if="!form.processing" class="ti ti-login text-base"></i>
                <i v-else class="ti ti-loader-2 text-base animate-spin"></i>
                {{ form.processing ? 'Memproses...' : 'Masuk ke Sistem' }}
            </PrimaryButton>
        </form>
    </GuestLayout>
</template>
