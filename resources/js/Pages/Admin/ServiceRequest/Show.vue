<template>
    <Head><title>{{ service_request.title }} - Admin {{ setting.site_title }}</title></Head>
    <div class="app-main flex-column flex-row-fluid" id="kt_app_main">
        <div class="d-flex flex-column flex-column-fluid">
            <div class="app-toolbar py-7 py-lg-8">
                <div class="app-container container-xxl">
                    <Link href="/admin/service-requests" class="btn-link-myprimary fw-bolder mb-3 d-inline-block">Kembali</Link>
                    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-4">
                        <div>
                            <h1 class="fw-bolder text-dark mb-2">{{ service_request.title }}</h1>
                            <div class="d-flex flex-wrap gap-3"><span>{{ service_request.request_number }}</span>
                                <!-- <span :class="service_request.status_badge" class="badge rounded-3">{{ service_request.status_label }}</span>
                                <span class="badge badge-light-dark rounded-3">{{ service_request.current_stage }}</span> -->
                            </div>
                        </div>
                        <div class="text-lg-end"><div class="fw-bolder fs-5 mb-1 text-dark">{{ service_request.user.name }}</div><div class="text-gray-600">{{ service_request.user.email }} {{ service_request.user.phone ? `- ${service_request.user.phone}` : '' }}</div></div>
                    </div>
                </div>
            </div>

            <div class="app-content flex-column-fluid">
                <div class="app-container container-xxl px-0">
                    <div class="row g-6">
                        <div class="col-12 col-xl-4">
                            <form class="card rounded-4 border border-gray-300 mb-6" @submit.prevent="updateStage">
                                <div class="card-header p-6 border-bottom border-gray-300" style="min-height: unset;"><h3 class="fw-bolder mb-0">Review Tahap {{ service_request.current_stage }}</h3></div>
                                <div class="card-body p-6">
                                    <div v-if="isWaitingMember" class="bg-myprimary-light text-myprimary px-6 py-4 mx-n6 mb-6 mt-n6 fs-6 fw-bold border-0">Tahap sedang menunggu perbaikan dari member.</div>
                                    <div v-if="isAwaitingConfirmation" class="bg-myprimary-light text-myprimary px-6 py-4 mx-n6 mb-6 mt-n6 fs-6 fw-bold border-0">Tahap sedang menunggu konfirmasi penyelesaian dari member.</div>
                                    <div v-if="isCompleted" class="bg-mysuccess-light text-mysuccess px-6 py-4 mx-n6 mb-6 mt-n6 fs-6 fw-bold border-0">Seluruh tahapan pengajuan sudah selesai.</div>
                                    <label class="form-label required">Status Tahap</label>
                                    <VSelect v-model="form.status" :options="statusOptions" :disabled="isLocked"
                                        :allow-empty="false" :searchable="false" :is-invalid="Boolean(errors.status)" />
                                    <div v-if="errors.status" class="text-danger fs-8 mb-5">{{ errors.status }}</div>
                                    <label class="form-label mt-5">Catatan Admin</label>
                                    <textarea v-model="form.message" :disabled="isLocked" rows="4" class="form-control rounded-3 fs-5 mb-5" placeholder="Catatan opsional untuk member"></textarea>
                                    <div v-show="form.status === 'in_review'"
                                        class="mb-5">
                                        <label class="form-label">Estimasi Waktu Selesai</label>
                                        <input ref="estimatedCompletionInput" :value="form.estimated_completion_at" :disabled="isLocked" type="text"
                                            class="form-control rounded-3 fs-5" placeholder="Pilih estimasi tanggal selesai"
                                            :class="{ 'is-invalid': errors.estimated_completion_at }" />
                                        <div v-if="errors.estimated_completion_at" class="text-danger fs-8 mt-2">{{ errors.estimated_completion_at }}</div>
                                    </div>
                                    <div class="row g-4 mb-5">
                                        <div v-if="!isLocked" class="col-12">
                                            <div class="d-flex align-items-center justify-content-between gap-3 mb-2">
                                                <label class="form-label mb-0">Dokumen</label>
                                                <div ref="documentAccessMenu" class="document-access-menu position-relative flex-shrink-0">
                                                    <button type="button" class="btn btn-link p-0 fs-6 btn-link-myprimary form-label mb-0 d-flex align-items-center gap-1 fw-bold me-n2"
                                                        :aria-expanded="isDocumentAccessOpen" @click="isDocumentAccessOpen = !isDocumentAccessOpen">
                                                        {{ selectedDocumentAccessLabel }}
                                                        <i class="ri-arrow-down-s-line fs-4" aria-hidden="true"></i>
                                                    </button>
                                                    <div v-if="isDocumentAccessOpen" class="document-access-options d-flex flex-column gap-1 position-absolute end-0 mt-2 bg-white border border-gray-300 rounded-3 shadow-soft p-2">
                                                        <button v-for="option in documentAccessOptions" :key="option.value" type="button"
                                                            class="document-access-option btn btn-sm w-100 text-start fs-6 rounded-2"
                                                            :class="form.document_access === option.value ? 'text-myprimary fw-bolder bg-myprimary-light' : 'btn-mytertiary-ghost'"
                                                            @click="selectDocumentAccess(option.value)">
                                                            {{ option.label }}
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                            <div id="admin-document-dropzone"
                                                class="dropzone border-dashed border-myprimary rounded-3 p-5 text-center">
                                                <div class="dz-message needsclick flex-column text-center gap-4 p-4">
                                                    <i class="ri-file-upload-line text-myprimary fs-2x"></i>
                                                    <div>
                                                        <h4 class="fs-6 fw-bolder text-gray-900 mb-2">Jatuhkan dokumen di sini / klik untuk mengunggah.</h4>
                                                <span class="fs-8 fw-semibold text-gray-500">PDF, Word, ZIP, RAR, atau gambar • Bisa lebih dari 1 file • Total maksimal 20 MB</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div v-if="documentError" class="text-danger fs-8 mt-2">{{ documentError }}</div>
                                        </div>
                                        <!-- <div class="col-12"><input v-model="form.document_name" :disabled="isLocked" class="form-control rounded-3 fs-5" placeholder="Nama link dokumen (opsional)" /></div> -->
                                        <div class="col-12"><input v-model="form.external_url" :disabled="isLocked" type="url" class="form-control rounded-3 fs-5" placeholder="Link dokumen (opsional)" /></div>
                                    </div>
                                    <p class="text-gray-600 fs-8">Setiap update otomatis tercatat pada tahap dan dikirim sebagai notifikasi kepada member.</p>
                                    <button :disabled="isLocked" class="btn btn-myprimary-filled rounded-3 fw-bolder w-100">Update Tahapan</button>
                                </div>
                            </form>

                            <div class="card rounded-4 border border-gray-300">
                                <div class="card-header p-6 border-bottom border-gray-300" style="min-height: unset;">
                                    <div>
                                        <h3 class="fw-bolder mb-1">Tahapan Layanan</h3>
                                        <p class="text-gray-600 fs-7 mb-0">Urutan proses pengajuan member.</p>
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
                                                class="fw-bold fs-7 align-self-start" :class="stepBadge(step.status)">
                                                {{ step.status_label }}
                                            </span>
                                            <p v-if="step.description" class="text-gray-600 fs-8 mb-0 mt-2">{{ step.description }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-xl-8">
                            <div v-if="service_request.payment_proof?.url" class="card rounded-4 border border-gray-300 overflow-hidden mb-6">
                                <div class="card-body p-6">
                                    <div class="row g-6 align-items-center">
                                        <div class="col-12 col-lg-8">
                                            <div class="d-flex align-items-center gap-4">
                                                <div class="min-w-0">
                                                    <h3 class="fw-bolder text-dark mb-2 text-break">Bukti Pembayaran</h3>
                                                    <p class="text-gray-600 fs-7 mb-0">Bukti transfer untuk pengajuan layanan ini.</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-12 col-lg-4 d-flex justify-content-end">
                                            <a :href="service_request.payment_proof.url" class="btn btn-myprimary-tinted fs-6 rounded-3 fw-bolder flex-shrink-0" target="_blank" rel="noopener noreferrer">
                                                <i class="ri-download-line fs-4 me-1"></i>Unduh Bukti
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div v-for="step in activitySteps" :key="`activities-${step.position}`" class="card activity-step-card rounded-4 border border-gray-300 mb-6 overflow-hidden">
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
                                                    <span class="fs-5 fw-bolder text-dark" style="margin-bottom: 2px">{{ activity.author }}</span>
                                                    <span v-if="activity.new_status" class="fw-bold fs-7" :class="stepBadge(activity.new_status)">{{ statusLabel(activity.new_status) }}</span>
                                                </div>
                                                <span class="text-gray-500 fs-7 flex-shrink-0">{{ activity.created_at }}</span>
                                            </div>
                                            <div v-if="activity.message" class="mt-4">
                                                <p class="text-gray-700 fs-5 mb-0 text-break">{{ activity.message }}</p>
                                            </div>
                                            <div v-if="activity.documents.length" class="activity-documents d-flex flex-wrap mt-4 gap-2">
                                                <a v-for="document in activity.documents" :key="document.uuid" :href="document.url"
                                                    target="_blank" rel="noopener noreferrer"
                                                    class="btn btn-sm btn-mytertiary-tinted rounded-3 mw-100 d-inline-flex align-items-center gap-1">
                                                    <i :class="document.is_external ? 'ri-external-link-line' : 'ri-download-line'" class="flex-shrink-0"></i>
                                                    <span class="text-truncate-1 fw-bolder">{{ document.name }}</span>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import LayoutAdmin from '../../../Layouts/Admin.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, onUnmounted, reactive, ref } from 'vue';
import Dropzone from 'dropzone';
import Swal from 'sweetalert2';
import VSelect from '../../../Components/Admin/VSelect.vue';

export default {
    layout: LayoutAdmin,
    components: { Head, Link, VSelect },
    props: { setting: Object, service_request: Object, statuses: Object, errors: Object },
    setup(props) {
        const documentDropzone = ref(null);
        const estimatedCompletionInput = ref(null);
        const documentAccessMenu = ref(null);
        const isDocumentAccessOpen = ref(false);
        const currentStep = props.service_request.steps.find((step) => step.name === props.service_request.current_stage);
        const form = reactive({ status: props.service_request.status, message: '', estimated_completion_at: currentStep?.estimated_completion_at || '', document_name: '', document_access: 'download', documents: [], external_url: '' });
        const activitySteps = computed(() => props.service_request.steps
            .filter((step) => step.activities.length > 0)
            .map((step) => ({
                ...step,
                activities: [...step.activities].sort((a, b) => Number(b.id) - Number(a.id)),
            }))
            .sort((a, b) => Number(b.activities[0]?.id || 0) - Number(a.activities[0]?.id || 0)));
        const isWaitingMember = computed(() => ['revision', 'rejected'].includes(props.service_request.status));
        const isAwaitingConfirmation = computed(() => props.service_request.awaiting_member_confirmation);
        const isCompleted = computed(() => props.service_request.status === 'completed');
        const isLocked = computed(() => isWaitingMember.value || isAwaitingConfirmation.value || isCompleted.value);
        const statusOptions = computed(() => Object.entries(props.statuses).map(([value, label]) => ({ value, label })));
        const documentAccessOptions = [
            { value: 'download', label: 'Bisa diunduh' },
            { value: 'preview', label: 'Hanya preview' },
        ];
        const selectedDocumentAccessLabel = computed(() => documentAccessOptions.find((option) => option.value === form.document_access)?.label || 'Bisa diunduh');
        let estimatedCompletionPicker = null;
        const documentError = computed(() => {
            if (props.errors.documents) return props.errors.documents;
            const entry = Object.entries(props.errors).find(([key]) => key.startsWith('documents.'));
            return entry?.[1] || '';
        });

        const syncDocuments = () => {
            form.documents = (documentDropzone.value?.files || []).filter((file) => file.accepted !== false);
        };

        const initDocumentDropzone = () => {
            if (isLocked.value || documentDropzone.value || !document.querySelector('#admin-document-dropzone')) return;

            documentDropzone.value = new Dropzone('#admin-document-dropzone', {
                url: '/',
                paramName: 'documents',
                maxFilesize: 20,
                acceptedFiles: '.pdf,.doc,.docx,.zip,.rar,.jpg,.jpeg,.png,.webp',
                accept(file, done) {
                    const extension = file.name.split('.').pop().toLowerCase();
                    if (form.document_access === 'preview' && !['pdf', 'jpg', 'jpeg', 'png', 'webp'].includes(extension)) {
                        done('Mode hanya preview mendukung PDF atau gambar (JPG, PNG, WEBP).');
                        return;
                    }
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
                    this.on('addedfile', syncDocuments);
                    this.on('removedfile', syncDocuments);
                    this.on('error', syncDocuments);
                },
            });
        };

        const closeDocumentAccessMenu = (event) => {
            if (!documentAccessMenu.value?.contains(event.target)) isDocumentAccessOpen.value = false;
        };
        const selectDocumentAccess = (value) => {
            form.document_access = value;
            isDocumentAccessOpen.value = false;
        };

        onMounted(() => {
            nextTick(initDocumentDropzone);
            document.addEventListener('click', closeDocumentAccessMenu);
            if (window.flatpickr && estimatedCompletionInput.value) {
                estimatedCompletionPicker = window.flatpickr(estimatedCompletionInput.value, {
                    dateFormat: 'Y-m-d',
                    altInput: true,
                    altFormat: 'j F Y',
                    defaultDate: form.estimated_completion_at || null,
                    minDate: 'today',
                    disableMobile: true,
                    locale: {
                        firstDayOfWeek: 1,
                        weekdays: {
                            shorthand: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
                            longhand: ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'],
                        },
                        months: {
                            shorthand: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                            longhand: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
                        },
                    },
                    onChange: (_, dateString) => {
                        form.estimated_completion_at = dateString;
                    },
                });
            }
        });
        onUnmounted(() => {
            document.removeEventListener('click', closeDocumentAccessMenu);
            estimatedCompletionPicker?.destroy();
            documentDropzone.value?.destroy();
            documentDropzone.value = null;
        });

        const updateStage = () => router.post(`/admin/service-requests/${props.service_request.slug}`, { ...form, _method: 'PUT' }, {
            forceFormData: true,
            onSuccess: () => {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: 'Update tahap berhasil disimpan.',
                    timer: 2000,
                    timerProgressBar: true,
                    showConfirmButton: false,
                });
            },
        });
        const statusLabel = (status) => ({ pending: 'Menunggu', in_review: 'Sedang Diproses', awaiting_confirmation: 'Menunggu Konfirmasi Member', revision: 'Revisi', completed: 'Selesai', rejected: 'Ditolak' }[status] || status);
        const stepBadge = (status) => ({ pending: 'text-myprimary', in_review: 'text-myinfo', awaiting_confirmation: 'text-myprimary', revision: 'text-mydanger', completed: 'text-mysuccess', rejected: 'text-mydanger' }[status] || 'text-gray-600');
        const activityIndicatorClass = (status) => ({
            pending: 'bg-myprimary text-white',
            in_review: 'bg-myinfo text-white',
            awaiting_confirmation: 'bg-myprimary text-white',
            revision: 'bg-mydanger text-white',
            completed: 'bg-mysuccess text-white',
            rejected: 'bg-mydanger text-white',
        }[status] || 'bg-gray-200 text-gray-700');

        return { form, activitySteps, isWaitingMember, isAwaitingConfirmation, isCompleted, isLocked, statusOptions, documentAccessOptions, selectedDocumentAccessLabel, documentAccessMenu, estimatedCompletionInput, isDocumentAccessOpen, selectDocumentAccess, documentError, updateStage, statusLabel, stepBadge, activityIndicatorClass };
    },
};
</script>

<style scoped>
.service-step {
    position: relative;
    padding-bottom: 1.5rem;
}

.document-access-options d-flex flex-column gap-1 {
    z-index: 20;
    min-width: 190px;
}

.document-access-option {
    white-space: nowrap;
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
</style>
