<template>
    <main class="bg-light min-vh-100">
        <div id="navigation" class="w-100 bg-white sticky-top border-bottom border-gray-300 shadow-none" style="z-index: 1050;">
            <div class="container px-lg-0">
                <div class="py-6 d-flex align-items-center justify-content-between position-relative">
                    <Link href="/member/dashboard" class="d-flex align-items-center gap-4">
                        <img :src="`/storage/${setting.site_logo}`" :alt="setting.site_title" class="h-30px h-md-40px" />
                    </Link>

                    <div class="d-none d-lg-flex align-items-center gap-10 position-absolute top-50 start-50 translate-middle">
                        <Link v-for="item in navItems" :key="item.href" :href="item.href"
                            :class="isActive(item.href) ? 'btn-link-myprimary fw-bolder' : 'btn-link-mytertiary-light fw-semibold'"
                            class="fs-5">
                            {{ item.label }}
                        </Link>
                    </div>

                    <div class="d-flex align-items-center gap-3">
                        <Link href="/member/notifications"
                            class="d-flex position-relative btn btn-icon btn-mytertiary-ghost rounded-pill w-40px h-40px"
                            title="Notifikasi">
                            <i class="ri-notification-3-line fs-2"></i>
                            <span v-if="unreadNotificationsCount"
                                class="position-absolute top-0 start-100 translate-middle badge badge-circle ms-n1 mt-1 w-20px h-20px fw-bolder fs-8">
                                {{ unreadNotificationsCount > 9 ? '9+' : unreadNotificationsCount }}
                            </span>
                        </Link>
                        <div class="dropdown d-none d-lg-block">
                            <div class="symbol symbol-35px symbol-md-40px symbol-circle cursor-pointer"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                                title="Profil Akun">
                                <div class="symbol-label fw-bolder btn-myprimary-filled fs-5 border border-myprimary border-dashed">
                                    {{ initials }}
                                </div>
                            </div>
                            <ul class="dropdown-menu dropdown-menu-end shadow-none border border-gray-300 rounded-4 mt-7 p-4 w-225px">
                                <li>
                                    <div class="d-flex align-items-center mb-3 ms-1 py-2">
                                        <div class="symbol symbol-35px symbol-md-40px symbol-circle flex-shrink-0 me-3">
                                            <div class="symbol-label bg-myprimary text-white fw-bolder fs-5">
                                                {{ initials }}
                                            </div>
                                        </div>
                                        <div class="d-flex flex-column" style="min-width: 0;">
                                            <span class="fw-bolder text-dark fs-6 text-truncate w-100">{{ user.name }}</span>
                                            <span class="text-gray-600 fs-7 text-truncate w-100">{{ user.email }}</span>
                                        </div>
                                    </div>
                                </li>
                                <li><hr class="dropdown-divider border-gray-200 my-3" /></li>
                                <li>
                                    <Link href="/" class="dropdown-item fs-5 px-4 py-3 btn btn-sm btn-mytertiary-ghost d-flex align-items-center fw-bold rounded-3">
                                        <i class="ri-home-4-line fs-3 me-2 fw-semibold"></i>Beranda
                                    </Link>
                                </li>
                                <li>
                                    <Link href="/member/dashboard" class="dropdown-item fs-5 px-4 py-3 btn btn-sm btn-mytertiary-ghost d-flex align-items-center fw-bold rounded-3">
                                        <i class="ri-dashboard-line fs-3 me-2 fw-semibold"></i>Portal Saya
                                    </Link>
                                </li>
                                <li>
                                    <Link href="/member/service-requests/create" class="dropdown-item fs-5 px-4 py-3 btn btn-sm btn-mytertiary-ghost d-flex align-items-center fw-bold rounded-3">
                                        <i class="ri-file-upload-line fs-3 me-2 fw-semibold"></i>Kirim Naskah
                                    </Link>
                                </li>
                                <li>
                                    <Link href="/member/profile" class="dropdown-item fs-5 px-4 py-3 btn btn-sm btn-mytertiary-ghost d-flex align-items-center fw-bold rounded-3">
                                        <i class="ri-account-circle-line fs-3 me-2 fw-semibold"></i>Akun
                                    </Link>
                                </li>
                                <li><hr class="dropdown-divider border-gray-200 my-3" /></li>
                                <li>
                                    <Link href="/logout" method="POST" as="button" class="dropdown-item fs-5 px-4 py-3 btn btn-sm btn-mydanger-ghost d-flex align-items-center fw-bold text-danger rounded-3 w-100 text-start">
                                        <i class="ri-logout-box-line fs-3 text-danger me-2 fw-semibold"></i>Keluar
                                    </Link>
                                </li>
                            </ul>
                        </div>

                        <button @click="isDrawerOpen = true" class="btn btn-icon btn-mytertiary-ghost rounded-pill d-lg-none ms-n2 me-n3">
                            <i class="ri-menu-line fs-1"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="isDrawerOpen" class="fixed-top w-100 h-100" style="z-index: 2000;">
            <div @click="isDrawerOpen = false" class="position-absolute w-100 h-100 bg-dark opacity-50 transition-all"></div>

            <div class="position-absolute top-0 start-0 bg-white h-100 w-300px shadow-sm d-flex flex-column animate__animated animate__slideInLeft">
                <div class="d-flex align-items-center justify-content-between px-5 py-6 border-bottom border-gray-300">
                    <div class="d-flex align-items-center gap-4">
                        <img :src="`/storage/${setting.site_logo}`" :alt="setting.site_title" class="h-30px h-md-40px" />
                    </div>
                    <button @click="isDrawerOpen = false" class="btn btn-icon btn-mytertiary-ghost rounded-circle me-n3">
                        <i class="bi bi-x-lg fs-3"></i>
                    </button>
                </div>

                <div class="px-5 py-6 d-flex flex-column gap-2 overflow-auto flex-grow-1">
                    <Link v-for="item in navItems" :key="`drawer-${item.href}`" :href="item.href"
                        @click="isDrawerOpen = false"
                        :class="isActive(item.href) ? 'btn-myprimary-tinted fw-bolder' : 'btn-mytertiary-ghostest fw-bold'"
                        class="text-start fs-5 px-7 py-4 btn btn-sm rounded-3">
                        {{ item.label }}
                    </Link>
                    <Link href="/" @click="isDrawerOpen = false"
                        class="text-start fs-5 px-7 py-4 btn btn-sm rounded-3 btn-mytertiary-ghostest fw-bold">
                        Beranda
                    </Link>
                </div>

                <div class="px-5 py-6 mt-auto border-top border-gray-300">
                    <div class="d-flex align-items-center gap-3 mb-5">
                        <div class="symbol symbol-40px symbol-circle flex-shrink-0">
                            <div class="symbol-label bg-myprimary text-white fw-bolder fs-5">
                                {{ initials }}
                            </div>
                        </div>
                        <div class="min-w-0">
                            <div class="fw-bolder text-dark text-truncate">{{ user.name }}</div>
                            <div class="text-gray-600 fs-7 text-truncate">{{ user.email }}</div>
                        </div>
                    </div>
                    <div class="d-flex gap-3">
                        <Link href="/member/service-requests/create"
                            @click="isDrawerOpen = false"
                            class="w-50 fs-6 px-4 py-4 btn btn-sm rounded-3 btn-myprimary-tinted fw-bolder">
                            Kirim
                        </Link>
                        <Link href="/logout" method="POST" as="button"
                            class="w-50 fs-6 px-4 py-4 btn btn-sm rounded-3 btn-mydanger-tinted fw-bolder text-danger">
                            Keluar
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <section class="container-xxl member-container py-8 py-lg-10">
            <slot />
        </section>
    </main>
</template>

<script>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, onUpdated, ref, watch } from 'vue';

export default {
    components: { Link },
    setup() {
        const page = usePage();
        const isDrawerOpen = ref(false);
        const user = computed(() => page.props.auth.user || {});
        const setting = computed(() => page.props.setting || {});
        const unreadNotificationsCount = computed(() => page.props.auth?.unread_notifications_count || 0);
        const navItems = [
            { href: '/member/dashboard', label: 'Dashboard' },
            { href: '/member/service-requests', label: 'Layanan' },
            { href: '/member/documents', label: 'Dokumen' },
            { href: '/member/profile', label: 'Akun' },
        ];
        const initials = computed(() => (user.value.name || '')
            .split(' ')
            .map((part) => part[0])
            .join('')
            .slice(0, 2)
            .toUpperCase());
        const isActive = (href) => page.url.startsWith(href);

        let removeNavigateListener = null;
        let notificationPoll = null;

        onMounted(() => {
            window.KTMenu?.init();
            removeNavigateListener = router.on('navigate', () => {
                isDrawerOpen.value = false;
                window.KTMenu?.init();
            });

            notificationPoll = window.setInterval(() => {
                router.reload({
                    only: ['auth'],
                    preserveScroll: true,
                    preserveState: true,
                });
            }, 30000);
        });

        onUpdated(() => {
            window.KTMenu?.init();
        });

        onUnmounted(() => {
            removeNavigateListener?.();
            window.clearInterval(notificationPoll);
            document.body.style.overflow = '';
        });

        watch(isDrawerOpen, (val) => {
            document.body.style.overflow = val ? 'hidden' : '';
        });

        return { user, setting, navItems, initials, isActive, isDrawerOpen, unreadNotificationsCount };
    },
};
</script>

<style scoped>
.member-container {
    max-width: 1200px;
}
</style>
