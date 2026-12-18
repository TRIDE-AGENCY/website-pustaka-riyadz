<template>

    <Head>
        <title>Ajukan Layanan - {{ setting.site_title }}</title>
    </Head>
    <div class="d-flex flex-column gap-6">
        <div>
            <ol class="breadcrumb text-muted fs-6 fw-semibold mb-3">
                <li class="breadcrumb-item pe-3">
                    <Link href="/member/dashboard" class="btn-link-myprimary fw-bolder pe-3">...</Link>
                </li>
                <li class="breadcrumb-item pe-3">
                    <Link href="/member/service-requests" class="btn-link-myprimary fw-bolder pe-3">Layanan</Link>
                </li>
                <li class="breadcrumb-item text-muted">Ajukan</li>
            </ol>
            <h1 class="fw-bolder text-dark mb-0">Pengajuan Layanan</h1>
        </div>
        <form @submit.prevent="submit">
            <div class="card rounded-4 border border-gray-300">
                <div class="card-header p-6 d-flex flex-column m-0 border-bottom border-gray-300"
                    style="min-height: unset;">
                    <h3 class="mb-0 fw-bolder">Informasi Pengajuan</h3>
                </div>
                <div class="card-body p-6">
                    <div class="row g-5">
                        <div class="col-12" :class="selectedService?.packages?.length ? 'col-md-4' : 'col-md-6'">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label required mb-0">Layanan</label>
                                <button v-if="selectedService" type="button"
                                    class="btn btn-link-myprimary p-0 fs-6 fw-bold"
                                    @click="showServiceModal = true">Lihat Layanan</button>
                            </div>
                            <VSelect v-model="form.service_id" :options="services" option-value="id" option-label="name"
                                placeholder="Pilih layanan" :allow-empty="false"
                                :is-invalid="Boolean(errors.service_id)" />
                            <div v-if="errors.service_id" class="text-danger mt-2">{{ errors.service_id }}</div>
                        </div>
                        <div v-if="selectedService?.packages?.length" class="col-12 col-md-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label required mb-0">Paket Layanan</label>
                                <button v-if="selectedPackage" type="button"
                                    class="btn btn-link-myprimary p-0 fs-6 fw-bold"
                                    @click="showPackageModal = true">Lihat Paket</button>
                            </div>
                            <VSelect v-model="form.service_package_id" :options="packageOptions" option-value="id"
                                option-label="label" placeholder="Pilih paket" :allow-empty="false"
                                :is-invalid="Boolean(errors.service_package_id)" />
                            <div v-if="errors.service_package_id" class="text-danger mt-2">{{ errors.service_package_id
                            }}</div>
                        </div>
                        <!-- <div v-if="selectedService" class="col-12">
                    <div class="rounded-4 border border-gray-300 bg-light p-5">
                        <h3 class="fw-bolder fs-5 mb-4">Tahapan {{ selectedService.name }}</h3>
                        <div class="d-flex flex-wrap gap-3">
                            <div v-for="(step, index) in selectedService.workflow_steps" :key="`${selectedService.id}-${index}`" class="d-flex align-items-center gap-2">
                                <span class="w-30px h-30px rounded-pill bg-myprimary-light text-myprimary fw-bolder d-flex flex-center">{{ index + 1 }}</span>
                                <span class="fw-semibold text-dark">{{ step.name }}</span>
                                <i v-if="index < selectedService.workflow_steps.length - 1" class="ri-arrow-right-line text-gray-500"></i>
                            </div>
                        </div>
                    </div>
                </div> -->
                        <div class="col-12" :class="selectedService?.packages?.length ? 'col-md-4' : 'col-md-6'">
                            <label class="form-label">Kategori Naskah</label>
                            <VSelect v-model="form.manuscript_category_id" :options="manuscript_categories"
                                option-value="id" option-label="title" placeholder="Pilih kategori" />
                        </div>
                        <div class="col-12">
                            <label class="form-label required">Judul Buku/Naskah</label>
                            <input v-model="form.title" class="form-control rounded-3 fs-5"
                                placeholder="Masukkan judul buku atau naskah" required />
                            <div v-if="errors.title" class="text-danger mt-2">{{ errors.title }}</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Dokumen Awal</label>
                            <div id="initial-document-dropzone"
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
                            <div v-if="documentError" class="text-danger mt-2">{{ documentError }}</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Link Dokumen (opsional)</label>
                            <input v-model="form.external_url" type="url" class="form-control rounded-3 fs-5"
                                placeholder="https://drive.google.com/..." />
                            <div v-if="errors.external_url" class="text-danger mt-2">{{ errors.external_url }}</div>
                        </div>
                    </div>
                </div>
            </div>
            <div v-if="showPaymentCard" class="card rounded-4 border border-gray-300 mt-6">
                <div class="card-header p-6 d-flex flex-column m-0 border-bottom border-gray-300"
                    style="min-height: unset;">
                    <h3 class="mb-0 fw-bolder required">Bukti Pembayaran</h3>
                </div>
                <div class="card-body p-6">
                    <div class="payment-info-box rounded-3 mb-6">
                        <div v-if="selectedPackage" class="mb-6 mx-n6 mt-n6 p-6 bg-myprimary-lightest border-bottom border-gray-300">
                            <span class="text-dark fw-semibold fs-7">Nominal yang harus ditransfer</span>
                            <div class="text-dark fw-bolder mt-2 fs-2">{{ selectedPackagePrice }}</div>
                        </div>
                        <div v-else-if="!selectedService.packages?.length" 
                            class="mb-6 mx-n6 mt-n6 p-6 bg-myprimary-lightest border-bottom border-gray-300">
                            <p class="text-dark fw-semibold fs-7 mb-3">Biaya layanan perlu dikonfirmasi terlebih
                                dahulu sebelum transfer.</p>
                            <a :href="whatsappCostUrl" target="_blank" rel="noopener noreferrer"
                                class="btn btn-myprimary-filled rounded-3 fs-6">
                                <i class="ri-whatsapp-line fs-4 me-1"></i>
                                <span class="fw-bolder">Konfirmasi Biaya</span>
                            </a>
                        </div>
                        <div class="bank-account-card rounded-3 p-6 pt-4">
                            <div class="d-flex justify-content-between align-items-center gap-4">
                                <div>
                                    <div class="d-flex align-items-center gap-1">
                                        <div class="bank-account-number text-dark fw-bolder">{{ setting.bank_account_number }}</div>
                                        <button style="margin-top: 3px;"
                                            type="button" class="btn btn-icon btn-sm btn-myprimary-ghost rounded-3 flex-shrink-0" title="Salin nomor rekening" aria-label="Salin nomor rekening" @click="copyAccountNumber">
                                            <i class="ri-file-copy-line fs-3"></i>
                                        </button>
                                    </div>
                                    <div class="text-dark fs-7 fw-semibold mt-1">{{ setting.bank_account_name }}</div>
                                </div>
                                <img v-if="bankLogo" :src="bankLogo" :alt="`Logo ${setting.bank_name}`" class="payment-bank-logo" />
                            </div>
                        </div>
                    </div>
                    <div id="payment-proof-dropzone"
                        class="dropzone border-dashed border-myprimary rounded-3 p-5 text-center"
                        :class="{ 'payment-proof-disabled': selectedService.packages?.length && !selectedPackage, 'is-invalid': errors.payment_proof }">
                        <div class="dz-message needsclick flex-column text-center gap-4 p-3">
                            <i class="ri-bank-card-line text-myprimary fs-3x"></i>
                            <div>
                                <h4 class="fs-6 fw-bolder text-gray-900 mb-2">Jatuhkan bukti pembayaran
                                    di sini / klik untuk mengunggah.</h4>
                                <span class="fs-7 fw-semibold text-gray-500">JPG, PNG, WEBP, atau PDF •
                                    Maks. 10 MB</span>
                            </div>
                        </div>
                    </div>
                    <div v-if="form.payment_proof" class="text-gray-600 fs-7 mt-2">{{
                        form.payment_proof.name }}</div>
                    <div v-if="errors.payment_proof" class="text-danger mt-2">{{ errors.payment_proof }}
                    </div>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-3 mt-6">
                <!-- <Link href="/member/service-requests" class="btn btn-mytertiary-tinted rounded-3 fw-bolder">Batal</Link> -->
                <button class="btn btn-myprimary-filled rounded-3 fw-bolder" type="submit">Kirim Pengajuan</button>
            </div>
        </form>
    </div>
    <div v-if="showServiceModal && selectedService" class="modal fade show d-block" tabindex="-1" role="dialog"
        aria-modal="true" @click.self="showServiceModal = false">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable px-6 mw-600px mx-auto" role="document">
            <div class="modal-content rounded-4">
                <div class="modal-body p-2 position-relative">
                    <button type="button"
                        class="btn btn-icon btn-lg btn-mydark position-absolute top-0 end-0 m-4 rounded-circle z-index-3"
                        aria-label="Tutup" @click="showServiceModal = false">
                        <i class="ri-close-large-line text-white fs-1"></i>
                    </button>
                    <div v-if="selectedService.image" class="ratio ratio-4x3 rounded-3 overflow-hidden">
                        <img :src="selectedService.image" :alt="selectedService.name"
                            class="img-fluid object-fit-cover w-100 h-100">
                    </div>
                    <div class="p-6 pt-8">
                        <h2 class="fs-2x text-dark fw-bolder mb-3">{{ selectedService.name }}</h2>
                        <p class="text-gray-600 fs-5 fw-semibold lh-lg mb-0">{{ selectedService.short_description ||
                            'Detail singkat layanan belum tersedia.' }}</p>

                        <div v-if="selectedServiceSections.length"
                            class="d-flex align-items-center gap-5 mb-6 mt-7 pt-7 border-top border-gray-300">
                            <i
                                class="ri-service-fill p-3 rounded-pill bg-myprimary-light fs-2x text-myprimary fs-2"></i>
                            <div>
                                <h2 class="text-dark fw-bolder fs-3 mb-2">Informasi Layanan</h2>
                                <span class="text-gray-600 fs-5 fw-semibold">Lihat apa saja yang bisa kamu
                                    dapatkan.</span>
                            </div>
                        </div>
                        <div v-if="selectedServiceSections.length" class="ps-18 ps-md-20">
                            <div class="d-flex flex-column gap-6">
                                <article v-for="(section, index) in selectedServiceSections"
                                    :key="section.title || index" class="border border-gray-300 rounded-3 p-5">
                                    <h4 class="text-dark fw-bolder fs-3 mb-4">{{ section.title }}</h4>
                                    <p v-if="section.type === 'text' && section.content"
                                        class="text-gray-600 mt-n1 fs-5 fw-semibold lh-lg mb-0">{{ section.content }}
                                    </p>
                                    <div v-else-if="section.type !== 'text' && section.items.length"
                                        class="d-flex flex-column gap-2">
                                        <div v-for="item in section.items" :key="item"
                                            class="d-flex align-items-start gap-2">
                                            <i class="ri-checkbox-circle-fill text-myprimary fs-3"></i>
                                            <span class="fs-5 text-gray-600 fw-semibold">{{ item }}</span>
                                        </div>
                                    </div>
                                    <p v-else class="text-gray-600 mt-n1 fs-5 fw-semibold lh-lg mb-0">Konten belum
                                        tersedia.</p>
                                </article>
                            </div>
                        </div>

                        <div v-if="selectedService.starting_price"
                            class="d-flex align-items-center gap-5 mt-7 pt-7 border-top border-gray-300">
                            <i
                                class="ri-price-tag-3-fill p-3 rounded-pill bg-myprimary-light fs-2x text-myprimary fs-2"></i>
                            <div>
                                <span class="text-gray-600 fs-5 fw-semibold">Harga Layanan</span>
                                <h2 class="text-dark fw-bolder fs-3 mt-2 mb-0">{{ selectedService.starting_price }}</h2>
                            </div>
                        </div>
                        <div v-if="selectedServicePackages.length"
                            class="d-flex align-items-center gap-5 mb-6 mt-7 pt-7 border-top border-gray-300">
                            <i
                                class="ri-price-tag-3-fill p-3 rounded-pill bg-myprimary-light fs-2x text-myprimary fs-2"></i>
                            <div>
                                <h2 class="text-dark fw-bolder fs-3 mb-2">Paket Layanan</h2>
                                <span class="text-gray-600 fs-5 fw-semibold">Sesuaikan dengan kebutuhanmu.</span>
                            </div>
                        </div>
                        <div v-if="selectedServicePackages.length" class="ps-18 ps-md-20">
                            <div class="d-flex flex-column gap-6">
                                <article v-for="servicePackage in selectedServicePackages" :key="servicePackage.id"
                                    class="border border-gray-300 rounded-3 p-5">
                                    <div class="d-flex align-items-start justify-content-between gap-4">
                                        <div>
                                            <h4 class="text-dark fw-bolder fs-4 mb-2">{{ servicePackage.name }}</h4>
                                            <span v-if="servicePackage.recommendation"
                                                class="text-gray-600 fs-5 fw-semibold">{{ servicePackage.recommendation
                                                }}</span>
                                        </div>
                                        <strong class="text-dark fw-bolder fs-4 text-end">{{
                                            formatServicePackagePrice(servicePackage.price) }}</strong>
                                    </div>
                                    <div v-if="servicePackage.features.length" class="mt-4 d-flex flex-column gap-2">
                                        <div v-for="(feature, index) in servicePackage.features" :key="index"
                                            class="fs-5 text-gray-600 fw-semibold">{{ feature }}</div>
                                    </div>
                                </article>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div v-if="showServiceModal" class="modal-backdrop fade show" @click="showServiceModal = false"></div>
    <div v-if="showPackageModal && selectedPackage" class="modal fade show d-block" tabindex="-1" role="dialog"
        aria-modal="true" @click.self="showPackageModal = false">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable px-6 mw-600px mx-auto" role="document">
            <div class="modal-content rounded-4 shadow">
                <div class="modal-body p-6 p-md-8">
                    <div class="d-flex justify-content-between align-items-start gap-4 mb-3">
                        <h2 class="text-dark fw-bolder fs-2 mb-0">{{ selectedPackage.name }}</h2>
                        <button type="button"
                            class="btn btn-icon btn-sm btn-light me-n4 mt-n4 rounded-circle flex-shrink-0"
                            aria-label="Tutup" @click="showPackageModal = false">
                            <i class="ri-close-large-line fs-3"></i>
                        </button>
                    </div>
                    <div class="d-flex flex-column">
                        <div>
                            <strong class="d-block text-dark fw-bolder fs-1 mt-1">{{ selectedPackagePrice }}</strong>
                        </div>
                        <div v-if="selectedPackage.recommendation">
                            <p class="text-gray-600 fs-5 fw-semibold mb-0 mt-2">{{ selectedPackage.recommendation }}</p>
                        </div>
                    </div>
                    <div v-if="selectedPackageFeatures.length"
                        class="d-flex flex-column gap-3 mt-5 pt-5 border-top border-gray-300">
                        <h3 class="text-dark fw-bolder fs-3 mb-1">Paket Layanan</h3>
                        <div class="package-feature-list text-gray-600 fs-5 fw-semibold">
                            <div v-for="(feature, index) in selectedPackageFeatures" :key="index">{{ feature }}</div>
                        </div>
                    </div>
                    <div v-else class="mt-5 pt-5 border-top border-gray-300">
                        <h3 class="text-dark fw-bolder fs-4 mb-2">Daftar Fasilitas / Fitur</h3>
                        <p class="text-gray-600 fs-6 mb-0">Fasilitas paket belum tersedia.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div v-if="showPackageModal" class="modal-backdrop fade show" @click="showPackageModal = false"></div>
</template>

<script>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import Dropzone from 'dropzone';
import Swal from 'sweetalert2';
import LayoutMember from '../../../Layouts/Member.vue';
import VSelect from '../../../Components/Admin/VSelect.vue';
export default {
    layout: LayoutMember,
    components: { Head, Link, VSelect },
    props: { setting: Object, services: Array, manuscript_categories: Array, errors: Object },
    setup(props) {
        const documentDropzone = ref(null);
        const paymentProofDropzone = ref(null);
        const showServiceModal = ref(false);
        const showPackageModal = ref(false);
        const params = new URL(document.location).searchParams;
        const form = reactive({
            service_id: '',
            service_package_id: '',
            manuscript_category_id: params.get('manuscript_category_id') || '',
            title: '',
            documents: [],
            external_url: '',
            payment_proof: null,
        });
        const selectedService = computed(() => props.services.find((service) => service.id === Number(form.service_id)) || null);
        const packageOptions = computed(() => (selectedService.value?.packages || []).map((pkg) => ({
            id: pkg.id,
            label: `${pkg.name} · ${String(pkg.price).startsWith('Rp') ? pkg.price : `Rp ${pkg.price}`}`,
        })));
        const selectedPackage = computed(() => (selectedService.value?.packages || []).find((pkg) => String(pkg.id) === String(form.service_package_id)) || null);
        const showPaymentCard = computed(() => Boolean(selectedService.value && (
            !selectedService.value.packages?.length || selectedPackage.value
        )));
        const bankLogos = {
            BCA: '/assets/media/logos/logo-bank-bca.png',
            BRI: '/assets/media/logos/logo-bank-bri.png',
            BNI: '/assets/media/logos/logo-bank-bno.png',
            BSI: '/assets/media/logos/logo-bank-bsi.png',
            Mandiri: '/assets/media/logos/logo-bank-mandiri.png',
        };
        const bankLogo = computed(() => bankLogos[props.setting?.bank_name] || null);
        const selectedPackageIndex = computed(() => (selectedService.value?.packages || []).findIndex((pkg) => String(pkg.id) === String(form.service_package_id)) + 1);
        const selectedPackagePrice = computed(() => selectedPackage.value
            ? `${String(selectedPackage.value.price).startsWith('Rp') ? '' : 'Rp '}${selectedPackage.value.price}`
            : '');
        const selectedPackageFeatures = computed(() => {
            const features = selectedPackage.value?.features;
            const items = Array.isArray(features) ? features : String(features || '').split(/\r?\n/).filter(Boolean);
            return items.map((feature) => String(feature).trim()).filter(Boolean);
        });
        const normalizeListItems = (value) => {
            if (Array.isArray(value)) return value.map((item) => String(item).trim()).filter(Boolean);
            if (typeof value === 'string') return value.split(/\r?\n/).map((item) => item.trim()).filter(Boolean);
            return [];
        };
        const selectedServiceSections = computed(() => (selectedService.value?.sections || []).filter(Boolean).map((section, index) => {
            if (typeof section === 'string') return { title: `Konten ${index + 1}`, type: 'text', content: section, items: [] };
            const items = normalizeListItems(section?.items || (section?.type === 'list' || section?.type === 'steps' ? section?.content : []));
            const type = ['text', 'list', 'steps'].includes(section?.type) ? section.type : (items.length ? 'list' : 'text');
            return {
                title: section?.title || section?.heading || section?.name || `Konten ${index + 1}`,
                type,
                content: typeof section?.content === 'string' ? section.content : (section?.description || ''),
                items: type === 'text' ? [] : items,
            };
        }));
        const selectedServicePackages = computed(() => (selectedService.value?.packages || []).map((pkg) => ({
            ...pkg,
            features: normalizeListItems(pkg.features),
        })));
        const formatServicePackagePrice = (price) => String(price || '').startsWith('Rp') ? price : `Rp ${price}`;
        const whatsappCostUrl = computed(() => {
            const number = String(props.setting?.whatsapp || '').replace(/\D/g, '');
            const phone = number.startsWith('0') ? `62${number.slice(1)}` : number.startsWith('62') ? number : `62${number}`;
            const message = encodeURIComponent(`Halo Admin, saya ingin konfirmasi biaya untuk layanan ${selectedService.value?.name || ''}${form.title ? ` dengan judul naskah ${form.title}` : ''} sebelum melakukan pembayaran.`);
            return `https://wa.me/${phone}?text=${message}`;
        });
        const copyAccountNumber = async () => {
            try {
                await navigator.clipboard.writeText(String(props.setting?.bank_account_number || ''));
                await Swal.fire({ icon: 'success', title: 'Berhasil disalin', text: 'Nomor rekening berhasil disalin.', timer: 1600, showConfirmButton: false });
            } catch {
                await Swal.fire({ icon: 'error', title: 'Gagal menyalin', text: 'Silakan salin nomor rekening secara manual.' });
            }
        };
        watch(() => form.service_id, () => {
            form.service_package_id = '';
            form.payment_proof = null;
            paymentProofDropzone.value?.removeAllFiles(true);
        });
        watch(() => form.service_package_id, (value) => {
            if (!value) showPackageModal.value = false;
            form.payment_proof = null;
            paymentProofDropzone.value?.removeAllFiles(true);
        });
        const documentError = computed(() => {
            if (props.errors.documents) return props.errors.documents;
            const entry = Object.entries(props.errors).find(([key]) => key.startsWith('documents.'));
            return entry?.[1] || '';
        });

        const syncDocuments = () => {
            form.documents = (documentDropzone.value?.files || []).filter((file) => file.accepted !== false);
        };

        const initDocumentDropzone = () => {
            if (documentDropzone.value || !document.querySelector('#initial-document-dropzone')) return;

            documentDropzone.value = new Dropzone('#initial-document-dropzone', {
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
                    this.on('addedfile', syncDocuments);
                    this.on('removedfile', syncDocuments);
                    this.on('error', syncDocuments);
                },
            });
        };

        const initPaymentProofDropzone = () => {
            if (paymentProofDropzone.value || !document.querySelector('#payment-proof-dropzone')) return;

            paymentProofDropzone.value = new Dropzone('#payment-proof-dropzone', {
                url: '/',
                paramName: 'payment_proof',
                maxFiles: 1,
                maxFilesize: 10,
                acceptedFiles: '.jpg,.jpeg,.png,.webp,.pdf',
                autoProcessQueue: false,
                addRemoveLinks: true,
                dictRemoveFile: 'Hapus',
                dictInvalidFileType: 'Format bukti pembayaran tidak didukung.',
                dictFileTooBig: 'Ukuran bukti pembayaran maksimal 10 MB.',
                dictMaxFilesExceeded: 'Unggah satu file bukti pembayaran saja.',
                accept(file, done) {
                    if (selectedService.value?.packages?.length && !selectedPackage.value) {
                        done('Pilih paket layanan terlebih dahulu.');
                        return;
                    }
                    form.payment_proof = file;
                    done();
                },
                init: function () {
                    this.on('removedfile', (file) => {
                        if (form.payment_proof === file) form.payment_proof = null;
                    });
                    this.on('error', (file) => {
                        if (form.payment_proof === file) form.payment_proof = null;
                    });
                },
            });
        };

        watch(showPaymentCard, async (isVisible) => {
            if (paymentProofDropzone.value) {
                paymentProofDropzone.value.destroy();
                paymentProofDropzone.value = null;
            }
            form.payment_proof = null;
            if (isVisible) {
                await nextTick();
                initPaymentProofDropzone();
            }
        });

        onMounted(() => nextTick(() => {
            initDocumentDropzone();
            initPaymentProofDropzone();
        }));
        onUnmounted(() => {
            documentDropzone.value?.destroy();
            documentDropzone.value = null;
            paymentProofDropzone.value?.destroy();
            paymentProofDropzone.value = null;
        });

        const submit = () => {
            if (!form.payment_proof) {
                Swal.fire({ icon: 'error', title: 'Bukti pembayaran wajib', text: 'Unggah bukti pembayaran sebelum mengirim pengajuan.' });
                return;
            }
            router.post('/member/service-requests', form, { forceFormData: true });
        };
        return { form, selectedService, packageOptions, selectedPackage, showPaymentCard, bankLogo, selectedPackageIndex, selectedPackagePrice, selectedPackageFeatures, selectedServiceSections, selectedServicePackages, formatServicePackagePrice, whatsappCostUrl, copyAccountNumber, showServiceModal, showPackageModal, documentError, submit };
    },
};
</script>

<style scoped>
.package-modal-number {
    width: 56px;
    height: 56px;
    flex: 0 0 56px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: #fff0db;
    color: #f97316;
    font-size: 1.5rem;
    font-weight: 700;
}

.package-feature-list {
    display: flex;
    flex-direction: column;
    gap: .55rem;
}

.payment-bank-logo {
    display: block;
    width: auto;
    max-width: 96px;
    height: 28px;
    object-fit: contain;
}

.bank-account-card {
    border: 1px solid var(--base-color-500);
    background: linear-gradient(135deg, #fff7ed 0%, #ffffff 68%);
}

.bank-account-number {
    margin-top: .25rem;
    font-size: clamp(1.35rem, 4vw, 1.8rem);
    line-height: 1.25;
    letter-spacing: .045em;
    overflow-wrap: anywhere;
}

.payment-proof-disabled {
    opacity: .55;
}
</style>
