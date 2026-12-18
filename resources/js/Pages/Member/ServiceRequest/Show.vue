<template>
    <Head><title>{{ service_request.title }} - {{ setting.site_title }}</title></Head>

    <div class="d-flex flex-column gap-6">
        <div>
            <ol class="breadcrumb text-muted fs-6 fw-semibold mb-3">
                <li class="breadcrumb-item pe-3">
                    <Link href="/member/dashboard" class="btn-link-myprimary fw-bolder pe-3">...</Link>
                </li>
                <li class="breadcrumb-item pe-3">
                    <Link href="/member/service-requests" class="btn-link-myprimary fw-bolder pe-3">Layanan</Link>
                </li>
                <li class="breadcrumb-item text-muted">Detail</li>
            </ol>
            <h1 class="fw-bolder text-dark mb-0">{{ service_request.title }}</h1>
        </div>

        <div class="card rounded-4 border border-gray-300 overflow-hidden">
            <div class="card-body p-6">
                <div class="row g-6 align-items-center">
                    <div class="col-12 col-lg-8">
                        <div class="d-flex align-items-center gap-4">
                            <div class="w-50px h-50px rounded-pill bg-myprimary-light d-flex flex-center flex-shrink-0">
                                <i class="ri-survey-fill text-myprimary fs-1" aria-hidden="true"></i>
                            </div>
                            <div class="min-w-0">
                                <h3 class="fw-bolder text-dark mb-2 text-break">{{ service_request.service_name }} <span v-if="service_request.package_name">· {{ service_request.package_name }}</span></h3>
                                <p class="text-gray-600 fs-7 mb-0">
                                    {{ service_request.request_number }} · Diajukan {{ service_request.created_at }}
                                </p>
                            </div>
                        </div>
                        <!-- <div class="d-flex flex-wrap align-items-center gap-3 mt-5">
                            <span :class="service_request.status_badge" class="badge rounded-3">
                                {{ service_request.status_label }}
                            </span>
                            <span class="badge badge-light-dark rounded-3">Tahap {{ service_request.current_stage }}</span>
                            <span class="text-gray-500 fs-8">Diperbarui {{ service_request.updated_at }}</span>
                        </div> -->
                    </div>
                    <div class="col-12 col-lg-4">
                        <div class="service-summary-progress ps-lg-6">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bolder fs-5 text-dark">Progress Keseluruhan</span>
                                <span class="fw-bolder text-myprimary fs-4">{{ service_request.progress }}%</span>
                            </div>
                            <div class="progress h-10px bg-gray-200">
                                <div class="progress-bar bg-myprimary" :style="{ width: `${service_request.progress}%` }"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="service_request.payment_proof?.url"
            class="card rounded-4 border border-gray-300 overflow-hidden">
            <div class="card-body p-6">
                <div class="row g-6 align-items-center">
                    <div class="col-12 col-lg-8">
                        <div class="d-flex align-items-center gap-4">
                            <div class="w-50px h-50px rounded-pill bg-myprimary-light d-flex flex-center flex-shrink-0">
                                <i class="ri-bank-card-fill text-myprimary fs-1" aria-hidden="true"></i>
                            </div>
                            <div class="min-w-0">
                                <h3 class="fw-bolder text-dark mb-2 text-break">Bukti Pembayaran</h3>
                                <p class="text-gray-600 fs-7 mb-0">
                                    Bukti transfer untuk pengajuan layanan ini.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-lg-4 d-flex justify-content-end">
                        <a :href="service_request.payment_proof.url" class="btn btn-myprimary-tinted fs-5 rounded-3 fw-bolder flex-shrink-0" target="_blank" rel="noopener noreferrer">
                            <i class="ri-download-line fs-4 me-1"></i>Unduh Bukti 
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-6">
            <div class="col-12 col-xl-4">
                <div class="card rounded-4 border border-gray-300 service-steps-card">
                    <div class="card-header p-6 border-bottom border-gray-300" style="min-height: unset;">
                        <div>
                            <h3 class="fw-bolder mb-0">Tahapan Layanan</h3>
                        </div>
                    </div>
                    <div class="card-body p-6">
                        <div v-for="(step, index) in service_request.steps" :key="step.position"
                            class="service-step d-flex gap-4"
                            :class="{ 'service-step-last': index === service_request.steps.length - 1 }">
                            <div v-if="index < service_request.steps.length - 1" class="service-step-connector"></div>
                            <div class="service-step-number w-35px h-35px rounded-pill fw-bolder d-flex flex-center flex-shrink-0"
                                :class="step.status === 'completed' ? 'bg-mysuccess text-white' : ['revision', 'rejected'].includes(step.status) ? 'bg-mydanger text-white' : step.name === service_request.current_stage ? 'bg-myprimary text-white' : 'bg-gray-200 text-gray-600'">
                                {{ step.position }}
                            </div>
                            <div class="service-step-content d-flex flex-column justify-content-center">
                                <h4 class="fw-bolder text-dark fs-5 mb-1">{{ step.name }}</h4>
                                <span v-if="step.status !== 'pending' || step.name === service_request.current_stage"
                                    class="align-self-start fw-bold fs-7" :class="stepBadge(step.status)">
                                    {{ step.status_label }}
                                </span>
                                <span v-if="step.status === 'in_review' && step.estimated_completion_at" class="d-flex align-items-center gap-2 text-gray-600 fs-8 mt-4">
                                    <i class="ri-calendar-schedule-fill text-myprimary" aria-hidden="true"></i>
                                    <span class="fw-semibold">Estimasi selesai {{ step.estimated_completion_at }}</span>
                                </span>
                                <p v-if="step.description" class="text-gray-600 fs-8 mb-0 mt-2">{{ step.description }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-8">
                <div v-if="service_request.can_confirm_stage" class="card rounded-4 border border-gray-300 mb-6">
                    <div class="card-header p-6 border-bottom border-gray-300" style="min-height: unset;">
                        <div class="d-flex align-items-start gap-3">
                            <div class="w-40px h-40px rounded-pill bg-mysuccess-light text-info d-flex flex-center flex-shrink-0">
                                <i class="ri-checkbox-circle-fill fs-2 text-mysuccess" aria-hidden="true"></i>
                            </div>
                            <div>
                                <h3 class="fw-bolder mb-1">Konfirmasi Tahap {{ service_request.current_stage }}</h3>
                                <p class="text-gray-600 mb-0 fs-7">Admin mengajukan tahap ini sebagai selesai. Periksa hasil dan dokumen sebelum memberikan keputusan.</p>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-6">
                        <label class="form-label">Catatan jika belum setuju</label>
                        <textarea v-model="confirmationForm.message" rows="3" class="form-control rounded-3 fs-5"
                            placeholder="Jelaskan bagian yang masih perlu diperbaiki..."></textarea>
                        <div v-if="errors.message || errors.decision" class="text-danger mt-2">{{ errors.message || errors.decision }}</div>
                    </div>
                    <div class="card-footer p-6 border-top border-gray-300 d-flex flex-column flex-sm-row justify-content-end gap-3">
                        <button type="button" :disabled="isConfirming" class="btn btn-mydanger-filled d-flex align-items-center justify-content-center gap-1 rounded-3"
                            @click="confirmStage('revision')">
                            <i class="ri-arrow-go-back-line fs-5" aria-hidden="true"></i>
                            <span class="fw-bolder">Minta Perbaikan</span>
                        </button>
                        <button type="button" :disabled="isConfirming" class="btn btn-mysuccess-filled d-flex align-items-center justify-content-center gap-1 rounded-3"
                            @click="confirmStage('approve')">
                            <i class="ri-checkbox-circle-fill fs-3" aria-hidden="true"></i>
                            <span class="fw-bolder">Setujui Tahap</span>
                        </button>
                    </div>
                </div>

                <form v-if="service_request.can_respond" class="card rounded-4 border border-gray-300 mb-6" @submit.prevent="submitResponse">
                    <div class="card-header p-6 border-bottom border-gray-300" style="min-height: unset;">
                        <div class="d-flex align-items-start gap-3">
                            <div class="w-40px h-40px rounded-pill bg-mydanger-light text-warning d-flex flex-center flex-shrink-0">
                                <i class="ri-error-warning-line text-mydanger fs-2" aria-hidden="true"></i>
                            </div>
                            <div>
                                <h3 class="fw-bolder mb-1">Kirim Perbaikan Tahap {{ service_request.current_stage }}</h3>
                                <p class="text-gray-600 mb-0 fs-7">Tambahkan catatan, dokumen, atau link. Setelah dikirim, status kembali menjadi Menunggu.</p>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-6">
                        <div class="row g-5">
                            <div class="col-12">
                                <label class="form-label">Catatan untuk Admin</label>
                                <textarea v-model="responseForm.message" rows="4" class="form-control rounded-3 fs-5"
                                    placeholder="Tuliskan catatan perbaikan..."></textarea>
                                <div v-if="errors.message" class="text-danger mt-2">{{ errors.message }}</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Dokumen Perbaikan</label>
                                <div id="response-document-dropzone"
                                    class="dropzone border-dashed border-myprimary rounded-3 p-5 text-center">
                                    <div class="dz-message needsclick flex-column text-center gap-5 p-5">
                                        <i class="ri-file-upload-line text-myprimary fs-3x"></i>
                                        <div>
                                            <h3 class="fs-5 fw-bolder text-gray-900 mb-2">
                                                Jatuhkan dokumen di sini / klik untuk mengunggah.
                                            </h3>
                                            <span class="fs-7 fw-semibold text-gray-500">
                                                PDF, Word, ZIP, atau RAR • Bisa lebih dari 1 file • Total maksimal 20 MB
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div v-if="responseDocumentError" class="text-danger mt-2">{{ responseDocumentError }}</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Link Dokumen</label>
                                <input v-model="responseForm.external_url" type="url" class="form-control rounded-3 fs-5"
                                    placeholder="https://drive.google.com/..." />
                                <div v-if="errors.external_url" class="text-danger mt-2">{{ errors.external_url }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer p-6 border-top border-gray-300 d-flex flex-column flex-sm-row justify-content-end gap-3">
                        <button class="btn btn-myprimary-filled rounded-3 d-flex align-items-center justify-content-center gap-1">
                            <i class="ri-send-plane-fill fs-5" aria-hidden="true"></i>
                            <span class="fw-bolder">Ajukan Ulang</span>
                        </button>
                    </div>
                </form>

                <div v-if="!activitySteps.length" class="card rounded-4 border border-gray-300">
                    <div class="card-body text-center py-10 px-6">
                        <img src="/assets/media/illustrations/empty.png" alt="Belum ada aktivitas"
                            class="mh-175px img-fluid mb-8">
                        <h2 class="text-dark mb-3 fw-bolder">Aktivitas Belum Ada</h2>
                        <p class="text-gray-600 fs-5 mb-0">Riwayat aktivitas pengajuan akan tampil di sini.</p>
                    </div>
                </div>

                <div v-for="step in activitySteps" :key="`activity-${step.position}`" class="card activity-step-card rounded-4 border border-gray-300 mb-6 overflow-hidden">
                    <div class="card-header activity-step-header p-6 d-flex flex-row align-items-center justify-content-between gap-4 border-bottom border-gray-300" style="min-height: unset;">
                        <div class="min-w-0">
                            <h3 class="fw-bolder text-dark mb-1 text-break">{{ step.name }}</h3>
                            <p class="text-gray-600 fs-7 mb-0">{{ step.activities.length }} aktivitas tercatat · <span :class="stepBadge(step.status)" class="fw-bolder">{{ step.status_label }}</span></p>
                        </div>
                    </div>
                    <div class="card-body p-6">
                        <div v-for="(activity, activityIndex) in step.activities" :key="activity.id"
                            class="activity-timeline-item d-flex gap-4"
                            :class="{ 'activity-timeline-item-last': activityIndex === step.activities.length - 1 }">
                            <div v-if="activityIndex < step.activities.length - 1" class="activity-timeline-connector"></div>
                            <div class="activity-timeline-icon w-40px h-40px rounded-pill d-flex flex-center flex-shrink-0"
                                :class="activityIndicatorClass(activity.new_status)">
                                <i :class="activity.is_admin ? 'ri-customer-service-2-fill' : 'ri-user-3-fill'" class="fs-4 text-white" aria-hidden="true"></i>
                            </div>
                            <div class="activity-timeline-content flex-grow-1 min-w-0">
                                <div class="d-flex flex-column flex-md-row justify-content-between gap-2 gap-md-4">
                                    <div class="d-flex flex-column">
                                        <span class="fs-5 fw-bolder" style="margin-bottom: 2px" :class="activity.is_admin ? 'text-dark' : 'text-dark'">{{ activity.author }}</span>
                                        <span v-if="activity.new_status" class="fw-bold fs-7" :class="stepBadge(activity.new_status)">{{ statusLabel(activity.new_status) }}</span>
                                    </div>
                                    <span class="text-gray-500 fs-7 flex-shrink-0">{{ activity.created_at }}</span>
                                </div>
                                <div v-if="activity.message" class="mt-4">
                                    <p class="text-gray-700 fs-5 mb-0 text-break">{{ activity.message }}</p>
                                </div>
                                <div v-if="activity.documents.length" class="activity-documents d-flex flex-wrap mt-4 gap-2">
                                    <template v-for="document in activity.documents" :key="document.uuid">
                                        <a v-if="document.is_external || document.downloadable" :href="document.url"
                                            target="_blank" rel="noopener noreferrer"
                                            class="btn btn-sm btn-mytertiary-tinted rounded-3 mw-100 d-inline-flex align-items-center gap-1">
                                            <i :class="document.is_external ? 'ri-external-link-line' : 'ri-download-line'" class="flex-shrink-0"></i>
                                            <span class="text-truncate-1 fw-bolder">{{ document.name }}</span>
                                            <!-- <span class="fw-bolder">{{ document.is_external ? 'Buka Tautan' : 'Unduh' }}</span> -->
                                        </a>
                                        <button v-else type="button" class="btn btn-sm btn-mytertiary-tinted rounded-3 mw-100 d-inline-flex align-items-center gap-1"
                                            @click="activePreview = document">
                                            <i class="ri-eye-line flex-shrink-0"></i>
                                            <span class="text-truncate-1 fw-bolder">{{ document.name }}</span>
                                            <!-- <span class="fw-bolder">Lihat</span> -->
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <DocumentPreviewModal :file="activePreview" @close="activePreview = null" />
</template>

<script>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, onUnmounted, reactive, ref } from 'vue';
import Dropzone from 'dropzone';
import Swal from 'sweetalert2';
import LayoutMember from '../../../Layouts/Member.vue';
import DocumentPreviewModal from '../../../Components/Member/DocumentPreviewModal.vue';

export default {
    layout: LayoutMember,
    components: { Head, Link, DocumentPreviewModal },
    props: { setting: Object, service_request: Object, errors: Object },
    setup(props) {
        const responseDropzone = ref(null);
        const activePreview = ref(null);
        const isConfirming = ref(false);
        const paymentBankLogos = {
            BCA: '/assets/media/logos/logo-bank-bca.png',
            BRI: '/assets/media/logos/logo-bank-bri.png',
            BNI: '/assets/media/logos/logo-bank-bno.png',
            BSI: '/assets/media/logos/logo-bank-bsi.png',
            Mandiri: '/assets/media/logos/logo-bank-mandiri.png',
        };
        const paymentBankLogo = computed(() => paymentBankLogos[props.service_request.payment_proof?.bank_name] || null);
        const activitySteps = computed(() => props.service_request.steps
            .filter((step) => step.activities.length > 0)
            .map((step) => ({
                ...step,
                activities: [...step.activities].sort((a, b) => Number(b.id) - Number(a.id)),
            }))
            .sort((a, b) => Number(b.activities[0]?.id || 0) - Number(a.activities[0]?.id || 0)));
        const responseForm = reactive({ message: '', documents: [], external_url: '' });
        const confirmationForm = reactive({ message: '' });
        const responseDocumentError = computed(() => {
            if (props.errors.documents) return props.errors.documents;
            const entry = Object.entries(props.errors).find(([key]) => key.startsWith('documents.'));
            return entry?.[1] || '';
        });

        const syncResponseDocuments = () => {
            responseForm.documents = (responseDropzone.value?.files || []).filter((file) => file.accepted !== false);
        };

        const initResponseDropzone = () => {
            if (responseDropzone.value || !document.querySelector('#response-document-dropzone')) return;

            responseDropzone.value = new Dropzone('#response-document-dropzone', {
                url: '/',
                paramName: 'documents',
                maxFilesize: 20,
                acceptedFiles: '.pdf,.doc,.docx,.zip,.rar',
                accept(file, done) {
                    const totalSize = this.files
                        .filter((currentFile) => currentFile === file || currentFile.accepted !== false)
                        .reduce((total, currentFile) => total + currentFile.size, 0);

                    done(totalSize > 20 * 1024 * 1024 ? 'Total ukuran seluruh dokumen maksimal 20 MB.' : undefined);
                },
                autoProcessQueue: false,
                addRemoveLinks: true,
                dictRemoveFile: 'Hapus',
                dictInvalidFileType: 'Format dokumen tidak didukung.',
                dictFileTooBig: 'Total ukuran seluruh dokumen maksimal 20 MB.',
                init: function () {
                    this.on('addedfile', syncResponseDocuments);
                    this.on('removedfile', syncResponseDocuments);
                    this.on('error', syncResponseDocuments);
                },
            });
        };

        onMounted(() => nextTick(initResponseDropzone));
        onUnmounted(() => {
            responseDropzone.value?.destroy();
            responseDropzone.value = null;
        });

        const submitResponse = () => router.post(`/member/service-requests/${props.service_request.slug}/response`, responseForm, { forceFormData: true });
        const confirmStage = (decision) => router.post(`/member/service-requests/${props.service_request.slug}/confirmation`, {
            decision,
            message: confirmationForm.message,
        }, {
            onStart: () => { isConfirming.value = true; },
            onFinish: () => { isConfirming.value = false; },
            onSuccess: () => {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: decision === 'approve' ? 'Tahap berhasil disetujui.' : 'Permintaan perbaikan berhasil dikirim.',
                    timer: 2000,
                    timerProgressBar: true,
                    showConfirmButton: false,
                });
            },
        });
        const statusLabel = (status) => ({ pending: 'Menunggu', in_review: 'Sedang Diproses', awaiting_confirmation: 'Menunggu Konfirmasi Anda', revision: 'Revisi', completed: 'Selesai', rejected: 'Ditolak' }[status] || status);
        const stepBadge = (status) => ({ pending: 'text-myprimary', in_review: 'text-myinfo', awaiting_confirmation: 'text-myprimary', revision: 'text-mydanger', completed: 'text-mysuccess', rejected: 'text-mydanger' }[status] || 'text-gray-600');
        const activityIndicatorClass = (status) => ({
            pending: 'bg-myprimary text-white',
            in_review: 'bg-myinfo text-white',
            awaiting_confirmation: 'bg-myprimary text-white',
            revision: 'bg-mydanger text-white',
            completed: 'bg-mysuccess text-white',
            rejected: 'bg-mydanger text-white',
        }[status] || 'bg-gray-200 text-gray-700');

        return { activitySteps, paymentBankLogo, responseForm, confirmationForm, isConfirming, responseDocumentError, activePreview, submitResponse, confirmStage, statusLabel, stepBadge, activityIndicatorClass };
    },
};
</script>

<style scoped>
.service-summary-progress {
    border-left: 1px solid var(--bs-gray-300);
}

.service-steps-card {
    position: sticky;
    top: 110px;
}

.service-step {
    position: relative;
    padding-bottom: 1.5rem;
}

.service-step-last {
    padding-bottom: 0;
}

.service-step-number {
    position: relative;
    z-index: 1;
}

.service-step-connector {
    position: absolute;
    top: 35px;
    bottom: 0;
    left: 17.5px;
    width: 2px;
    background-color: var(--bs-gray-300);
    transform: translateX(-50%);
}

.service-step-content {
    min-height: 35px;
}

.service-step-content h4:last-child {
    margin-bottom: 0 !important;
}

.activity-timeline-item {
    position: relative;
    padding-bottom: 1.5rem;
}

.activity-timeline-item-last {
    padding-bottom: 0;
}

.activity-timeline-icon {
    position: relative;
    z-index: 1;
}

.activity-timeline-connector {
    position: absolute;
    top: 39px;
    bottom: -1px;
    left: 20px;
    width: 2px;
    background-color: var(--bs-gray-300);
    transform: translateX(-50%);
}

.activity-message {
    border: 1px solid var(--bs-gray-200);
    background-color: var(--bs-gray-100);
}

.payment-proof-amount {
    border: 1px solid var(--bs-gray-300);
    background: var(--base-color-50);
}

.payment-proof-account {
    border: 1px solid var(--bs-gray-300);
    background: linear-gradient(135deg, #fff7ed 0%, #ffffff 68%);
}

.payment-proof-bank-logo {
    display: block;
    width: auto;
    max-width: 96px;
    height: 28px;
    object-fit: contain;
}

.payment-proof-account-number {
    margin-top: .25rem;
    font-size: clamp(1.35rem, 4vw, 1.8rem);
    line-height: 1.25;
    letter-spacing: .045em;
    overflow-wrap: anywhere;
    font-variant-numeric: tabular-nums;
}

.payment-proof-file {
    border: 1px solid var(--bs-gray-300);
    background: var(--bs-gray-100);
}

.activity-documents .btn {
    max-width: 100%;
}

@media (max-width: 575.98px) {
    .activity-step-header {
        align-items: flex-start !important;
    }

    .activity-timeline-item {
        gap: 0.875rem !important;
    }

    .activity-timeline-icon {
        width: 40px !important;
        height: 40px !important;
    }

    .activity-timeline-connector {
        top: 39px;
        left: 20px;
    }
}

@media (max-width: 991.98px) {
    .service-summary-progress {
        padding-top: 1.5rem;
        border-top: 1px solid var(--bs-gray-300);
        border-left: 0;
    }
}

@media (max-width: 1199.98px) {
    .service-steps-card {
        position: static;
    }
}
</style>
