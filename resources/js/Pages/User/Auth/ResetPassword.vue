<template>
    <Head><title>Reset Password - {{ setting.site_title }}</title></Head>
    <div class="card rounded-4 w-100 w-sm-500px border border-gray-300">
        <div class="card-body p-8 p-sm-10">
            <h1 class="text-center text-dark fw-bolder mb-3">Reset Password</h1>
            <p class="text-center text-gray-600 fs-5 mb-8">Buat kata sandi baru untuk akun Anda.</p>
            <form @submit.prevent="submit">
                <div class="mb-5">
                    <label class="form-label required">Email</label>
                    <input v-model="form.email" type="email" class="form-control rounded-3 fs-5" required />
                    <div v-if="errors.email" class="text-danger mt-2">{{ errors.email }}</div>
                </div>
                <div class="mb-5">
                    <label class="form-label required">Password Baru</label>
                    <input v-model="form.password" type="password" class="form-control rounded-3 fs-5" required />
                </div>
                <div class="mb-7">
                    <label class="form-label required">Konfirmasi Password</label>
                    <input v-model="form.password_confirmation" type="password" class="form-control rounded-3 fs-5" required />
                    <div v-if="errors.password" class="text-danger mt-2">{{ errors.password }}</div>
                </div>
                <button class="btn btn-myprimary-filled rounded-3 w-100 fw-bolder fs-5" type="submit">Simpan Password</button>
            </form>
        </div>
    </div>
</template>

<script>
import { Head, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import LayoutAuth from '../../../Layouts/Auth.vue';
export default {
    layout: LayoutAuth,
    components: { Head },
    props: { setting: Object, errors: Object, token: String, email: String },
    setup(props) {
        const form = reactive({ token: props.token, email: props.email || '', password: '', password_confirmation: '' });
        const submit = () => router.post('/reset-password', form);
        return { form, submit };
    },
};
</script>
