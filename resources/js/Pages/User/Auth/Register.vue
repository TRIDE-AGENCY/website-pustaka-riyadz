<template>
    <Head><title>Daftar Member - {{ setting.site_title }}</title></Head>
    <div class="card rounded-4 w-100 w-sm-450px w-lg-500px border border-gray-300">
        <div class="card-body p-8 p-sm-10 p-md-12">
            <form class="form w-100" @submit.prevent="submit">
                <div class="text-center mb-8 mb-sm-10 mb-md-12">
                    <h1 class="text-center text-dark lh-sm fw-bolder fs-2qx fs-xl-2x mb-4">Daftar Member</h1>
                    <p class="text-center text-gray-600 fs-5 mb-0">
                        Buat akun untuk mengajukan dan melacak layanan.
                    </p>
                </div>
                <div class="mb-6 fv-row">
                    <label class="form-label required fs-6">Nama Lengkap</label>
                    <input v-model="form.name" class="form-control rounded-3 fs-5"
                        placeholder="Masukkan nama lengkap..." required />
                    <div v-if="errors.name" class="text-danger mt-2">{{ errors.name }}</div>
                </div>
                <div class="mb-6 fv-row">
                    <label class="form-label required fs-6">Alamat Email</label>
                    <input v-model="form.email" type="email" class="form-control rounded-3 fs-5"
                        placeholder="Contoh: nama@email.com" required />
                    <div v-if="errors.email" class="text-danger mt-2">{{ errors.email }}</div>
                </div>
                <div class="mb-6 fv-row">
                    <label class="form-label fs-6">No. Telepon</label>
                    <input v-model="form.phone" class="form-control rounded-3 fs-5"
                        placeholder="Masukkan nomor telepon..." />
                </div>
                <div class="row g-4 mb-8 mb-sm-10 mb-md-12">
                    <div class="col-12 fv-row">
                        <label class="form-label required fs-6">Kata Sandi</label>
                        <div class="position-relative">
                            <input v-model="form.password" :type="showPassword ? 'text' : 'password'"
                                class="form-control rounded-3 fs-5 pe-13" placeholder="********" required />
                            <button type="button" tabindex="-1"
                                class="btn btn-sm btn-icon btn-mytertiary-ghost rounded-pill position-absolute top-50 end-0 translate-middle-y me-1"
                                :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                @click="showPassword = !showPassword">
                                <i :class="showPassword ? 'ri-eye-off-line' : 'ri-eye-line'" class="fs-3"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-12 fv-row">
                        <label class="form-label required fs-6">Konfirmasi Kata Sandi</label>
                        <input v-model="form.password_confirmation" type="password"
                            class="form-control rounded-3 fs-5" placeholder="********" required />
                    </div>
                    <div v-if="errors.password" class="text-danger">{{ errors.password }}</div>
                </div>
                <div class="mb-8 mb-sm-10 mb-md-12">
                    <button class="btn btn-myprimary-filled rounded-3 w-100 fw-bolder fs-5" type="submit">Daftar Sekarang</button>
                </div>
                <p class="text-center text-gray-600 fs-5 mb-0">
                    Sudah punya akun? <Link :href="redirect ? `/login?redirect=${encodeURIComponent(redirect)}` : '/login'" class="btn-link-myprimary fw-bolder">Masuk</Link>
                </p>
            </form>
        </div>
    </div>
</template>

<script>
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import LayoutAuth from '../../../Layouts/Auth.vue';

export default {
    layout: LayoutAuth,
    components: { Head, Link },
    props: { setting: Object, errors: Object, redirect: String },
    setup(props) {
        const showPassword = ref(false);
        const form = reactive({ name: '', email: '', phone: '', password: '', password_confirmation: '', redirect: props.redirect || '' });
        const submit = () => router.post('/register', form);
        return { form, showPassword, submit };
    },
};
</script>
