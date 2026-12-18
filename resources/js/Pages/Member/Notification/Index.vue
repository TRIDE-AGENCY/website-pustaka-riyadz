<template>
    <Head><title>Notifikasi - {{ setting.site_title }}</title></Head>
    <div class="d-flex flex-column gap-6">
        <div>
            <ol class="breadcrumb text-muted fs-6 fw-semibold mb-3">
                <li class="breadcrumb-item pe-3">
                    <Link href="/member/dashboard" class="btn-link-myprimary fw-bolder pe-3">Dashboard</Link>
                </li>
                <li class="breadcrumb-item text-muted">Notifikasi</li>
            </ol>
            <h1 class="fw-bolder text-dark mb-0">Notifikasi Saya</h1>
        </div>
        <div class="card rounded-4 border border-gray-300 overflow-hidden">
            <div v-if="notifications.data.length === 0" class="text-center py-10 px-6">
                <img src="/assets/media/illustrations/empty.png" alt="Tidak ada notifikasi"
                    class="mh-225px img-fluid mb-10">
                <h2 class="text-dark mb-3 fw-bolder">Notifikasi Belum Ada</h2>
                <p class="text-gray-600 fs-4 mb-0">Belum ada notifikasi untuk Anda.</p>
            </div>
            <Link v-for="notification in notifications.data" :key="notification.id"
                :href="`/member/notifications/${notification.id}/open`"
                method="put"
                as="button"
                class="notification-item d-block w-100 p-6 text-start border-0 border-bottom border-gray-300"
                :class="notification.read_at ? 'notification-read' : 'notification-unread'">
                <div>
                    <h3 class="fw-bolder text-dark fs-5 mb-1">{{ notification.title }}</h3>
                    <p class="text-gray-600 mb-1">{{ notification.message }}</p>
                    <span class="text-gray-500 fs-8">{{ notification.created_at }}</span>
                </div>
            </Link>
            <Pagination v-if="notifications.data.length" :links="notifications.links" align="end" class="py-5 px-6" />
        </div>
    </div>
</template>

<script>
import { Head, Link } from '@inertiajs/vue3';
import LayoutMember from '../../../Layouts/Member.vue';
import Pagination from '../../../Components/Pagination.vue';
export default {
    layout: LayoutMember,
    components: { Head, Link, Pagination },
    props: { setting: Object, notifications: Object },
};
</script>

<style scoped>
.notification-item {
    cursor: pointer;
    transition: background-color 0.2s ease;
}

.notification-read {
    background-color: var(--bs-white);
}

.notification-read:hover {
    background-color: var(--bs-gray-100);
}

.notification-unread {
    background-color: var(--base-color-50);
}

.notification-unread:hover {
    background-color: var(--base-color-100);
}
</style>
