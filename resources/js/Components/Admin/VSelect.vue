<template>
    <div ref="wrapperRef" class="vselect-wrap">
        <div
            class="vselect-trigger form-control rounded-3 fs-5"
            :class="[
                triggerClass,
                {
                    'vselect-open': isOpen,
                    'is-invalid': isInvalid,
                    'vselect-disabled': disabled,
                    'vselect-empty': !hasValue,
                },
            ]"
            :style="triggerStyle"
            :tabindex="disabled ? -1 : 0"
            role="combobox"
            :aria-expanded="isOpen"
            :aria-disabled="disabled"
            @click="!disabled && toggle()"
            @keydown.enter.prevent="!disabled && toggle()"
            @keydown.space.prevent="!disabled && toggle()"
            @keydown.escape="close()"
            @keydown.tab="close()"
        >
            <span class="vselect-label">{{ displayLabel }}</span>
            <span class="vselect-arrow" :class="{ 'vselect-arrow-up': isOpen }">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" width="12" height="12" fill="currentColor">
                    <path d="M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z" />
                </svg>
            </span>
        </div>

        <div
            v-if="isOpen"
            class="vselect-dropdown shadow-soft rounded-3 border border-gray-300"
            :style="dropdownStyle"
        >
            <div v-if="searchable" class="vselect-search-wrap gap-2 p-4 border-bottom border-gray-300">
                <i class="ri-search-line vselect-search-icon fs-3"></i>
                <input
                    ref="searchInputRef"
                    v-model="searchQuery"
                    type="text"
                    class="vselect-search-input fs-5"
                    placeholder="Cari..."
                    @keydown.escape.stop="close()"
                    @keydown.enter.prevent="selectFirst()"
                />
                <button
                    v-if="searchQuery"
                    type="button"
                    class="vselect-search-clear"
                    @mousedown.prevent="searchQuery = ''"
                >
                    <i class="ri-close-line fs-3"></i>
                </button>
            </div>

            <div class="vselect-options d-flex flex-column p-2 gap-1">
                <div
                    v-for="opt in filteredOptions"
                    :key="String(opt.value)"
                    class="vselect-option fs-5 rounded-2 px-4 py-3 fw-semibold"
                    :class="optionClass(opt)"
                    @mousedown.prevent="select(opt)"
                >
                    <span class="vselect-option-label fs-5">{{ opt.label }}</span>
                    <i v-if="isSelected(opt.value) && !opt.isEmpty" class="ri-checkbox-circle-fill text-myprimary fs-3 me-n1"></i>
                </div>
                <div v-if="filteredOptions.length === 0" class="vselect-empty-msg fs-5 text-gray-500 p-4">
                    Tidak ada hasil
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';

export default {
    name: 'VSelect',
    props: {
        modelValue: { default: null },
        options: { type: Array, default: () => [] },
        optionValue: { type: [String, Function], default: 'value' },
        optionLabel: { type: [String, Function], default: 'label' },
        placeholder: { type: String, default: 'Pilih...' },
        searchable: { type: Boolean, default: true },
        multiple: { type: Boolean, default: false },
        disabled: { type: Boolean, default: false },
        isInvalid: { type: Boolean, default: false },
        allowEmpty: { type: Boolean, default: true },
        triggerClass: { type: [String, Array, Object], default: '' },
        triggerStyle: { type: [String, Object, Array], default: '' },
    },
    emits: ['update:modelValue'],
    setup(props, { emit }) {
        const wrapperRef = ref(null);
        const searchInputRef = ref(null);
        const isOpen = ref(false);
        const searchQuery = ref('');
        const dropdownStyle = ref({});

        const valueFor = (option) => {
            if (typeof props.optionValue === 'function') return props.optionValue(option);
            if (typeof option === 'object' && option !== null && props.optionValue in option) return option[props.optionValue];
            return option;
        };

        const labelFor = (option) => {
            if (typeof props.optionLabel === 'function') return props.optionLabel(option);
            if (typeof option === 'object' && option !== null) return option[props.optionLabel] ?? option.label ?? valueFor(option);
            return option;
        };

        const baseOptions = computed(() => props.options.map((option) => ({
            value: valueFor(option),
            label: String(labelFor(option) ?? ''),
            raw: option,
            isEmpty: false,
        })));

        const normalizedOptions = computed(() => {
            if (props.multiple || !props.allowEmpty) return baseOptions.value;
            return [{ value: '', label: props.placeholder, raw: null, isEmpty: true }, ...baseOptions.value];
        });

        const filteredOptions = computed(() => {
            const query = searchQuery.value.trim().toLowerCase();
            if (!query) return normalizedOptions.value;
            return normalizedOptions.value.filter((option) => !option.isEmpty && option.label.toLowerCase().includes(query));
        });

        const hasValue = computed(() => props.multiple
            ? Array.isArray(props.modelValue) && props.modelValue.length > 0
            : props.modelValue !== null && props.modelValue !== undefined && props.modelValue !== '');

        const displayLabel = computed(() => {
            if (!hasValue.value) return props.placeholder;
            if (props.multiple) {
                const selectedValues = Array.isArray(props.modelValue) ? props.modelValue : [];
                const labels = selectedValues
                    .map((value) => baseOptions.value.find((option) => String(value) === String(option.value)))
                    .filter(Boolean)
                    .map((option) => option.label);
                return labels.length > 0 ? labels.join(', ') : props.placeholder;
            }
            return baseOptions.value.find((option) => String(option.value) === String(props.modelValue))?.label ?? props.placeholder;
        });

        const isSelected = (value) => props.multiple
            ? (Array.isArray(props.modelValue) ? props.modelValue : []).some((selectedValue) => String(selectedValue) === String(value))
            : String(value) === String(props.modelValue ?? '');

        const optionClass = (option) => [
            isSelected(option.value) && !option.isEmpty
                ? 'btn-myprimary-tinted text-myprimary-600'
                : 'btn-mytertiary-ghost',
            { 'text-gray-500': option.isEmpty },
        ];

        const updatePosition = () => {
            if (!wrapperRef.value) return;
            const rect = wrapperRef.value.getBoundingClientRect();
            const spaceBelow = window.innerHeight - rect.bottom;
            const openUp = spaceBelow < 240 && rect.top > spaceBelow;
            dropdownStyle.value = {
                position: 'fixed',
                left: `${rect.left}px`,
                width: `${rect.width}px`,
                zIndex: 9999,
                ...(openUp
                    ? { bottom: `${window.innerHeight - rect.top + 4}px`, top: 'auto' }
                    : { top: `${rect.bottom + 4}px`, bottom: 'auto' }),
            };
        };

        const open = () => {
            if (isOpen.value) return;
            searchQuery.value = '';
            updatePosition();
            isOpen.value = true;
            nextTick(() => searchInputRef.value?.focus());
        };
        const close = () => { isOpen.value = false; };
        const toggle = () => (isOpen.value ? close() : open());
        const select = (option) => {
            if (props.multiple) {
                const currentValues = Array.isArray(props.modelValue) ? [...props.modelValue] : [];
                if (!props.allowEmpty && isSelected(option.value) && currentValues.length === 1) return;
                emit('update:modelValue', isSelected(option.value)
                    ? currentValues.filter((value) => String(value) !== String(option.value))
                    : [...currentValues, option.value]);
                return;
            }
            emit('update:modelValue', option.value);
            close();
        };
        const selectFirst = () => { if (filteredOptions.value.length > 0) select(filteredOptions.value[0]); };
        const onDocMousedown = (event) => { if (isOpen.value && !wrapperRef.value?.contains(event.target)) close(); };
        const onScroll = () => { if (isOpen.value) updatePosition(); };

        onMounted(() => {
            document.addEventListener('mousedown', onDocMousedown);
            window.addEventListener('scroll', onScroll, true);
            window.addEventListener('resize', onScroll);
        });
        onBeforeUnmount(() => {
            document.removeEventListener('mousedown', onDocMousedown);
            window.removeEventListener('scroll', onScroll, true);
            window.removeEventListener('resize', onScroll);
        });

        return { wrapperRef, searchInputRef, isOpen, searchQuery, dropdownStyle, filteredOptions, hasValue, displayLabel, isSelected, optionClass, toggle, close, select, selectFirst };
    },
};
</script>

<style scoped>
.vselect-wrap { position: relative; width: 100%; }
.vselect-trigger { display: flex; align-items: center; justify-content: space-between; gap: .5rem; width: 100%; cursor: pointer; user-select: none; transition: border-color .15s ease, box-shadow .15s ease; outline: none; }
.vselect-trigger.is-invalid { border-color: var(--red-500); }
.vselect-trigger.is-invalid:focus { box-shadow: 0 0 0 2px color-mix(in srgb, var(--red-500) 15%, transparent) !important; }
.vselect-trigger.vselect-empty .vselect-label { color: var(--bs-gray-400); }
.vselect-trigger.vselect-disabled { background-color: #eff2f5; color: var(--bs-gray-400); cursor: not-allowed; pointer-events: none; }
.vselect-label { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.vselect-arrow { flex-shrink: 0; color: var(--bs-gray-400); transition: transform .2s ease; display: flex; align-items: center; }
.vselect-arrow-up { transform: rotate(180deg); }
.vselect-dropdown { background: #fff; overflow: hidden; animation: vselect-in .12s ease; }
@keyframes vselect-in { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: translateY(0); } }
.vselect-search-wrap { display: flex; align-items: center; }
.vselect-search-icon { color: var(--bs-gray-500); flex-shrink: 0; }
.vselect-search-input { flex: 1; border: none; outline: none; background: transparent; min-width: 0; }
.vselect-search-clear { background: none; border: none; padding: 0; color: var(--bs-gray-400); cursor: pointer; line-height: 1; display: flex; align-items: center; }
.vselect-search-clear:hover { color: var(--bs-gray-500); }
.vselect-options { max-height: 210px; overflow-y: auto; scrollbar-width: thin; scrollbar-color: var(--bs-gray-300) transparent; }
.vselect-options::-webkit-scrollbar { width: 4px; }
.vselect-options::-webkit-scrollbar-thumb { background: var(--bs-gray-300); border-radius: 4px; }
.vselect-option { display: flex; align-items: center; justify-content: space-between; gap: .5rem; cursor: pointer; width: 100%; text-align: left; }
.vselect-option-label { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.vselect-empty-msg { text-align: center; }
</style>
