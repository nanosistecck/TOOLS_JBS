<script setup>
import { computed, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { navIndexFor } from '@resources/plugins/NavRouterLink.js';

const RefUsernNavBar = ref(null);
const page = usePage();

const links = computed(() => navIndexFor(Boolean(page.props.auth?.user?.is_master)));

const RefUserModal = ref(null);
const ExecuteUserModal = () => {
  if (RefUserModal.value) {
    RefUserModal.value.ExecuteUserModal(); // Chama a função do filho
  }
};

const Active = (Nav) => { if (route().current(Nav.match ?? Nav.route)) return 'active'; }

</script>
<template>
<div class="NavBarMobileRoot">
  <ColorNav />
  <UserModal ref="RefUserModal" />
    <div class="NavBarMobile">
        <NavbarTop @chamarfuncao="ExecuteUserModal" />

        <div class="icon-bar">
          <Link v-for="Nav in links" :key="Nav.route" :href="route(Nav.route)" :class="Active(Nav)">
            <span class="material-symbols-outlined">{{ Nav.icon }}</span>
            <label>{{ Nav.title }}</label>
          </Link>
        </div>
    </div>
</div>
</template>
<style scoped>

</style>
