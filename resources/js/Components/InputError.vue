<script setup>
defineProps({ message: { type: String } });
</script>

<template>
    <p v-if="message" class="text-xs text-red-500 flex items-center gap-1">
        <i class="ti ti-alert-circle text-sm flex-shrink-0"></i>
        {{ message }}
    </p>
</template>
