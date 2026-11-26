<script setup lang="ts">
// Общий layout приложения: v-app, шапка и контейнер контента.
// Слот `append` — кнопки в правой части шапки, `default` — содержимое страницы.
defineProps<{
  title: string
}>()
</script>

<template>
  <v-app>
    <v-app-bar color="primary">
      <v-app-bar-title>{{ title }}</v-app-bar-title>
      <template #append>
        <slot name="append" />
      </template>
    </v-app-bar>
    <v-main>
      <slot />
    </v-main>
  </v-app>
</template>
