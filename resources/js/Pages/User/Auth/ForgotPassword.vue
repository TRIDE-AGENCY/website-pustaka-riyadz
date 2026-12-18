<template>
    <Head><title>Lupa Password - {{ setting.site_title }}</title></Head>
    <div class="card rounded-4 w-100 w-sm-450px border border-gray-300">
        <div class="card-body p-8 p-sm-10">
            <h1 class="text-center text-dark fw-bolder mb-3">Lupa Password</h1>
            <p class="text-center text-gray-600 fs-5 mb-8">Masukkan email akun Anda untuk menerima tautan reset.</p>
            <div v-if="session?.status" class="alert alert-success">{{ session.status }}</div>
            <form @submit.prevent="submit">
                <div class="mb-7">
                    <label class="form-label required">Email</label>
                    <input v-model="form.email" type="email" class="form-control rounded-3 fs-5" required />
                    <div v-if="errors.email" class="text-danger mt-2">{{ errors.email }}</div>
                </div>
                <button class="btn btn-myprimary-filled rounded-3 w-100 fw-bolder fs-5" type="submit">Kirim Tautan</button>
            </form>
            <p class="text-center text-gray-600 fs-5 mt-7 mb-0">
                <Link href="/login" class="btn-link-myprimary fw-bolder">Kembali masuk</Link>
            </p>
        </div>
    </div>
</template>

<script>
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import LayoutAuth from '../../../Layouts/Auth.vue';
export default {
    layout: LayoutAuth,
    components: { Head, Link },
    props: { setting: Object, errors: Object, session: Object },
    setup() {
        const form = reactive({ email: '' });
        const submit = () => router.post('/forgot-password', form);
        return { form, submit };
    },
};
</script>
