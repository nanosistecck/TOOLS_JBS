<script setup>
import { Link } from '@inertiajs/vue3';


</script>

<style scoped>
.card-mobile {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding: 16px;
}

.card-mobile a{
    text-decoration: none;
}

.tool-card {
    background: #ecececf1;
    border-radius: 8px;
    padding: 38px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    display: flex;
    flex-direction: column;
    justify-content: center;
    cursor: pointer;
    transition: 0.2s;

}

.gradient-border-top {
    position: relative;
}

.gradient-border-top::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 16px; /* mesma altura da sua borda */
    background: linear-gradient(to right, #007bff, #ff0000, #ff7b00);
    border-top-left-radius: inherit;
    border-top-right-radius: inherit;
}


.tool-card:hover {
    transform: scale(1.02);
}

.tool-title {
    font-size: 22px;
    font-weight: 700;
    color: #333;
}

.tool-subtitle {
    font-size: 14px;
    color: #666;
}



.add-card {
    background: #ecececf1;
    border-radius: 8px;
    padding: 38px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: 0.2s;
}

.add-card:hover {
    transform: scale(1.05);
}

.add-card svg {
    width: 42px;
    height: 42px;
    fill: #4a4a4a;
    transition: 0.2s;
}

.add-card:hover svg {
    fill: #000;
}
.add-card svg {
    stroke: #444; /* cinza escuro */
}

</style>

<template>
    <AppHead title="Inicio"/>

    <div class="indexpage">
        <LayoutIndexPages>

    

<iframe src="https://1drv.ms/x/c/2548dd78702efc87/IQQZsivvRlQiRIMGSS4FQhflAet0C95kp7AER7mJwaBhBLI" width="402" height="346" frameborder="0" scrolling="no"></iframe>
            

        </LayoutIndexPages>
    </div>
</template>
