<template>
<CapaAbertura type="time"/>
<Loading />
<NavBarMobile class="d-lg-none" />
<NavBarDesktop class="d-none d-lg-block" />
    <main class="layoutPage">
        <div class="container-xl">
            <slot />
        </div>
    </main>
</template>

<style lang="css" scoped>
.layoutPage{
    margin-top: 60px;
    display: flex;
    flex-direction: column;
    gap: 25px;
    margin-bottom: 70px;
}
</style>
