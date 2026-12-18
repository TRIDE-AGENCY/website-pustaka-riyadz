<template>
    <Head><title>Dokumen Saya - {{ setting.site_title }}</title></Head>
    <div class="d-flex flex-column gap-6">
        <div>
            <ol class="breadcrumb text-muted fs-6 fw-semibold mb-3">
                <li class="breadcrumb-item pe-3">
                    <Link href="/member/dashboard" class="btn-link-myprimary fw-bolder pe-3">Dashboard</Link>
                </li>
                <li class="breadcrumb-item text-muted">Dokumen</li>
            </ol>
            <h1 class="fw-bolder text-dark mb-0">Dokumen Layanan Saya</h1>
        </div>
        <div class="card rounded-4 border border-gray-300">
            <div class="card-header p-6 border-bottom border-gray-300" style="min-height: unset;"><h3 class="fw-bolder mb-0">Semua Dokumen</h3></div>
            <div class="card-body p-0">
                <div v-if="!documents.length" class="text-center py-10 px-6">
                    <img src="/assets/media/illustrations/empty.png" alt="Tidak ada dokumen"
                        class="mh-225px img-fluid mb-10">
                    <h2 class="text-dark mb-3 fw-bolder">Dokumen Tidak Ditemukan</h2>
                    <p class="text-gray-600 fs-4 mb-0">Belum ada dokumen dari layanan Anda.</p>
                </div>
                <div v-else class="p-6 d-flex flex-column gap-6">
                    <div v-for="document in documents" :key="document.uuid" class="d-flex justify-content-between align-items-center gap-6">
                        <div class="d-flex align-items-center gap-5" style="min-width: 0;">
                            <div class="w-50px h-50px rounded-3 d-flex flex-center flex-shrink-0" :class="fileAppearance(document).background">
                                <i :class="[fileAppearance(document).icon, fileAppearance(document).color, 'fs-2x']" aria-hidden="true"></i>
                            </div>
                            <div style="min-width: 0;">
                                <div class="fw-bolder text-dark fs-5 mb-1 text-break">{{ document.name }}</div>
                                <div class="text-gray-600 fs-7">{{ document.service_request_title }} · {{ document.step_name }}</div>
                            </div>
                        </div>
                        <a v-if="document.is_external || document.downloadable" :href="document.url" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-myprimary-tinted rounded-3 d-flex align-items-center flex-shrink-0">
                            <i :class="[document.is_external ? 'ri-external-link-line' : 'ri-download-line', 'fs-5 me-1']" aria-hidden="true"></i>
                            <span class="fw-bolder">{{ document.is_external ? 'Buka Tautan' : 'Download' }}</span>
                        </a>
                        <button v-else type="button" class="btn btn-sm btn-myprimary-tinted rounded-3 d-flex align-items-center flex-shrink-0"
                            @click="activePreview = document">
                            <i class="ri-eye-line fs-5 me-1" aria-hidden="true"></i>
                            <span class="fw-bolder">Lihat</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <DocumentPreviewModal :file="activePreview" @close="activePreview = null" />
</template>

<script>
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import LayoutMember from '../../../Layouts/Member.vue';
import DocumentPreviewModal from '../../../Components/Member/DocumentPreviewModal.vue';

export default {
    layout: LayoutMember,
    components: { Head, Link, DocumentPreviewModal },
    props: { setting: Object, documents: Array },
    setup() {
        const activePreview = ref(null);
        const fileAppearance = (document) => {
            const extension = (document.extension || document.name?.split('.').pop() || '').toLowerCase();

            if (extension === 'pdf') {
                return { icon: 'ri-file-pdf-2-fill', color: 'text-mydanger', background: 'bg-mydanger-light' };
            }

            if (['doc', 'docx'].includes(extension)) {
                return { icon: 'ri-file-word-2-fill', color: 'text-myinfo', background: 'bg-myinfo-light' };
            }

            if (['zip', 'rar'].includes(extension)) {
                return { icon: 'ri-file-zip-fill', color: 'text-myprimary', background: 'bg-myprimary-light' };
            }

            if (document.is_external) {
                return { icon: 'ri-links-fill', color: 'text-myprimary', background: 'bg-myprimary-light' };
            }

            return { icon: 'ri-file-3-fill', color: 'text-gray-600', background: 'bg-gray-200' };
        };

        return { fileAppearance, activePreview };
    },
};
</script>
