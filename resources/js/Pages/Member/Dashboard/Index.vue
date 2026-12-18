<template>
    <Head><title>Dashboard Member - {{ setting.site_title }}</title></Head>
    <div class="d-flex flex-column gap-6">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-end gap-6">
            <div>
                <h1 class="fw-bolder text-dark mb-2">Selamat Datang, {{ $page.props.auth.user.name }}</h1>
                <p class="fs-5 text-gray-600 mb-0">Pantau layanan, dokumen, dan update terbaru dari satu tempat.</p>
            </div>
            <Link href="/member/service-requests/create" class="btn btn-myprimary-filled rounded-3 fw-bolder align-self-start align-self-sm-auto">
                <i class="ri-add-line fs-3 me-1"></i>Ajukan
            </Link>
        </div>
        <div class="row g-6">
            <div v-for="card in cards" :key="card.label" class="col-12 col-sm-6 col-xl-3">
                <div class="card rounded-4 border border-gray-300 h-100">
                    <div class="card-body p-6">
                        <div class="d-flex align-items-start justify-content-between gap-4">
                            <div>
                                <span class="text-dark fw-bolder fs-5">{{ card.label }}</span>
                                <h2 class="fw-bold text-dark fs-2tx mb-2 mt-2">{{ formatNumber(card.value) }}</h2>
                                <p class="text-gray-600 fs-8 mb-0">{{ card.caption }}</p>
                            </div>
                            <div class="w-60px h-60px flex-shrink-0 bg-myprimary-light d-flex flex-center rounded-pill">
                                <i :class="[card.icon, 'text-myprimary fs-2x']" aria-hidden="true"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="member-dashboard-grid">
            <div class="dashboard-progress">
                <div class="card rounded-4 border border-gray-300">
                    <div class="card-header p-6 border-0" style="min-height: unset;">
                        <h3 class="fw-bolder mb-0">Progress Layanan </h3>
                    </div>
                    <div class="card-body p-0">
                        <div v-if="!active_requests.length" class="dashboard-empty-state p-8 text-center border-top border-gray-300">
                            <img src="/assets/media/illustrations/empty.png" alt="Belum ada layanan aktif"
                                class="dashboard-empty-image img-fluid mb-5">
                            <h4 class="text-dark fw-bolder mb-2">Belum Ada Layanan</h4>
                            <p class="text-gray-600 mb-0">Ajukan layanan baru untuk mulai memantau progresnya.</p>
                        </div>
                        <Link v-for="request in active_requests" :key="request.slug" :href="`/member/service-requests/${request.slug}`"
                            class="d-block p-6 border-top border-gray-300">
                            <div class="d-flex justify-content-between gap-5 mb-3">
                                <div>
                                    <h4 class="fw-bolder text-dark mb-1">{{ request.title }}</h4>
                                    <span class="text-gray-600">{{ request.service_name }} - {{ request.current_stage }}</span>
                                </div>
                                <span :class="request.status_badge" class="fs-7 rounded-pill px-4 py-2 fw-bolder align-self-start">{{ request.status_label }}</span>
                            </div>
                            <div class="progress h-10px">
                                <div class="progress-bar bg-myprimary" :style="{ width: `${request.progress}%` }"></div>
                            </div>
                        </Link>
                    </div>
                </div>
            </div>
            <div class="dashboard-notifications">
                <div class="card rounded-4 border border-gray-300">
                    <div class="card-header p-6 border-bottom border-gray-300" style="min-height: unset;">
                        <h3 class="fw-bolder mb-0">Notifikasi Terbaru</h3>
                    </div>
                    <div class="card-body p-0 dashboard-notification-list">
                        <div v-if="!notifications.length" class="dashboard-empty-state p-8 text-center">
                            <img src="/assets/media/illustrations/empty.png" alt="Belum ada notifikasi"
                                class="dashboard-empty-image img-fluid mb-5">
                            <h4 class="text-dark fw-bolder mb-2">Belum Ada Notifikasi</h4>
                            <p class="text-gray-600 mb-0">Pembaruan layanan Anda akan tampil di sini.</p>
                        </div>
                        <Link v-for="notification in notifications" :key="notification.id"
                            :href="`/member/notifications/${notification.id}/open`"
                            method="put"
                            as="button"
                            class="notification-item d-block w-100 text-start p-5 border-0 border-bottom border-gray-300"
                            :class="notification.read_at ? 'notification-read' : 'notification-unread'">
                            <h4 class="fw-bolder text-dark fs-6 mb-1">{{ notification.title }}</h4>
                            <p class="text-gray-600 mb-1">{{ notification.message }}</p>
                            <span class="text-gray-500 fs-8">{{ notification.created_at }}</span>
                        </Link>
                    </div>
                    <div v-if="notifications.length" class="card-footer p-5 border-top border-gray-300 text-center">
                        <Link href="/member/notifications" class="btn-link-myprimary fw-bolder">
                            Lihat Semua Notifikasi
                            <i class="ri-arrow-right-line ms-1"></i>
                        </Link>
                    </div>
                </div>
            </div>

            <div class="dashboard-status-chart">
                <div class="card rounded-4 border border-gray-300 h-100">
                    <div class="card-header p-6 d-flex flex-column border-bottom border-gray-300" style="min-height: unset;">
                        <h3 class="fw-bolder mb-2">Distribusi Status</h3>
                        <p class="text-gray-600 fs-7 mb-0">Perbandingan seluruh status pengajuan layanan Anda.</p>
                    </div>
                    <div class="card-body p-6 h-300px h-xxl-350px d-flex align-items-center justify-content-center">
                        <div v-if="!hasStatusDistributionData" class="dashboard-empty-state text-center">
                            <img src="/assets/media/illustrations/empty.png" alt="Belum ada data status"
                                class="dashboard-empty-image img-fluid mb-5">
                            <h4 class="text-dark fw-bolder mb-2">Belum Ada Data Status</h4>
                            <p class="text-gray-600 mb-0">Distribusi status akan tampil setelah ada pengajuan layanan.</p>
                        </div>
                        <canvas v-else ref="statusDistributionCanvas" class="mh-lg-300px"></canvas>
                    </div>
                </div>
            </div>
            <div class="dashboard-progress-chart">
                <div class="card rounded-4 border border-gray-300 h-100">
                    <div class="card-header p-6 d-flex flex-column border-bottom border-gray-300" style="min-height: unset;">
                        <h3 class="fw-bolder mb-2">Progress Layanan Aktif</h3>
                        <p class="text-gray-600 fs-7 mb-0">Persentase penyelesaian hingga tiga pengajuan aktif terbaru.</p>
                    </div>
                    <div class="card-body p-6 h-300px h-xxl-350px d-flex align-items-center justify-content-center">
                        <div v-if="!charts.active_progress.labels.length" class="dashboard-empty-state text-center">
                            <img src="/assets/media/illustrations/empty.png" alt="Belum ada progress layanan"
                                class="dashboard-empty-image img-fluid mb-5">
                            <h4 class="text-dark fw-bolder mb-2">Belum Ada Progress Layanan</h4>
                            <p class="text-gray-600 mb-0">Progress akan tampil ketika Anda memiliki layanan aktif.</p>
                        </div>
                        <canvas v-else ref="activeProgressCanvas" class="mh-lg-300px"></canvas>
                    </div>
                </div>
            </div>
        </div>

    </div>
</template>

<script>
import { Head, Link } from '@inertiajs/vue3';
import Chart from 'chart.js/auto';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import LayoutMember from '../../../Layouts/Member.vue';

export default {
    layout: LayoutMember,
    components: { Head, Link },
    props: { setting: Object, summary: Object, charts: Object, active_requests: Array, notifications: Array },
    setup(props) {
        const statusDistributionCanvas = ref(null);
        const activeProgressCanvas = ref(null);
        const chartInstances = [];
        const palette = {
            primary: '#f97316',
            info: '#0ea5e9',
            success: '#22c55e',
            danger: '#f8332c',
        };
        const statusColors = {
            pending: palette.primary,
            in_review: palette.info,
            revision: palette.danger,
            completed: palette.success,
            rejected: palette.danger,
        };
        const cards = computed(() => [
            { label: 'Layanan Aktif', value: props.summary.active, icon: 'ri-route-fill', caption: 'Pengajuan yang masih berjalan' },
            { label: 'Menunggu Review', value: props.summary.pending, icon: 'ri-time-fill', caption: 'Menunggu tindak lanjut admin' },
            { label: 'Perlu Tindakan', value: props.summary.needs_action, icon: 'ri-error-warning-fill', caption: 'Tahap revisi atau ditolak' },
            { label: 'Selesai', value: props.summary.completed, icon: 'ri-checkbox-circle-fill', caption: 'Pengajuan yang telah selesai' },
        ]);
        const hasStatusDistributionData = computed(() => (
            props.charts.status_distribution.data || []
        ).some((value) => Number(value) > 0));
        const formatNumber = (value) => new Intl.NumberFormat('id-ID').format(value ?? 0);

        const baseLegend = {
            display: true,
            position: 'bottom',
            labels: { usePointStyle: true, padding: 18, color: '#64748b' },
        };

        const buildCharts = () => {
            if (statusDistributionCanvas.value) {
                chartInstances.push(new Chart(statusDistributionCanvas.value, {
                    type: 'doughnut',
                    data: {
                        labels: props.charts.status_distribution.labels,
                        datasets: [{
                            data: props.charts.status_distribution.data,
                            backgroundColor: (props.charts.status_distribution.keys || []).map((status) => statusColors[status] || '#94a3b8'),
                            borderWidth: 0,
                            hoverOffset: 8,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: baseLegend },
                    },
                }));
            }

            if (activeProgressCanvas.value) {
                chartInstances.push(new Chart(activeProgressCanvas.value, {
                    type: 'bar',
                    data: {
                        labels: props.charts.active_progress.labels,
                        datasets: [{
                            label: 'Progress',
                            data: props.charts.active_progress.data,
                            backgroundColor: palette.primary,
                            borderRadius: 8,
                            maxBarThickness: 38,
                        }],
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { beginAtZero: true, max: 100, ticks: { callback: (value) => `${value}%`, color: '#64748b' } },
                            y: { ticks: { color: '#64748b' } },
                        },
                    },
                }));
            }

        };

        onMounted(buildCharts);
        onBeforeUnmount(() => chartInstances.forEach((chart) => chart.destroy()));

        return {
            cards,
            formatNumber,
            hasStatusDistributionData,
            statusDistributionCanvas,
            activeProgressCanvas,
        };
    },
};
</script>

<style scoped>
.member-dashboard-grid {
    display: grid;
    grid-template-columns: repeat(12, minmax(0, 1fr));
    gap: 1.5rem;
    align-items: stretch;
}

.dashboard-progress {
    grid-column: 1 / span 8;
    grid-row: 1;
}

.dashboard-notifications {
    grid-column: 9 / span 4;
    grid-row: 1 / span 2;
    min-width: 0;
    min-height: 0;
}

.dashboard-notifications .card {
    max-height: 42rem;
    overflow: hidden;
}

.dashboard-status-chart {
    grid-column: 1 / span 4;
    grid-row: 2;
}

.dashboard-progress-chart {
    grid-column: 5 / span 4;
    grid-row: 2;
}

.dashboard-notification-list {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
    scrollbar-width: thin;
    scrollbar-color: var(--bs-gray-300) transparent;
}

.dashboard-notification-list::-webkit-scrollbar {
    width: 5px;
}

.dashboard-notification-list::-webkit-scrollbar-thumb {
    background: var(--bs-gray-300);
    border-radius: 5px;
}

.dashboard-empty-image {
    width: 140px;
    max-height: 140px;
    object-fit: contain;
}

.dashboard-empty-state {
    width: 100%;
}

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

@media (max-width: 1199.98px) {
    .dashboard-progress,
    .dashboard-notifications,
    .dashboard-status-chart,
    .dashboard-progress-chart {
        grid-column: 1 / -1;
        grid-row: auto;
    }

    .dashboard-notifications {
        order: 2;
    }

    .dashboard-progress {
        order: 1;
    }

    .dashboard-status-chart {
        order: 3;
    }

    .dashboard-progress-chart {
        order: 4;
    }
}
</style>
