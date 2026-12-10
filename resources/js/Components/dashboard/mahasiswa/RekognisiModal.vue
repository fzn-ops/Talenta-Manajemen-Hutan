<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import ImagePreviewModal from '@/Components/dashboard/ImagePreviewModal.vue';

const props = defineProps({
	show: {
		type: Boolean,
		default: false,
	},
	mode: {
		type: String,
		default: 'create', // 'create' | 'edit' | 'preview'
	},
	initialData: {
		type: Object,
		default: () => ({}),
	},
	isSubmitting: {
		type: Boolean,
		default: false,
	},
});

const emit = defineEmits(['close', 'submit', 'switch-edit']);

const bidangOptions = [
	{ value: 'kompetisi', label: 'Kompetisi' },
	{ value: 'pengakuan', label: 'Pengakuan' },
	{ value: 'penghargaan', label: 'Penghargaan' },
	{ value: 'organisasi', label: 'Organisasi' },
	{ value: 'hasil_karya', label: 'Hasil Karya' },
	{ value: 'kewirausahaan', label: 'Kewirausahaan' },
	{ value: 'aksi_kemanusiaan', label: 'Aksi Kemanusiaan' },
];

const kategoriOptions = [
	{ value: 'internasional', label: 'Internasional' },
	{ value: 'regional', label: 'Regional' },
	{ value: 'nasional', label: 'Nasional' },
	{ value: 'provinsi', label: 'Provinsi' },
	{ value: 'lokal_pt', label: 'Lokal / Perguruan Tinggi' },
];

const form = ref({
	id: null,
	nama_kegiatan: '',
	bidang: '',
	kategori: '',
	deskripsi: '',
	bukti_sertifikat: null,
	existing_bukti: '',
});

const errors = ref({
	nama_kegiatan: '',
	bidang: '',
	kategori: '',
	deskripsi: '',
	bukti_sertifikat: '',
});

const fileInputRef = ref(null);
const previewObjectUrl = ref('');
const isDragging = ref(false);
const showImagePreview = ref(false);
const isBackdropClick = ref(false);

// Custom dropdown states
const isBidangOpen = ref(false);
const isKategoriOpen = ref(false);
const bidangDropdownRef = ref(null);
const kategoriDropdownRef = ref(null);

const isPreview = computed(() => props.mode === 'preview');
const isEdit = computed(() => props.mode === 'edit');

const modalTitle = computed(() => {
	if (isPreview.value) return 'Detail Rekognisi';
	if (isEdit.value) return 'Edit Rekognisi';
	return 'Form Tambah Rekognisi';
});

const revokePreviewUrl = () => {
	if (previewObjectUrl.value) {
		URL.revokeObjectURL(previewObjectUrl.value);
		previewObjectUrl.value = '';
	}
};

const getFileSrc = (path) => {
	if (!path || typeof path !== 'string') return '';
	if (path.startsWith('http://') || path.startsWith('https://') || path.startsWith('blob:') || path.startsWith('data:')) {
		return path;
	}
	if (path.startsWith('/storage/')) return path;
	if (path.startsWith('storage/')) return `/${path}`;
	if (path.startsWith('/')) return path;
	return `/storage/${path}`;
};

const isPdfFile = (fileOrPath) => {
	if (!fileOrPath) return false;
	if (fileOrPath instanceof File) {
		return fileOrPath.type === 'application/pdf' || fileOrPath.name.toLowerCase().endsWith('.pdf');
	}
	return String(fileOrPath).toLowerCase().split('?')[0].endsWith('.pdf');
};

const activeFileUrl = computed(() => {
	if (previewObjectUrl.value) return previewObjectUrl.value;
	return getFileSrc(form.value.existing_bukti);
});

const activeFileIsPdf = computed(() => {
	if (form.value.bukti_sertifikat instanceof File) {
		return isPdfFile(form.value.bukti_sertifikat);
	}
	return isPdfFile(form.value.existing_bukti);
});

const activeFileName = computed(() => {
	if (form.value.bukti_sertifikat instanceof File) {
		return form.value.bukti_sertifikat.name;
	}
	if (form.value.existing_bukti) {
		return String(form.value.existing_bukti).split('/').pop();
	}
	return '';
});

const getBidangLabel = (val) => bidangOptions.find((b) => b.value === val)?.label || '';
const getKategoriLabel = (val) => kategoriOptions.find((k) => k.value === val)?.label || '';

const selectBidang = (val) => {
	form.value.bidang = val;
	errors.value.bidang = '';
	isBidangOpen.value = false;
};

const selectKategori = (val) => {
	form.value.kategori = val;
	errors.value.kategori = '';
	isKategoriOpen.value = false;
};

const toggleBidang = () => {
	isBidangOpen.value = !isBidangOpen.value;
	if (isBidangOpen.value) isKategoriOpen.value = false;
};

const toggleKategori = () => {
	isKategoriOpen.value = !isKategoriOpen.value;
	if (isKategoriOpen.value) isBidangOpen.value = false;
};

const syncForm = () => {
	revokePreviewUrl();
	isBidangOpen.value = false;
	isKategoriOpen.value = false;
	errors.value = {
		nama_kegiatan: '',
		bidang: '',
		kategori: '',
		deskripsi: '',
		bukti_sertifikat: '',
	};

	const data = props.initialData || {};
	form.value = {
		id: data.id || null,
		nama_kegiatan: data.nama_kegiatan || '',
		bidang: data.bidang || '',
		kategori: data.kategori || '',
		deskripsi: data.deskripsi || '',
		bukti_sertifikat: null,
		existing_bukti: data.bukti_sertifikat || '',
	};
};

watch(
	() => [props.show, props.mode, props.initialData],
	([isOpen]) => {
		if (isOpen) syncForm();
	},
	{ immediate: true }
);

const handleFileSelected = (file) => {
	if (!file) return;
	const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
	const allowedExts = ['.jpg', '.jpeg', '.png', '.webp', '.pdf'];
	const lowerName = file.name.toLowerCase();
	const isValidType = allowedTypes.includes(file.type) || allowedExts.some((ext) => lowerName.endsWith(ext));

	if (!isValidType) {
		errors.value.bukti_sertifikat = 'Format file harus JPG, PNG, WEBP, atau PDF.';
		return;
	}

	if (file.size > 5 * 1024 * 1024) {
		errors.value.bukti_sertifikat = 'Ukuran file maksimal 5 MB.';
		return;
	}

	errors.value.bukti_sertifikat = '';
	revokePreviewUrl();
	form.value.bukti_sertifikat = file;
	previewObjectUrl.value = URL.createObjectURL(file);
};

const onFileInputChange = (e) => {
	const file = e.target.files?.[0];
	handleFileSelected(file);
	e.target.value = '';
};

const onDropFile = (e) => {
	isDragging.value = false;
	if (isPreview.value) return;
	const file = e.dataTransfer?.files?.[0];
	handleFileSelected(file);
};

const validate = () => {
	let valid = true;
	errors.value = {
		nama_kegiatan: '',
		bidang: '',
		kategori: '',
		deskripsi: '',
		bukti_sertifikat: '',
	};

	if (!form.value.nama_kegiatan.trim()) {
		errors.value.nama_kegiatan = 'Nama kegiatan wajib diisi.';
		valid = false;
	}
	if (!form.value.bidang) {
		errors.value.bidang = 'Bidang rekognisi wajib dipilih.';
		valid = false;
	}
	if (!form.value.kategori) {
		errors.value.kategori = 'Kategori tingkat wajib dipilih.';
		valid = false;
	}
	if (!form.value.deskripsi.trim()) {
		errors.value.deskripsi = 'Deskripsi kegiatan wajib diisi.';
		valid = false;
	}
	if (!isEdit.value && !form.value.bukti_sertifikat) {
		errors.value.bukti_sertifikat = 'Bukti wajib diunggah.';
		valid = false;
	}

	return valid;
};

const handleSubmit = () => {
	if (isPreview.value || props.isSubmitting) return;
	if (!validate()) return;

	emit('submit', {
		id: form.value.id,
		nama_kegiatan: form.value.nama_kegiatan.trim(),
		bidang: form.value.bidang,
		kategori: form.value.kategori,
		deskripsi: form.value.deskripsi.trim(),
		bukti_sertifikat: form.value.bukti_sertifikat,
	});
};

const handleClose = () => {
	if (props.isSubmitting) return;
	isBidangOpen.value = false;
	isKategoriOpen.value = false;
	emit('close');
};

const handleBackdropMouseDown = (e) => {
	isBackdropClick.value = e.target === e.currentTarget;
};

const handleBackdropMouseUp = (e) => {
	if (isBackdropClick.value && e.target === e.currentTarget) {
		handleClose();
	}
	isBackdropClick.value = false;
};

const handleDocumentClick = (e) => {
	if (bidangDropdownRef.value && !bidangDropdownRef.value.contains(e.target)) {
		isBidangOpen.value = false;
	}
	if (kategoriDropdownRef.value && !kategoriDropdownRef.value.contains(e.target)) {
		isKategoriOpen.value = false;
	}
};

const handleKeydown = (e) => {
	if (e.key === 'Escape' && props.show && !showImagePreview.value) {
		if (isBidangOpen.value || isKategoriOpen.value) {
			isBidangOpen.value = false;
			isKategoriOpen.value = false;
			return;
		}
		handleClose();
	}
};

onMounted(() => {
	document.addEventListener('click', handleDocumentClick);
	window.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
	document.removeEventListener('click', handleDocumentClick);
	window.removeEventListener('keydown', handleKeydown);
	revokePreviewUrl();
});
</script>

<template>
	<Teleport to="body">
		<Transition
			enter-active-class="ease-out duration-200"
			enter-from-class="opacity-0"
			enter-to-class="opacity-100"
			leave-active-class="ease-in duration-150"
			leave-from-class="opacity-100"
			leave-to-class="opacity-0"
		>
			<div
				v-if="show"
				class="fixed inset-0 z-50 overflow-y-auto overscroll-contain bg-slate-900/40 backdrop-blur-xs p-3 sm:p-6 flex justify-center items-start min-h-screen"
				@mousedown="handleBackdropMouseDown"
				@mouseup="handleBackdropMouseUp"
			>
				<Transition
					enter-active-class="ease-out duration-200"
					enter-from-class="opacity-0 scale-95 translate-y-2"
					enter-to-class="opacity-100 scale-100 translate-y-0"
					leave-active-class="ease-in duration-150"
					leave-from-class="opacity-100 scale-100 translate-y-0"
					leave-to-class="opacity-0 scale-95 translate-y-2"
				>
					<div
						v-if="show"
						class="relative w-full max-w-3xl my-auto transform rounded-[16px] sm:rounded-[20px] bg-white p-4 sm:p-7 shadow-2xl font-poppins border border-[#e2e8f0] overflow-visible"
					>
						<!-- HEADER -->
						<div class="mb-4 sm:mb-6 flex items-start justify-between gap-3">
							<div>
								<h2 class="text-[18px] sm:text-[22px] font-bold text-[#183669] tracking-tight">
									{{ modalTitle }}
								</h2>
								<p class="font-inter text-[11px] sm:text-[12px] text-[#7188a3] mt-0.5">
									{{ isPreview ? 'Informasi lengkap data rekognisi mahasiswa' : 'Lengkapi data kegiatan rekognisi beserta bukti pendukung kamu yah!' }}
								</p>
							</div>
							<button
								type="button"
								@click="handleClose"
								:disabled="isSubmitting"
								class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 focus:outline-none cursor-pointer"
								aria-label="Tutup modal"
							>
								<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
									<path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
								</svg>
							</button>
						</div>

						<!-- FORM BODY -->
						<form @submit.prevent="handleSubmit" novalidate>
							<div class="space-y-4">
								<!-- NAMA KEGIATAN -->
								<div>
									<label class="block text-[12.5px] sm:text-[13px] font-semibold text-[#183669]">
										Nama Kegiatan
										<span v-if="!isPreview" class="text-red-500">*</span>
									</label>
									<p v-if="!isPreview" class="font-inter text-[10.5px] sm:text-[11px] text-[#7188a3] mt-0.5">
										Masukkan nama kegiatan, lomba, atau prestasi yang kamu raih
									</p>
									<input
										v-if="!isPreview"
										v-model="form.nama_kegiatan"
										type="text"
										placeholder="Contoh: Juara 1 Lomba Karya Tulis Ilmiah Nasional Kehutanan"
										@input="errors.nama_kegiatan = ''"
										class="mt-1 sm:mt-1.5 h-[42px] sm:h-[44px] w-full rounded-[10px] border bg-white px-3.5 font-inter text-[13px] sm:text-[14px] text-[#1e3456] placeholder-[#94a3b8] transition-colors duration-150 focus:outline-none focus:ring-0"
										:class="
											errors.nama_kegiatan
												? 'border-red-400 focus:border-red-500 bg-red-50/20'
												: 'border-[#d6e0ee] hover:border-[#a6b7cb] hover:bg-[#fafcff] focus:border-[#183669] focus:bg-white'
										"
									/>
									<div
										v-else
										class="mt-1.5 rounded-[10px] border border-[#d6e0ee] bg-[#f8fafc] px-3.5 py-2.5 font-inter text-[13px] sm:text-[14px] font-medium text-[#1e3456]"
									>
										{{ form.nama_kegiatan || '-' }}
									</div>
									<p v-if="errors.nama_kegiatan" class="mt-1 font-inter text-[11px] font-medium text-red-500">
										{{ errors.nama_kegiatan }}
									</p>
								</div>

								<!-- BIDANG & KATEGORI (CUSTOM DROPDOWN UI) -->
								<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
									<!-- BIDANG -->
									<div ref="bidangDropdownRef" class="relative">
										<label class="block text-[12.5px] sm:text-[13px] font-semibold text-[#183669]">
											Bidang
											<span v-if="!isPreview" class="text-red-500">*</span>
										</label>
										<p v-if="!isPreview" class="font-inter text-[10.5px] sm:text-[11px] text-[#7188a3] mt-0.5">
											Pilih bidang rekognisi kegiatan
										</p>
										<div v-if="!isPreview" class="relative mt-1 sm:mt-1.5">
											<button
												type="button"
												@click="toggleBidang"
												class="h-[42px] sm:h-[44px] w-full rounded-[10px] border bg-white px-3.5 font-inter text-[13px] sm:text-[14px] transition-colors duration-150 flex items-center justify-between cursor-pointer focus:outline-none focus:ring-0 select-none text-left"
												:class="[
													errors.bidang
														? 'border-red-400 bg-red-50/20'
														: isBidangOpen
															? 'border-[#183669] bg-white'
															: 'border-[#d6e0ee] hover:border-[#a6b7cb] hover:bg-[#fafcff]',
												]"
											>
												<span :class="form.bidang ? 'text-[#1e3456] font-medium' : 'text-[#94a3b8]'">
													{{ getBidangLabel(form.bidang) || 'Pilih Bidang' }}
												</span>
												<svg
													:class="['h-4 w-4 text-[#183669] transition-transform duration-150 shrink-0', isBidangOpen ? 'rotate-180' : '']"
													fill="none"
													stroke="currentColor"
													stroke-width="2"
													viewBox="0 0 24 24"
												>
													<path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
												</svg>
											</button>

											<Transition
												enter-active-class="transition duration-150 ease-out"
												enter-from-class="transform scale-95 opacity-0 -translate-y-1"
												enter-to-class="transform scale-100 opacity-100 translate-y-0"
												leave-active-class="transition duration-100 ease-in"
												leave-from-class="transform scale-100 opacity-100 translate-y-0"
												leave-to-class="transform scale-95 opacity-0 -translate-y-1"
											>
												<div
													v-if="isBidangOpen"
													class="absolute left-0 top-full mt-1.5 z-50 w-full max-h-56 overflow-y-auto rounded-[12px] border border-[#d6e0ee] bg-white p-1.5 shadow-2xl ring-1 ring-black/5"
												>
													<button
														v-for="opt in bidangOptions"
														:key="opt.value"
														type="button"
														@click="selectBidang(opt.value)"
														:class="[
															'flex w-full items-center justify-between px-3 py-2 rounded-[8px] text-left font-inter text-[13px] transition-colors cursor-pointer focus:outline-none',
															form.bidang === opt.value
																? 'bg-[#183669]/10 font-semibold text-[#183669]'
																: 'text-[#2c4363] hover:bg-[#f1f5f9]',
														]"
													>
														<span>{{ opt.label }}</span>
														<svg
															v-if="form.bidang === opt.value"
															class="h-4 w-4 text-[#183669] shrink-0"
															fill="none"
															stroke="currentColor"
															stroke-width="2.5"
															viewBox="0 0 24 24"
														>
															<path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
														</svg>
													</button>
												</div>
											</Transition>
										</div>
										<div
											v-else
											class="mt-1.5 rounded-[10px] border border-[#d6e0ee] bg-[#f8fafc] px-3.5 py-2.5 font-inter text-[13px] sm:text-[14px] font-medium text-[#1e3456]"
										>
											{{ getBidangLabel(form.bidang) || '-' }}
										</div>
										<p v-if="errors.bidang" class="mt-1 font-inter text-[11px] font-medium text-red-500">
											{{ errors.bidang }}
										</p>
									</div>

									<!-- KATEGORI TINGKAT -->
									<div ref="kategoriDropdownRef" class="relative">
										<label class="block text-[12.5px] sm:text-[13px] font-semibold text-[#183669]">
											Kategori Tingkat
											<span v-if="!isPreview" class="text-red-500">*</span>
										</label>
										<p v-if="!isPreview" class="font-inter text-[10.5px] sm:text-[11px] text-[#7188a3] mt-0.5">
											Pilih cakupan tingkat kegiatan
										</p>
										<div v-if="!isPreview" class="relative mt-1 sm:mt-1.5">
											<button
												type="button"
												@click="toggleKategori"
												class="h-[42px] sm:h-[44px] w-full rounded-[10px] border bg-white px-3.5 font-inter text-[13px] sm:text-[14px] transition-colors duration-150 flex items-center justify-between cursor-pointer focus:outline-none focus:ring-0 select-none text-left"
												:class="[
													errors.kategori
														? 'border-red-400 bg-red-50/20'
														: isKategoriOpen
															? 'border-[#183669] bg-white'
															: 'border-[#d6e0ee] hover:border-[#a6b7cb] hover:bg-[#fafcff]',
												]"
											>
												<span :class="form.kategori ? 'text-[#1e3456] font-medium' : 'text-[#94a3b8]'">
													{{ getKategoriLabel(form.kategori) || 'Pilih Kategori Tingkat' }}
												</span>
												<svg
													:class="['h-4 w-4 text-[#183669] transition-transform duration-150 shrink-0', isKategoriOpen ? 'rotate-180' : '']"
													fill="none"
													stroke="currentColor"
													stroke-width="2"
													viewBox="0 0 24 24"
												>
													<path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
												</svg>
											</button>

											<Transition
												enter-active-class="transition duration-150 ease-out"
												enter-from-class="transform scale-95 opacity-0 -translate-y-1"
												enter-to-class="transform scale-100 opacity-100 translate-y-0"
												leave-active-class="transition duration-100 ease-in"
												leave-from-class="transform scale-100 opacity-100 translate-y-0"
												leave-to-class="transform scale-95 opacity-0 -translate-y-1"
											>
												<div
													v-if="isKategoriOpen"
													class="absolute left-0 top-full mt-1.5 z-50 w-full max-h-56 overflow-y-auto rounded-[12px] border border-[#d6e0ee] bg-white p-1.5 shadow-2xl ring-1 ring-black/5"
												>
													<button
														v-for="opt in kategoriOptions"
														:key="opt.value"
														type="button"
														@click="selectKategori(opt.value)"
														:class="[
															'flex w-full items-center justify-between px-3 py-2 rounded-[8px] text-left font-inter text-[13px] transition-colors cursor-pointer focus:outline-none',
															form.kategori === opt.value
																? 'bg-[#183669]/10 font-semibold text-[#183669]'
																: 'text-[#2c4363] hover:bg-[#f1f5f9]',
														]"
													>
														<span>{{ opt.label }}</span>
														<svg
															v-if="form.kategori === opt.value"
															class="h-4 w-4 text-[#183669] shrink-0"
															fill="none"
															stroke="currentColor"
															stroke-width="2.5"
															viewBox="0 0 24 24"
														>
															<path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
														</svg>
													</button>
												</div>
											</Transition>
										</div>
										<div
											v-else
											class="mt-1.5 rounded-[10px] border border-[#d6e0ee] bg-[#f8fafc] px-3.5 py-2.5 font-inter text-[13px] sm:text-[14px] font-medium text-[#1e3456]"
										>
											{{ getKategoriLabel(form.kategori) || '-' }}
										</div>
										<p v-if="errors.kategori" class="mt-1 font-inter text-[11px] font-medium text-red-500">
											{{ errors.kategori }}
										</p>
									</div>
								</div>

								<!-- DESKRIPSI -->
								<div>
									<label class="block text-[12.5px] sm:text-[13px] font-semibold text-[#183669]">
										Deskripsi
										<span v-if="!isPreview" class="text-red-500">*</span>
									</label>
									<p v-if="!isPreview" class="font-inter text-[10.5px] sm:text-[11px] text-[#7188a3] mt-0.5">
										Jelaskan peran, capaian, penyelenggara, atau detail penting dari kegiatan ini
									</p>
									<textarea
										v-if="!isPreview"
										v-model="form.deskripsi"
										rows="4"
										placeholder="Jelaskan detail kegiatan rekognisi kamu di sini..."
										@input="errors.deskripsi = ''"
										class="mt-1 sm:mt-1.5 w-full rounded-[10px] border bg-white px-3.5 py-2.5 font-inter text-[13px] sm:text-[14px] text-[#1e3456] placeholder-[#94a3b8] transition-colors duration-150 focus:outline-none focus:ring-0 resize-y"
										:class="
											errors.deskripsi
												? 'border-red-400 focus:border-red-500 bg-red-50/20'
												: 'border-[#d6e0ee] hover:border-[#a6b7cb] hover:bg-[#fafcff] focus:border-[#183669] focus:bg-white'
										"
									></textarea>
									<div
										v-else
										class="mt-1.5 min-h-[84px] whitespace-pre-line rounded-[10px] border border-[#d6e0ee] bg-[#f8fafc] px-3.5 py-2.5 font-inter text-[13px] sm:text-[14px] text-[#1e3456]"
									>
										{{ form.deskripsi || '-' }}
									</div>
									<p v-if="errors.deskripsi" class="mt-1 font-inter text-[11px] font-medium text-red-500">
										{{ errors.deskripsi }}
									</p>
								</div>

								<!-- BUKTI -->
								<div>
									<label class="block text-[12.5px] sm:text-[13px] font-semibold text-[#183669]">
										Bukti
										<span v-if="!isPreview && !isEdit" class="text-red-500">*</span>
										<span v-if="isEdit" class="font-inter text-[11px] font-normal text-[#7188a3]"> (Opsional jika tidak ingin mengganti)</span>
									</label>
									<p v-if="!isPreview" class="font-inter text-[10.5px] sm:text-[11px] text-[#7188a3] mt-0.5 mb-1.5">
										Unggah bukti berupa JPG, PNG, WEBP, atau PDF (Maks. 5 MB)
									</p>

									<!-- Upload Dropzone (Create / Edit) -->
									<div
										v-if="!isPreview"
										@dragover.prevent="isDragging = true"
										@dragleave.prevent="isDragging = false"
										@drop.prevent="onDropFile"
										:class="[
											'mt-1.5 flex flex-col items-center justify-center rounded-[12px] border-2 border-dashed p-4 text-center transition-colors min-h-[150px]',
											errors.bukti_sertifikat
												? 'border-red-400 bg-red-50/20'
												: isDragging
													? 'border-[#183669] bg-[#183669]/5'
													: 'border-[#183669]/30 bg-[#fafcff] hover:border-[#183669]/60',
										]"
									>
										<input
											ref="fileInputRef"
											type="file"
											accept=".jpg,.jpeg,.png,.webp,.pdf"
											class="hidden"
											@change="onFileInputChange"
										/>

										<!-- BELUM ADA FILE -->
										<div v-if="!activeFileUrl" class="flex flex-col items-center justify-center py-2">
											<svg
												class="h-8 w-8 text-[#8c9eb5]"
												fill="none"
												stroke="currentColor"
												stroke-width="1.8"
												viewBox="0 0 24 24"
											>
												<path
													stroke-linecap="round"
													stroke-linejoin="round"
													d="M12 16.5V9.75m0 0l3 3m-3-3l-3 3M6.75 19.5a4.5 4.5 0 01-1.41-8.775 5.25 5.25 0 0110.233-2.33 3 3 0 013.758 3.848A3.752 3.752 0 0118 19.5H6.75z"
												/>
											</svg>
											<p class="mt-1.5 font-inter text-[12px] text-[#7188a3]">
												Upload file atau seret bukti ke form ini
											</p>
											<button
												type="button"
												@click="fileInputRef?.click()"
												class="mt-2.5 rounded-[8px] border border-[#a6b7cb] bg-white px-5 py-1 font-inter text-[12px] font-semibold text-[#5a718d] transition hover:bg-slate-50 shadow-xs focus:outline-none cursor-pointer"
											>
												Upload
											</button>
										</div>

										<!-- SUDAH ADA FILE: PDF -->
										<div v-else-if="activeFileIsPdf" class="w-full flex flex-col sm:flex-row items-center justify-between gap-3 rounded-[10px] border border-[#d6e0ee] bg-white px-4 py-3 text-left">
											<div class="flex items-center gap-3 min-w-0 w-full sm:w-auto">
												<div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-red-100 text-red-600 font-bold text-xs">
													PDF
												</div>
												<div class="min-w-0">
													<p class="truncate font-inter text-xs font-semibold text-[#1e3456]">{{ activeFileName || 'Bukti.pdf' }}</p>
													<p class="font-inter text-[11px] text-[#7188a3]">Dokumen PDF</p>
												</div>
											</div>
											<div class="flex items-center gap-2 shrink-0">
												<a
													:href="activeFileUrl"
													target="_blank"
													rel="noopener noreferrer"
													class="rounded-[8px] border border-[#d6e0ee] bg-slate-50 px-3 py-1.5 font-poppins text-xs font-semibold text-[#183669] transition hover:border-[#183669]"
												>
													Buka PDF
												</a>
												<button
													type="button"
													@click="fileInputRef?.click()"
													class="rounded-[8px] bg-[#ffe58f] px-3 py-1.5 font-poppins text-xs font-semibold text-[#d46b08] transition hover:bg-[#ffd666] focus:outline-none cursor-pointer"
												>
													Ganti File
												</button>
											</div>
										</div>

										<!-- SUDAH ADA FILE: GAMBAR (DI DALAM DROPZONE) -->
										<div v-else class="flex flex-col items-center justify-center w-full">
											<div class="relative max-h-[200px] max-w-full rounded-[10px] overflow-hidden border border-[#d6e0ee] bg-white p-1.5 flex items-center justify-center group shadow-xs">
												<img
													:src="activeFileUrl"
													alt="Preview Bukti"
													class="max-h-[184px] w-auto object-contain rounded-[6px]"
												/>
												<div class="absolute inset-0 bg-black/40 opacity-100 sm:opacity-0 sm:group-hover:opacity-100 flex items-center justify-center gap-2 transition-opacity rounded-[10px]">
													<button
														type="button"
														@click.stop.prevent="showImagePreview = true"
														class="flex h-8 w-8 items-center justify-center rounded-full bg-black/65 text-white shadow-sm hover:bg-black/85 hover:scale-110 active:scale-95 transition cursor-pointer focus:outline-none"
														title="Lihat Gambar"
													>
														<svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
															<path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607zM10.5 7.5v6m3-3h-6" />
														</svg>
													</button>
													<button
														type="button"
														@click.stop.prevent="fileInputRef?.click()"
														class="flex h-8 w-8 items-center justify-center rounded-full bg-amber-500/90 text-white shadow-sm hover:bg-amber-600 hover:scale-110 active:scale-95 transition cursor-pointer focus:outline-none"
														title="Ganti File"
													>
														<svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
															<path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
														</svg>
													</button>
												</div>
											</div>
											<p class="mt-2 font-inter text-[11px] text-[#7188a3]">
												Seret file baru atau tekan ikon pensil untuk mengganti bukti
											</p>
										</div>
									</div>

									<!-- Preview Mode (Read-only) -->
									<div v-else class="mt-1.5">
										<div v-if="!activeFileUrl" class="rounded-[10px] border border-[#d6e0ee] bg-[#f8fafc] px-3.5 py-2.5 font-inter text-xs text-slate-400">
											Tidak ada file bukti.
										</div>
										<div v-else-if="activeFileIsPdf" class="flex items-center justify-between gap-3 rounded-[10px] border border-[#d6e0ee] bg-[#f8fafc] px-4 py-3">
											<div class="flex items-center gap-3 min-w-0">
												<div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-red-100 text-red-600 font-bold text-xs">
													PDF
												</div>
												<div class="min-w-0">
													<p class="truncate font-inter text-xs font-semibold text-[#1e3456]">{{ activeFileName || 'Bukti.pdf' }}</p>
													<p class="font-inter text-[11px] text-[#7188a3]">Dokumen PDF</p>
												</div>
											</div>
											<a
												:href="activeFileUrl"
												target="_blank"
												rel="noopener noreferrer"
												class="shrink-0 rounded-[8px] bg-[#183669] px-3.5 py-1.5 font-poppins text-xs font-semibold text-white transition hover:bg-[#122b54]"
											>
												Buka PDF
											</a>
										</div>
										<div v-else class="flex flex-col items-start">
											<button
												type="button"
												@click="showImagePreview = true"
												class="overflow-hidden rounded-[10px] border border-[#d6e0ee] bg-[#f8fafc] cursor-pointer focus:outline-none"
												title="Tekan untuk melihat ukuran penuh"
											>
												<img
													:src="activeFileUrl"
													alt="Preview Bukti"
													class="max-h-52 w-auto object-contain"
												/>
											</button>
											<p class="mt-1.5 font-inter text-[11px] italic text-[#7188a3]">
												<span class="text-red-500">*</span>Tekan gambar untuk melihat ukuran penuh
											</p>
										</div>
									</div>

									<p v-if="errors.bukti_sertifikat" class="mt-1 font-inter text-[11px] font-medium text-red-500">
										{{ errors.bukti_sertifikat }}
									</p>
								</div>
							</div>

							<!-- FOOTER -->
							<div class="mt-6 sm:mt-8 flex flex-row items-center justify-center sm:justify-end gap-3 sm:gap-4 pt-3 sm:pt-4 border-t border-slate-100">
								<button
									type="button"
									@click="handleClose"
									:disabled="isSubmitting"
									class="h-[42px] sm:h-[44px] min-w-[120px] sm:min-w-[140px] px-5 sm:px-6 rounded-[10px] border border-[#d6e0ee] bg-white font-poppins text-[13px] sm:text-[14px] font-bold text-[#183669] transition hover:border-[#183669] hover:bg-slate-50 focus:outline-none active:scale-98 cursor-pointer disabled:opacity-60"
								>
									{{ isPreview ? 'Tutup' : 'Kembali' }}
								</button>

								<button
									v-if="isPreview"
									type="button"
									@click="$emit('switch-edit')"
									class="h-[42px] sm:h-[44px] min-w-[120px] sm:min-w-[140px] px-5 sm:px-6 rounded-[10px] bg-[#ffe58f] font-poppins text-[13px] sm:text-[14px] font-bold text-[#d46b08] transition hover:bg-[#ffd666] focus:outline-none active:scale-98 cursor-pointer"
								>
									Edit Data
								</button>

								<button
									v-else
									type="submit"
									:disabled="isSubmitting"
									class="inline-flex h-[42px] sm:h-[44px] min-w-[120px] sm:min-w-[140px] items-center justify-center gap-2 px-5 sm:px-6 rounded-[10px] bg-[#183669] font-poppins text-[13px] sm:text-[14px] font-bold text-white shadow-sm transition hover:bg-[#122b54] active:scale-98 focus:outline-none cursor-pointer disabled:cursor-wait disabled:opacity-70"
								>
									<svg v-if="isSubmitting" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
										<circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
										<path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z" />
									</svg>
									<span>{{ isEdit ? 'Simpan Perubahan' : 'Submit' }}</span>
								</button>
							</div>
						</form>
					</div>
				</Transition>
			</div>
		</Transition>

		<!-- Fullscreen Image Preview -->
		<ImagePreviewModal
			:show="showImagePreview"
			:images="activeFileUrl ? [activeFileUrl] : []"
			:initial-index="0"
			@close="showImagePreview = false"
		/>
	</Teleport>
</template>
