
<script setup>
</script>

<template>
    <div class="guest-layout">
        <slot />
    </div>
</template>

<style>
html,
body,
#app {
    min-height: 100%;
    margin: 0;
}

.guest-layout {
    min-height: 100vh;
    min-height: 100dvh;
    width: 100%;
    margin: 0;
    padding: 0;
    background: #10131d;
}
</style>
