<script setup>
import AdminLayout from '../../Layouts/AdminLayout.vue';
import ServiceCard from '../../Components/admin/ServiceCard.vue';

defineProps({ services: Array });
</script>

<template>
    <AdminLayout title="Services & Keys">
        <p class="subtle">Accounts and keys of outside services. They are stored encrypted, and a saved key is never shown again.</p>
        <ServiceCard v-for="service in services" :key="service.code" :service="service" />
    </AdminLayout>
</template>
