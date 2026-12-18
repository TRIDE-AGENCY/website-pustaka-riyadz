<template>
    <Head><title>Pengajuan Layanan - Admin {{ setting.site_title }}</title></Head>
    <div class="app-main flex-column flex-row-fluid" id="kt_app_main">
        <div class="d-flex flex-column flex-column-fluid">
            <div class="app-toolbar py-7 py-lg-8">
                <div class="app-container container-xxl d-flex flex-stack">
                    <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                        <ol class="breadcrumb text-muted fs-6 fw-semibold mb-3">
                            <li class="breadcrumb-item pe-3"><Link href="/admin/dashboard" class="btn-link-myprimary fw-bolder pe-3">Dashboard</Link></li>
                            <li class="breadcrumb-item text-muted">Pengajuan Layanan</li>
                        </ol>
                        <div class="page-heading"><h1 class="fw-bolder text-dark mb-0">Pengajuan Layanan</h1></div>
                    </div>
                    <a :href="exportUrl" class="btn btn-myprimary-filled rounded-3 fw-bolder">
                        <i class="ri-download-2-line fs-3 me-1"></i>Export Laporan
                    </a>
                </div>
            </div>
            <div class="app-content flex-column-fluid">
                <div class="app-container container-xxl px-0">
                    <div class="card rounded-4 border border-gray-300 overflow-hidden">
                        <div class="d-flex flex-grow border-0 p-6 gap-4 flex-column flex-xl-row">
                            <form @submit.prevent="searchData" class="d-flex align-items-center position-relative flex-grow-1 w-100 w-xl-350px">
                                <i class="ri-search-line position-absolute ms-5 fs-3"></i>
                                <input v-model="filters.q" class="form-control form-control-solid rounded-3 ps-13 fs-5"
                                    placeholder="Cari judul, pengguna, atau nomor..." />
                            </form>
                            <div class="d-flex flex-column flex-md-row gap-4">
                                <VSelect v-model="filters.status" :options="statusOptions" class="w-100 w-xl-225px"
                                    placeholder="Semua Status" :searchable="false" @update:model-value="searchData" />
                                <VSelect v-model="filters.stage" :options="stages" class="w-100 w-xl-225px"
                                    placeholder="Semua Tahap" @update:model-value="searchData" />
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div v-if="requests.data.length === 0" class="text-center border-top border-gray-300 py-10 px-6">
                                <img src="/assets/media/illustrations/empty.png" alt="Tidak ada data" class="mh-225px img-fluid mb-10">
                                <h2 class="text-dark mb-3 fw-bolder">Pengajuan Tidak Ditemukan</h2>
                                <p class="text-gray-600 fs-4 mb-0">Belum ada pengajuan layanan atau filter tidak sesuai.</p>
                            </div>
                            <div v-else class="table-responsive">
                                <table class="table table-hover align-middle table-row-bordered fs-5 gy-5 border-bottom border-gray-300 mb-0">
                                    <thead>
                                        <tr class="text-start text-gray-600 fw-bold fs-7 text-uppercase gs-0">
                                            <th class="w-20px ps-6 pe-5 bg-secondary" style="letter-spacing: 0.04em;">#</th>
                                            <th class="bg-secondary min-w-300px" style="letter-spacing: 0.04em;">Pengajuan</th>
                                            <th class="bg-secondary min-w-225px" style="letter-spacing: 0.04em;">Pemohon</th>
                                            <th class="bg-secondary min-w-175px" style="letter-spacing: 0.04em;">Tahap</th>
                                            <th class="bg-secondary min-w-175px" style="letter-spacing: 0.04em;">Progress</th>
                                            <th class="bg-secondary min-w-125px" style="letter-spacing: 0.04em;">Status</th>
                                            <th class="bg-secondary pe-6 min-w-100px" style="letter-spacing: 0.04em;"></th>
                                        </tr>
                                    </thead>
                                    <tbody class="fw-semibold text-gray-600">
                                        <tr v-for="(request, index) in requests.data" :key="request.slug">
                                            <td class="ps-6">{{ ++index + (requests.current_page - 1) * requests.per_page }}</td>
                                            <td>
                                                <p class="text-dark text-truncate-1 fs-5 fw-bolder mb-1">{{ request.title }}</p>
                                                <p class="fs-7 mb-0 text-truncate-1">{{ request.request_number }} • {{ request.service_name }}</p>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-column">
                                                    <span class="text-dark fw-bolder fs-5 mb-1">{{ request.user?.name || '-' }}</span>
                                                    <span class="fs-7">{{ request.user?.email || '-' }}</span>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-column">
                                                    <span class="text-dark fw-bolder fs-5 mb-1">{{ request.current_stage }}</span>
                                                    <span class="fs-7">Diperbarui {{ request.updated_at }}</span>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center gap-3">
                                                    <div class="progress h-8px flex-grow-1">
                                                        <div class="progress-bar bg-myprimary" :style="{ width: `${request.progress}%` }"></div>
                                                    </div>
                                                    <span class="text-dark fw-bolder fs-7 min-w-35px">{{ request.progress }}%</span>
                                                </div>
                                            </td>
                                            <td><span :class="request.status_badge" class="fs-7 fw-bolder px-3 py-2 rounded-3">{{ request.status_label }}</span></td>
                                            <td class="text-end pe-6">
                                                <Link :href="`/admin/service-requests/${request.slug}`"
                                                    class="btn btn-sm btn-icon btn-myprimary-tinted rounded-3" title="Kelola Pengajuan">
                                                    <i class="ri-eye-fill fs-3"></i>
                                                </Link>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <Pagination v-if="requests.data.length" :links="requests.links" align="end" class="py-5 px-6" />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import LayoutAdmin from '../../../Layouts/Admin.vue';
import Pagination from '../../../Components/Pagination.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';
import VSelect from '../../../Components/Admin/VSelect.vue';

export default {
    layout: LayoutAdmin,
    components: { Head, Link, Pagination, VSelect },
    props: { setting: Object, requests: Object, statuses: Object, stages: Array },
    setup(props) {
        const params = new URL(document.location).searchParams;
        const filters = reactive({ q: params.get('q') || '', status: params.get('status') || '', stage: params.get('stage') || '' });
        const searchData = () => router.get('/admin/service-requests', filters, { preserveState: true });
        const statusOptions = computed(() => Object.entries(props.statuses).map(([value, label]) => ({ value, label })));
        const exportUrl = computed(() => `/admin/service-requests-export?${new URLSearchParams(
            Object.fromEntries(Object.entries(filters).filter(([, value]) => value))
        ).toString()}`);
        return { filters, searchData, statusOptions, exportUrl };
    },
};
</script>
