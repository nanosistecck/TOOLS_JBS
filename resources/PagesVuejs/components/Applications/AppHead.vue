<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';

const props = defineProps(['title', 'description', 'keywords', 'imageSrc', 'facebook', 'twitter']);
const page = usePage();
const site = computed(() => page.props.site || {});
const fullTitle = computed(() => props.title || site.value.name || 'Tools Forms');
const fullDescription = computed(() => props.description || site.value.description || 'Formulários, modelos Word e documentos para serviços administrativos.');
const fullUrl = computed(() => {
  const base = site.value.url || window.location.origin;
  return new URL(page.url.split(/[?#]/)[0], base + '/').href;
});
const fullImageUrl = computed(() => props.imageSrc || new URL('/icons/tools-forms-512.png', site.value.url || window.location.origin).href);
</script>

<template>
  <Head :title="fullTitle">
    <link head-key="canonical" rel="canonical" :href="fullUrl">
    <meta head-key="description" name="description" :content="fullDescription">
    <meta v-if="keywords" head-key="keywords" name="keywords" :content="keywords">
    <meta head-key="author" name="author" content="Nanosistecck">
    <meta head-key="og:title" property="og:title" :content="fullTitle">
    <meta head-key="og:description" property="og:description" :content="fullDescription">
    <meta head-key="og:image" property="og:image" :content="fullImageUrl">
    <meta head-key="og:url" property="og:url" :content="fullUrl">
    <meta head-key="og:site_name" property="og:site_name" content="Tools Forms">
    <meta head-key="og:type" property="og:type" content="website">
    <meta head-key="twitter:card" name="twitter:card" content="summary">
    <meta head-key="twitter:title" name="twitter:title" :content="fullTitle">
    <meta head-key="twitter:description" name="twitter:description" :content="fullDescription">
    <meta head-key="twitter:image" name="twitter:image" :content="fullImageUrl">
    <slot />
  </Head>
</template>
