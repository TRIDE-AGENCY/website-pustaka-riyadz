<template>
    <Head><title>Tracking Layanan - {{ setting.site_title }}</title></Head>
    <div class="d-flex flex-column gap-6">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-end gap-6">
            <div>
                <ol class="breadcrumb text-muted fs-6 fw-semibold mb-3">
                    <li class="breadcrumb-item pe-3">
                        <Link href="/member/dashboard" class="btn-link-myprimary fw-bolder pe-3">Dashboard</Link>
                    </li>
                    <li class="breadcrumb-item text-muted">Layanan</li>
                </ol>
                <h1 class="fw-bolder text-dark mb-0">Tracking Pengajuan Layanan</h1>
            </div>
            <Link href="/member/service-requests/create" class="btn btn-myprimary-filled rounded-3 fw-bolder align-self-start align-self-sm-auto">
                <i class="ri-add-line fs-3 me-1"></i>Ajukan
            </Link>
        </div>
        <div class="card rounded-4 border border-gray-300 overflow-hidden">
            <div v-if="requests.data.length === 0" class="text-center py-10 px-6">
                <img src="/assets/media/illustrations/empty.png" alt="Tidak ada pengajuan layanan"
                    class="mh-225px img-fluid mb-10">
                <h2 class="text-dark mb-3 fw-bolder">Pengajuan Tidak Ditemukan</h2>
                <p class="text-gray-600 fs-4 mb-0">Belum ada pengajuan layanan.</p>
            </div>
            <div v-else class="table-responsive">
                <table class="table align-middle table-row-bordered fs-5 gy-5 border-bottom border-gray-300 mb-0">
                    <thead>
                        <tr class="text-start text-gray-600 fw-bold fs-7 text-uppercase gs-0">
                            <th class="w-20px ps-6 pe-5 bg-secondary" style="letter-spacing: 0.04em;">#</th>
                            <th class="bg-secondary min-w-300px" style="letter-spacing: 0.04em;">Pengajuan</th>
                            <th class="bg-secondary min-w-175px" style="letter-spacing: 0.04em;">Tahap</th>
                            <th class="bg-secondary min-w-200px" style="letter-spacing: 0.04em;">Progress</th>
                            <th class="bg-secondary min-w-125px" style="letter-spacing: 0.04em;">Status</th>
                            <th class="bg-secondary pe-6 min-w-100px" style="letter-spacing: 0.04em;"></th>
                        </tr>
                    </thead>
                    <tbody class="fw-semibold text-gray-600">
                        <tr v-for="(request, index) in requests.data" :key="request.slug">
                            <td class="ps-6">{{ index + 1 + (requests.current_page - 1) * requests.per_page }}</td>
                            <td>
                                <p class="text-dark text-truncate-1 fs-5 fw-bolder mb-1">{{ request.title }}</p>
                                <p class="fs-7 mb-0 text-truncate-1">{{ request.request_number }} • {{ request.service_name }}<template v-if="request.package_name"> · {{ request.package_name }}</template></p>
                            </td>
                            <td>
                                <div class="d-flex flex-column">
                                    <span class="text-dark fw-bolder fs-5 mb-1">{{ request.current_stage }}</span>
                                    <span class="fs-7">Diperbarui {{ request.updated_at }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex flex-row align-items-center gap-3">
                                    <div class="progress h-10px flex-grow-1">
                                        <div class="progress-bar bg-myprimary" :style="{ width: `${request.progress}%` }"></div>
                                    </div>
                                    <span class="text-dark fw-bolder fs-7 min-w-35px text-start">{{ request.progress }}%</span>
                                </div>
                            </td>
                            <td>
                                <span :class="request.status_badge" class="fs-7 fw-bolder px-4 py-2 rounded-pill">
                                    {{ request.status_label }}
                                </span>
                            </td>
                            <td class="text-end pe-6">
                                <Link :href="`/member/service-requests/${request.slug}`"
                                    class="btn btn-sm btn-icon btn-myprimary-tinted rounded-3" title="Detail Pengajuan">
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
</template>

<script>
import { Head, Link } from '@inertiajs/vue3';
import LayoutMember from '../../../Layouts/Member.vue';
import Pagination from '../../../Components/Pagination.vue';
export default { layout: LayoutMember, components: { Head, Link, Pagination }, props: { setting: Object, requests: Object, statuses: Object } };
</script>
