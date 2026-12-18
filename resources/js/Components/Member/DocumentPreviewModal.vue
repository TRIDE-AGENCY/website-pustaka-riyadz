<template>
    <Teleport to="body">
        <div v-if="file" class="document-preview-backdrop" @click.self="close" @contextmenu.prevent>
            <section class="document-preview-modal" role="dialog" aria-modal="true" :aria-label="`Preview ${file.name}`">
                <header class="d-flex align-items-center justify-content-between gap-4 px-5 py-4 bg-white border-bottom border-gray-300">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        <i :class="isImage ? 'ri-image-line' : 'ri-file-pdf-2-line'" class="text-myprimary fs-2x flex-shrink-0" aria-hidden="true"></i>
                        <div class="min-w-0">
                            <h2 class="fs-5 fw-bolder text-dark mb-1 text-truncate">{{ file.name }}</h2>
                            <span class="text-gray-600 fs-8">Mode preview · Unduhan dinonaktifkan</span>
                        </div>
                    </div>
                    <button type="button" class="btn btn-icon btn-mytertiary-ghost rounded-circle flex-shrink-0"
                        aria-label="Tutup preview" @click="close">
                        <i class="ri-close-line fs-2" aria-hidden="true"></i>
                    </button>
                </header>

                <div class="document-preview-surface" @contextmenu.prevent @dragstart.prevent>
                    <img v-if="isImage" :src="file.preview_url" :alt="file.name" class="document-preview-image" draggable="false" />
                    <iframe v-else :src="pdfViewerUrl" :title="`Preview ${file.name}`" class="document-preview-pdf" referrerpolicy="same-origin"></iframe>
                </div>
                <footer class="text-center text-gray-600 fs-8 py-3 px-4 bg-white">
                    Dokumen hanya dapat dilihat. Konten yang tampil tetap dapat direkam layar atau difoto.
                </footer>
            </section>
        </div>
    </Teleport>
</template>

<script>
import { computed, onBeforeUnmount, onMounted, watch } from 'vue';

export default {
    name: 'DocumentPreviewModal',
    props: { file: { type: Object, default: null } },
    emits: ['close'],
    setup(props, { emit }) {
        const isImage = computed(() => ['jpg', 'jpeg', 'png', 'webp'].includes((props.file?.extension || '').toLowerCase()));
        const pdfViewerUrl = computed(() => `${props.file?.preview_url || ''}#toolbar=0&navpanes=0&scrollbar=0&statusbar=0`);
        const close = () => emit('close');
        const onKeydown = (event) => {
            if (event.key === 'Escape' && props.file) close();
        };
        const updateBodyScroll = (open) => {
            document.body.classList.toggle('overflow-hidden', open);
        };

        watch(() => Boolean(props.file), updateBodyScroll);
        onMounted(() => window.addEventListener('keydown', onKeydown));
        onBeforeUnmount(() => {
            window.removeEventListener('keydown', onKeydown);
            updateBodyScroll(false);
        });

        return { isImage, pdfViewerUrl, close };
    },
};
</script>

<style scoped>
.document-preview-backdrop {
    position: fixed;
    z-index: 2100;
    inset: 0;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 1.25rem;
    background: rgba(17, 24, 39, 0.72);
}

.document-preview-modal {
    display: flex;
    flex-direction: column;
    width: min(1100px, 100%);
    height: min(900px, 94vh);
    overflow: hidden;
    border: 1px solid var(--bs-gray-300);
    border-radius: 1rem;
    background: white;
    box-shadow: 0 1rem 3rem rgba(0, 0, 0, 0.25);
}

.document-preview-surface {
    display: flex;
    flex: 1 1 auto;
    min-height: 0;
    justify-content: center;
    align-items: center;
    overflow: auto;
    padding: 1rem;
    background: #eef1f5;
    user-select: none;
    -webkit-user-select: none;
}

.document-preview-image {
    display: block;
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    pointer-events: none;
}

.document-preview-pdf {
    width: 100%;
    height: 100%;
    min-height: 300px;
    border: 0;
    border-radius: 0.5rem;
    background: white;
}

@media (max-width: 575.98px) {
    .document-preview-backdrop {
        padding: 0;
    }

    .document-preview-modal {
        width: 100%;
        height: 100dvh;
        border: 0;
        border-radius: 0;
    }
}
</style>
