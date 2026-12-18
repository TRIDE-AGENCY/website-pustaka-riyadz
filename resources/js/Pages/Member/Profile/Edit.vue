<template>
    <Head><title>Profil Saya - {{ setting.site_title }}</title></Head>

    <div class="d-flex flex-column gap-6">
        <div>
            <ol class="breadcrumb text-muted fs-6 fw-semibold mb-3">
                <li class="breadcrumb-item pe-3">
                    <Link href="/member/dashboard" class="btn-link-myprimary fw-bolder pe-3">Dashboard</Link>
                </li>
                <li class="breadcrumb-item text-muted">Akun</li>
            </ol>
            <h1 class="fw-bolder text-dark mb-0">Profil Saya</h1>
        </div>

        <form @submit.prevent="submit">
            <div class="card rounded-4 border border-gray-300">
                <div class="row align-items-start m-0">
                    <div class="col-12 col-md-4 col-xl-3 p-0">
                        <div class="card-header p-6 d-flex flex-column m-0 border-0" style="min-height: unset;">
                            <h3 class="mb-0 fw-bolder">Informasi Pribadi</h3>
                            <p class="fs-5 d-none d-md-block text-gray-600 mt-3 mb-0 fw-normal">
                                Mengelola data dasar dan identitas pribadi Anda
                            </p>
                        </div>
                    </div>
                    <div class="d-md-none border-bottom border-gray-300"></div>
                    <div class="col-12 col-md-8 col-xl-9 card-body p-6">
                        <div class="row g-5">
                            <div class="col-12 col-lg-6 fv-row">
                                <label class="form-label required fs-6">Nama Lengkap</label>
                                <input v-model="form.name" class="form-control rounded-3 fs-5"
                                    placeholder="Masukkan nama lengkap..." required :class="{ 'is-invalid': errors.name }" />
                                <div v-if="errors.name" class="text-mydanger mt-2">{{ errors.name }}</div>
                            </div>
                            <div class="col-12 col-lg-6 fv-row">
                                <label class="form-label required fs-6">Alamat Email</label>
                                <input v-model="form.email" type="email" class="form-control rounded-3 fs-5"
                                    placeholder="Masukkan alamat email..." required :class="{ 'is-invalid': errors.email }" />
                                <div v-if="errors.email" class="text-mydanger mt-2">{{ errors.email }}</div>
                            </div>
                            <div class="col-12 col-lg-6 fv-row">
                                <label class="form-label fs-6">No. Telepon</label>
                                <input v-model="form.phone" type="text" inputmode="numeric" pattern="[0-9]*"
                                    maxlength="30" class="form-control rounded-3 fs-5"
                                    placeholder="Masukkan nomor telepon..." :class="{ 'is-invalid': errors.phone }"
                                    @input="sanitizePhone" />
                                <div v-if="errors.phone" class="text-mydanger mt-2">{{ errors.phone }}</div>
                            </div>
                            <div class="col-12 col-lg-6 fv-row">
                                <label class="form-label fs-6">NIK</label>
                                <input v-model="form.nik" class="form-control rounded-3 fs-5"
                                    placeholder="Masukkan NIK..." :class="{ 'is-invalid': errors.nik }" />
                            </div>
                            <div class="col-12 col-lg-6 fv-row">
                                <label class="form-label fs-6">Tempat Lahir</label>
                                <input v-model="form.birth_place" class="form-control rounded-3 fs-5"
                                    placeholder="Masukkan tempat lahir..." :class="{ 'is-invalid': errors.birth_place }" />
                            </div>
                            <div class="col-12 col-lg-6 fv-row">
                                <label class="form-label fs-6">Tanggal Lahir</label>
                                <input ref="birthDateInput" v-model="form.birth_date" type="text"
                                    class="form-control rounded-3 fs-5" placeholder="Pilih tanggal lahir"
                                    autocomplete="off" :class="{ 'is-invalid': errors.birth_date }" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card rounded-4 border border-gray-300 mt-6">
                <div class="row align-items-start m-0">
                    <div class="col-12 col-md-4 col-xl-3 p-0">
                        <div class="card-header p-6 d-flex flex-column m-0 border-0" style="min-height: unset;">
                            <h3 class="mb-0 fw-bolder">Alamat & Wilayah</h3>
                            <p class="fs-5 d-none d-md-block text-gray-600 mt-3 mb-0 fw-normal">
                                Mengatur alamat lengkap dan wilayah domisili Anda
                            </p>
                        </div>
                    </div>
                    <div class="d-md-none border-bottom border-gray-300"></div>
                    <div class="col-12 col-md-8 col-xl-9 card-body p-6">
                        <div class="row g-5">
                            <div class="col-12 fv-row">
                                <label class="form-label fs-6">Alamat Lengkap</label>
                                <textarea v-model="form.address" rows="3" class="form-control rounded-3 fs-5"
                                    placeholder="Masukkan alamat lengkap..."></textarea>
                            </div>
                            <div class="col-12 col-lg-6 col-xxl-4 fv-row">
                                <label class="form-label fs-6">Kode Pos</label>
                                <div class="position-relative">
                                    <input v-model="form.postal_code" type="text" inputmode="numeric" maxlength="5"
                                        class="form-control rounded-3 fs-5 pe-13" placeholder="Contoh: 40152"
                                        @input="onPostalInput" />
                                    <span v-if="loading.postal"
                                        class="spinner-border spinner-border-sm text-myprimary position-absolute top-50 end-0 translate-middle-y me-5"></span>
                                </div>
                                <div v-if="errors.postal_code" class="text-mydanger fs-7 mt-2">{{ errors.postal_code }}</div>
                            </div>
                            <div class="col-12 col-lg-6 col-xxl-4 fv-row">
                                <label class="form-label fs-6">Provinsi</label>
                                <VSelect :model-value="region.provinceCode" :options="options.provinces"
                                    option-value="id" option-label="name"
                                    :placeholder="loading.provinces ? 'Memuat provinsi...' : 'Pilih provinsi'"
                                    :disabled="loading.provinces" @update:model-value="selectProvince" />
                            </div>
                            <div class="col-12 col-lg-6 col-xxl-4 fv-row">
                                <label class="form-label fs-6">Kota/Kabupaten</label>
                                <VSelect :model-value="region.regencyCode" :options="options.regencies"
                                    option-value="id" option-label="name"
                                    :placeholder="loading.regencies ? 'Memuat kota/kabupaten...' : 'Pilih kota/kabupaten'"
                                    :disabled="!region.provinceCode || loading.regencies" @update:model-value="selectRegency" />
                            </div>
                            <div class="col-12 col-lg-6 fv-row">
                                <label class="form-label fs-6">Kecamatan</label>
                                <VSelect :model-value="region.districtCode" :options="options.districts"
                                    option-value="id" option-label="name"
                                    :placeholder="loading.districts ? 'Memuat kecamatan...' : 'Pilih kecamatan'"
                                    :disabled="!region.regencyCode || loading.districts" @update:model-value="selectDistrict" />
                            </div>
                            <div class="col-12 col-lg-6 fv-row">
                                <label class="form-label fs-6">Kelurahan/Desa</label>
                                <VSelect :model-value="region.villageCode" :options="options.villages"
                                    option-value="id" :option-label="villageLabel"
                                    :placeholder="loading.villages ? 'Memuat kelurahan/desa...' : 'Pilih kelurahan/desa'"
                                    :disabled="!region.districtCode || loading.villages" @update:model-value="selectVillage" />
                            </div>
                            <div v-if="regionError" class="col-12">
                                <div class="alert alert-warning mb-0 d-flex align-items-center gap-2">
                                    <i class="ri-error-warning-line fs-3"></i>
                                    <span>{{ regionError }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card rounded-4 border border-gray-300 mt-6">
                <div class="row align-items-start m-0">
                    <div class="col-12 col-md-4 col-xl-3 p-0">
                        <div class="card-header p-6 d-flex flex-column m-0 border-0" style="min-height: unset;">
                            <h3 class="mb-0 fw-bolder">Kredensial Akun</h3>
                            <p class="fs-5 d-none d-md-block text-gray-600 mt-3 mb-0 fw-normal">
                                Kosongkan bagian ini jika tidak ingin mengubah kata sandi
                            </p>
                        </div>
                    </div>
                    <div class="d-md-none border-bottom border-gray-300"></div>
                    <div class="col-12 col-md-8 col-xl-9 card-body p-6">
                        <div class="mb-5 fv-row">
                            <label class="form-label fs-6">Kata Sandi Lama</label>
                            <div class="position-relative">
                                <input v-model="form.current_password" :type="showCurrentPassword ? 'text' : 'password'"
                                    class="form-control rounded-3 fs-5 pe-13" placeholder="Masukkan kata sandi lama..."
                                    :class="{ 'is-invalid': errors.current_password }" />
                                <button type="button" tabindex="-1"
                                    class="btn btn-sm btn-icon btn-mytertiary-ghost rounded-pill position-absolute top-50 end-0 translate-middle-y me-1"
                                    :aria-label="showCurrentPassword ? 'Sembunyikan kata sandi lama' : 'Tampilkan kata sandi lama'"
                                    @click="showCurrentPassword = !showCurrentPassword">
                                    <i :class="showCurrentPassword ? 'ri-eye-off-line' : 'ri-eye-line'" class="fs-3"></i>
                                </button>
                            </div>
                            <div v-if="errors.current_password" class="text-mydanger mt-2">{{ errors.current_password }}</div>
                        </div>
                        <div class="mb-5 fv-row">
                            <label class="form-label fs-6">Kata Sandi Baru</label>
                            <div class="position-relative">
                                <input v-model="form.password" :type="showNewPassword ? 'text' : 'password'"
                                    class="form-control rounded-3 fs-5 pe-13" placeholder="Masukkan kata sandi baru..."
                                    :class="{ 'is-invalid': errors.password }" />
                                <button type="button" tabindex="-1"
                                    class="btn btn-sm btn-icon btn-mytertiary-ghost rounded-pill position-absolute top-50 end-0 translate-middle-y me-1"
                                    :aria-label="showNewPassword ? 'Sembunyikan kata sandi baru' : 'Tampilkan kata sandi baru'"
                                    @click="showNewPassword = !showNewPassword">
                                    <i :class="showNewPassword ? 'ri-eye-off-line' : 'ri-eye-line'" class="fs-3"></i>
                                </button>
                            </div>
                            <div v-if="errors.password" class="text-mydanger mt-2">{{ errors.password }}</div>
                        </div>
                        <div class="fv-row">
                            <label class="form-label fs-6">Konfirmasi Kata Sandi Baru</label>
                            <input v-model="form.password_confirmation" type="password"
                                class="form-control rounded-3 fs-5" placeholder="Masukkan konfirmasi kata sandi baru..." />
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="Object.keys(errors || {}).length" class="alert alert-danger mt-6">
                Periksa kembali data yang Anda isi.
            </div>
            <div class="d-flex justify-content-end mt-7">
                <button type="submit" class="btn btn-sm btn-myprimary-filled rounded-3 fw-bolder fs-5">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</template>

<script>
import { Head, Link, router } from '@inertiajs/vue3';
import { onMounted, onUnmounted, reactive, ref } from 'vue';
import LayoutMember from '../../../Layouts/Member.vue';
import VSelect from '../../../Components/Admin/VSelect.vue';

export default {
    layout: LayoutMember,
    components: { Head, Link, VSelect },
    props: { setting: Object, profile: Object, errors: Object },
    setup(props) {
        const normalizedBirthDate = props.profile.birth_date
            ? String(props.profile.birth_date).slice(0, 10)
            : '';

        const form = reactive({
            name: props.profile.name || '',
            email: props.profile.email || '',
            phone: props.profile.phone || '',
            birth_place: props.profile.birth_place || '',
            birth_date: normalizedBirthDate,
            nik: props.profile.nik || '',
            address: props.profile.address || '',
            village: props.profile.village || '',
            district: props.profile.district || '',
            city: props.profile.city || '',
            province: props.profile.province || '',
            postal_code: props.profile.postal_code || '',
            current_password: '',
            password: '',
            password_confirmation: '',
        });

        const sanitizePhone = (event) => {
            const phone = event.target.value.replace(/\D/g, '');

            event.target.value = phone;
            form.phone = phone;
        };

        const birthDateInput = ref(null);
        const showCurrentPassword = ref(false);
        const showNewPassword = ref(false);
        const regionError = ref('');
        const postalStatus = ref('');
        const region = reactive({
            provinceCode: '',
            regencyCode: '',
            districtCode: '',
            villageCode: '',
        });
        const options = reactive({
            provinces: [],
            regencies: [],
            districts: [],
            villages: [],
        });
        const loading = reactive({
            provinces: false,
            regencies: false,
            districts: false,
            villages: false,
            postal: false,
        });

        let flatpickrInstance = null;
        let postalLookupTimer = null;
        let lastPostalLookup = '';
        let postalLookupSequence = 0;

        const normalizeName = (value) => String(value || '').trim().toLocaleLowerCase('id-ID');
        const findByName = (items, name) => items.find((item) => normalizeName(item.name) === normalizeName(name));
        const findById = (items, id) => items.find((item) => item.id === id);

        const fetchRegionData = async (url) => {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                throw new Error(payload.message || 'Data wilayah gagal dimuat.');
            }

            return Array.isArray(payload.data) ? payload.data : [];
        };

        const loadProvinces = async () => {
            loading.provinces = true;
            regionError.value = '';
            try {
                options.provinces = await fetchRegionData('/member/regions/provinces');
            } catch (error) {
                regionError.value = error.message;
            } finally {
                loading.provinces = false;
            }
        };

        const loadRegencies = async (provinceCode) => {
            loading.regencies = true;
            regionError.value = '';
            try {
                options.regencies = await fetchRegionData(`/member/regions/regencies/${encodeURIComponent(provinceCode)}`);
            } catch (error) {
                options.regencies = [];
                regionError.value = error.message;
            } finally {
                loading.regencies = false;
            }
        };

        const loadDistricts = async (regencyCode) => {
            loading.districts = true;
            regionError.value = '';
            try {
                options.districts = await fetchRegionData(`/member/regions/districts/${encodeURIComponent(regencyCode)}`);
            } catch (error) {
                options.districts = [];
                regionError.value = error.message;
            } finally {
                loading.districts = false;
            }
        };

        const loadVillages = async (districtCode) => {
            loading.villages = true;
            regionError.value = '';
            try {
                options.villages = await fetchRegionData(`/member/regions/villages/${encodeURIComponent(districtCode)}`);
            } catch (error) {
                options.villages = [];
                regionError.value = error.message;
            } finally {
                loading.villages = false;
            }
        };

        const clearAfterProvince = () => {
            region.regencyCode = '';
            region.districtCode = '';
            region.villageCode = '';
            options.regencies = [];
            options.districts = [];
            options.villages = [];
            form.city = '';
            form.district = '';
            form.village = '';
        };

        const clearAfterRegency = () => {
            region.districtCode = '';
            region.villageCode = '';
            options.districts = [];
            options.villages = [];
            form.district = '';
            form.village = '';
        };

        const clearAfterDistrict = () => {
            region.villageCode = '';
            options.villages = [];
            form.village = '';
        };

        const clearPostalSelection = () => {
            form.postal_code = '';
            postalStatus.value = '';
            lastPostalLookup = '';
            postalLookupSequence += 1;
        };

        const onProvinceChange = async () => {
            const selected = findById(options.provinces, region.provinceCode);
            form.province = selected?.name || '';
            clearAfterProvince();
            clearPostalSelection();
            if (region.provinceCode) await loadRegencies(region.provinceCode);
        };

        const onRegencyChange = async () => {
            const selected = findById(options.regencies, region.regencyCode);
            form.city = selected?.name || '';
            clearAfterRegency();
            clearPostalSelection();
            if (region.regencyCode) await loadDistricts(region.regencyCode);
        };

        const onDistrictChange = async () => {
            const selected = findById(options.districts, region.districtCode);
            form.district = selected?.name || '';
            clearAfterDistrict();
            clearPostalSelection();
            if (region.districtCode) await loadVillages(region.districtCode);
        };

        const onVillageChange = () => {
            const selected = findById(options.villages, region.villageCode);
            form.village = selected?.name || '';
            if (selected?.postal_code) {
                form.postal_code = selected.postal_code;
                lastPostalLookup = selected.postal_code;
            }
        };

        const villageLabel = (village) => `${village.name}${village.postal_code ? ` (${village.postal_code})` : ''}`;

        const applyPostalCandidate = async (candidate) => {
            if (!candidate?.province?.id || !candidate?.regency?.id || !candidate?.district?.id) return;

            regionError.value = '';
            region.provinceCode = candidate.province.id;
            form.province = candidate.province.name;
            await loadRegencies(region.provinceCode);

            region.regencyCode = candidate.regency.id;
            form.city = candidate.regency.name;
            await loadDistricts(region.regencyCode);

            region.districtCode = candidate.district.id;
            form.district = candidate.district.name;
            await loadVillages(region.districtCode);

            region.villageCode = candidate.id;
            form.village = candidate.name;
            form.postal_code = candidate.postal_code;
            lastPostalLookup = candidate.postal_code;
            postalStatus.value = 'Wilayah berhasil diisi otomatis dari kode pos.';
        };

        const lookupPostalCode = async () => {
            window.clearTimeout(postalLookupTimer);
            const postalCode = String(form.postal_code || '').replace(/\D/g, '').slice(0, 5);
            form.postal_code = postalCode;

            if (postalCode.length !== 5 || postalCode === lastPostalLookup) return;

            const lookupSequence = ++postalLookupSequence;
            loading.postal = true;
            regionError.value = '';
            postalStatus.value = 'Mencari wilayah berdasarkan kode pos...';
            lastPostalLookup = postalCode;

            try {
                const candidates = await fetchRegionData(`/member/regions/postal-codes/${postalCode}`);
                if (lookupSequence !== postalLookupSequence || form.postal_code !== postalCode) return;

                if (!candidates.length) {
                    postalStatus.value = 'Kode pos tidak ditemukan. Silakan pilih wilayah secara manual.';
                } else {
                    await applyPostalCandidate(candidates[0]);
                    postalStatus.value = candidates.length > 1
                        ? `${candidates.length} wilayah ditemukan. Pilihan pertama diterapkan; ubah Kelurahan/Desa jika diperlukan.`
                        : 'Wilayah berhasil diisi otomatis dari kode pos.';
                }
            } catch (error) {
                if (lookupSequence !== postalLookupSequence) return;
                lastPostalLookup = '';
                regionError.value = error.message;
            } finally {
                if (lookupSequence === postalLookupSequence) loading.postal = false;
            }
        };

        const onPostalInput = (event) => {
            form.postal_code = event.target.value.replace(/\D/g, '').slice(0, 5);
            postalStatus.value = '';
            window.clearTimeout(postalLookupTimer);
            postalLookupSequence += 1;
            loading.postal = false;

            if (form.postal_code.length === 5) {
                postalLookupTimer = window.setTimeout(lookupPostalCode, 600);
            }
        };

        const selectProvince = async (value) => {
            region.provinceCode = value;
            await onProvinceChange();
        };
        const selectRegency = async (value) => {
            region.regencyCode = value;
            await onRegencyChange();
        };
        const selectDistrict = async (value) => {
            region.districtCode = value;
            await onDistrictChange();
        };
        const selectVillage = (value) => {
            region.villageCode = value;
            onVillageChange();
        };

        const hydrateSavedRegion = async () => {
            await loadProvinces();
            const province = findByName(options.provinces, form.province);
            if (!province) return;

            region.provinceCode = province.id;
            await loadRegencies(province.id);
            const regency = findByName(options.regencies, form.city);
            if (!regency) return;

            region.regencyCode = regency.id;
            await loadDistricts(regency.id);
            const district = findByName(options.districts, form.district);
            if (!district) return;

            region.districtCode = district.id;
            await loadVillages(district.id);
            const village = findByName(options.villages, form.village);
            if (village) region.villageCode = village.id;
        };

        const submit = () => router.put('/member/profile', form, {
            onSuccess: () => {
                form.current_password = '';
                form.password = '';
                form.password_confirmation = '';
                showCurrentPassword.value = false;
                showNewPassword.value = false;
            },
        });

        onMounted(() => {
            if (window.flatpickr && birthDateInput.value) {
                flatpickrInstance = window.flatpickr(birthDateInput.value, {
                    dateFormat: 'Y-m-d',
                    altInput: true,
                    altFormat: 'j F Y',
                    defaultDate: form.birth_date || null,
                    maxDate: 'today',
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
                        form.birth_date = dateString;
                    },
                });
            }

            hydrateSavedRegion();
        });

        onUnmounted(() => {
            window.clearTimeout(postalLookupTimer);
            flatpickrInstance?.destroy();
        });

        return {
            birthDateInput,
            form,
            loading,
            onDistrictChange,
            onPostalInput,
            onProvinceChange,
            onRegencyChange,
            onVillageChange,
            options,
            postalStatus,
            region,
            regionError,
            sanitizePhone,
            selectDistrict,
            selectProvince,
            selectRegency,
            selectVillage,
            showCurrentPassword,
            showNewPassword,
            submit,
            villageLabel,
        };
    },
};
</script>
