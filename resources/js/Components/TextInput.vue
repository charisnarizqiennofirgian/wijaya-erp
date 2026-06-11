<script setup>
import { onMounted, ref } from 'vue';

const model = defineModel({ type: String, required: true });
const input = ref(null);

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <input
        class="rounded-xl border border-wap-silver-border bg-white px-4 py-2.5 text-sm text-wap-text placeholder-wap-silver-dark/40 shadow-sm transition-all duration-200 focus:border-wap-green-mid focus:ring-2 focus:ring-wap-green-mid/20 focus:outline-none"
        v-model="model"
        ref="input"
    />
</template>
