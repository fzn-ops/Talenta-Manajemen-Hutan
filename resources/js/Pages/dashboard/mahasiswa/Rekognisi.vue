<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';

import MahasiswaLayout from '@/Layouts/dashboard/MahasiswaLayout.vue';
import ToastNotification from '@/Components/dashboard/ToastNotification.vue';
import SearchBarTable from '@/Components/dashboard/SearchBarTable.vue';
import TablePagination from '@/Components/dashboard/TablePagination.vue';
import DeleteModal from '@/Components/dashboard/DeleteModal.vue';
import EditButtonTable from '@/Components/dashboard/EditButtonTable.vue';
import DeleteButtonTable from '@/Components/dashboard/DeleteButtonTable.vue';
import PreviewButtonTable from '@/Components/dashboard/PreviewButtonTable.vue';
import TableSkeleton from '@/Components/dashboard/TableSkeleton.vue';
import ImagePreviewModal from '@/Components/dashboard/ImagePreviewModal.vue';
import RekognisiModal from '@/Components/dashboard/mahasiswa/RekognisiModal.vue';

const props = defineProps({
	rekognisiData: {
		type: Object,
		default: () => ({ data: [], total: 0, current_page: 1, last_page: 1, per_page: 9 }),
	},
	filters: {
		type: Object,
		default: () => ({}),
	},
	summary: {
		type: Object,
		default: () => ({
			total: 0,
			highest_kategori: null,
			bidang_counts: {},
			total_bidang: 0,
		}),
	},
});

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
	{ value: 'lokal_pt', label: 'Lokal / PT' },
];

const getBidangLabel = (val) => bidangOptions.find((b) => b.value === val)?.label || val || '-';
const getKategoriLabel = (val) => kategoriOptions.find((k) => k.value === val)?.label || val || '-';

const getBidangBadgeClass = (val) => {
	const map = {
		kompetisi: 'bg-indigo-50 text-indigo-700 border-indigo-200',
		pengakuan: 'bg-sky-50 text-sky-700 border-sky-200',
		penghargaan: 'bg-amber-50 text-amber-700 border-amber-200',
		organisasi: 'bg-emerald-50 text-emerald-700 border-emerald-200',
		hasil_karya: 'bg-purple-50 text-purple-700 border-purple-200',
		kewirausahaan: 'bg-orange-50 text-orange-700 border-orange-200',
		aksi_kemanusiaan: 'bg-rose-50 text-rose-700 border-rose-200',
	};
	return map[val] || 'bg-slate-100 text-slate-700 border-slate-200';
};

const getKategoriBadgeClass = (val) => {
	const map = {
		internasional: 'bg-violet-600 text-white border-violet-500',
		regional: 'bg-blue-600 text-white border-blue-500',
		nasional: 'bg-teal-600 text-white border-teal-500',
		provinsi: 'bg-amber-500 text-white border-amber-400',
		lokal_pt: 'bg-slate-700 text-white border-slate-600',
	};
	return map[val] || 'bg-slate-700 text-white border-slate-600';
};

const getKategoriSoftBadgeClass = (val) => {
	const map = {
		internasional: 'bg-violet-50 text-violet-700 border-violet-200',
		regional: 'bg-blue-50 text-blue-700 border-blue-200',
		nasional: 'bg-teal-50 text-teal-700 border-teal-200',
		provinsi: 'bg-amber-50 text-amber-700 border-amber-200',
		lokal_pt: 'bg-slate-100 text-slate-700 border-slate-200',
	};
	return map[val] || 'bg-slate-100 text-slate-700 border-slate-200';
};

// ==============================
// 1. VIEW MODE, FILTER & SEARCH STATE
// ==============================
const viewMode = ref('grid'); // 'grid' | 'table'
const searchQuery = ref(props.filters?.search || '');
const filterBidang = ref(props.filters?.bidang || '');
const filterKategori = ref(props.filters?.kategori || '');
const showFilter = ref(false);

const sortColumn = ref(props.filters?.sort || 'updated_at');
const sortDirection = ref(props.filters?.direction || 'desc');

const currentPage = ref(props.rekognisiData?.current_page || 1);
const totalPages = computed(() => props.rekognisiData?.last_page || 1);
const rowsPerPage = ref(Number(props.rekognisiData?.per_page || props.filters?.per_page || 9));
const isLoading = ref(false);

const hasActiveDropdownFilter = computed(() => Boolean(filterKategori.value));
const hasAnyFilter = computed(() => Boolean(searchQuery.value || filterBidang.value || filterKategori.value));

const skeletonCount = computed(() => {
	const count = props.rekognisiData?.data?.length || 0;
	return count > 0 ? count : 6;
});

const getRowNumber = (index) => {
	if (sortColumn.value === 'id' && sortDirection.value === 'desc') {
		const total = props.rekognisiData?.total || 0;
		return total - ((currentPage.value - 1) * rowsPerPage.value + index);
	}
	return (props.rekognisiData?.from || 1) + index;
};

onMounted(() => {
	if (window.innerWidth < 768 && !props.filters?.per_page) {
		rowsPerPage.value = 6;
	}
});

// ==============================
// 2. FETCH DATA
// ==============================
const fetchRekognisi = (page = null) => {
	isLoading.value = true;
	const targetPage = page !== null ? page : currentPage.value;

	router.get(
		'/mahasiswa/rekognisi',
		{
			search: searchQuery.value || undefined,
			bidang: filterBidang.value || undefined,
			kategori: filterKategori.value || undefined,
			sort: sortColumn.value || undefined,
			direction: sortDirection.value || undefined,
			per_page: rowsPerPage.value || undefined,
			page: targetPage > 1 ? targetPage : undefined,
		},
		{
			preserveState: true,
			preserveScroll: true,
			replace: true,
			onFinish: () => {
				isLoading.value = false;
			},
		}
	);
};

let filterTimer = null;
watch([searchQuery, filterBidang, filterKategori], () => {
	currentPage.value = 1;
	clearTimeout(filterTimer);
	filterTimer = setTimeout(() => {
		fetchRekognisi(1);
	}, 250);
});

watch(
	() => props.rekognisiData?.current_page,
	(newPage) => {
		if (newPage && newPage !== currentPage.value) {
			currentPage.value = newPage;
		}
	}
);

onUnmounted(() => {
	if (filterTimer) clearTimeout(filterTimer);
});

const resetAllFilters = () => {
	searchQuery.value = '';
	filterBidang.value = '';
	filterKategori.value = '';
	showFilter.value = false;
};

const handleSort = (column) => {
	if (isLoading.value) return;
	if (sortColumn.value === column) {
		sortDirection.value = sortDirection.value === 'asc' ? 'desc' : 'asc';
	} else {
		sortColumn.value = column;
		sortDirection.value = column === 'id' || column === 'updated_at' ? 'desc' : 'asc';
	}
	fetchRekognisi(currentPage.value);
};

const handlePageChange = (newPage) => {
	if (isLoading.value) return;
	currentPage.value = newPage;
	fetchRekognisi(newPage);
};

const handleRowsPerPageChange = (newRows) => {
	if (isLoading.value) return;
	rowsPerPage.value = newRows;
	currentPage.value = 1;
	fetchRekognisi(1);
};

// ==============================
// 3. TOAST NOTIFICATION
// ==============================
const toast = ref({ show: false, message: '', type: 'success' });
const showToast = (message, type = 'success') => {
	toast.value.show = false;
	setTimeout(() => {
		toast.value = { show: true, message, type };
	}, 50);
};

const page = usePage();
watch(
	() => page.props.flash?.success,
	(msg) => {
		if (msg) showToast(msg, 'success');
	},
	{ immediate: true }
);
watch(
	() => page.props.flash?.error,
	(msg) => {
		if (msg) showToast(msg, 'error');
	},
	{ immediate: true }
);

// ==============================
// 4. MODAL CREATE / EDIT / PREVIEW
// ==============================
const showFormModal = ref(false);
const modalMode = ref('create');
const selectedItem = ref(null);
const isSubmitting = ref(false);

const openTambah = () => {
	selectedItem.value = null;
	modalMode.value = 'create';
	showFormModal.value = true;
};

const openPreview = (item) => {
	selectedItem.value = { ...item };
	modalMode.value = 'preview';
	showFormModal.value = true;
};

const openEdit = (item) => {
	selectedItem.value = { ...item };
	modalMode.value = 'edit';
	showFormModal.value = true;
};

const handleFormSubmit = (payload) => {
	isSubmitting.value = true;
	const formData = new FormData();
	formData.append('nama_kegiatan', payload.nama_kegiatan);
	formData.append('bidang', payload.bidang);
	formData.append('kategori', payload.kategori);
	formData.append('deskripsi', payload.deskripsi);
	if (payload.bukti_sertifikat instanceof File) {
		formData.append('bukti_sertifikat', payload.bukti_sertifikat);
	}

	const url = modalMode.value === 'edit' && payload.id
		? `/mahasiswa/rekognisi/${payload.id}`
		: '/mahasiswa/rekognisi';

	router.post(url, formData, {
		preserveScroll: true,
		forceFormData: true,
		onSuccess: () => {
			showFormModal.value = false;
		},
		onError: (errs) => {
			const firstErr = Object.values(errs)[0] || 'Gagal menyimpan data rekognisi.';
			showToast(firstErr, 'error');
		},
		onFinish: () => {
			isSubmitting.value = false;
		},
	});
};

// ==============================
// 5. DELETE MODAL
// ==============================
const showDeleteModal = ref(false);
const itemToDelete = ref(null);

const openDeleteModal = (item) => {
	itemToDelete.value = item;
	showDeleteModal.value = true;
};

const executeDelete = () => {
	if (!itemToDelete.value) return;
	router.delete(`/mahasiswa/rekognisi/${itemToDelete.value.id}`, {
		preserveScroll: true,
		onSuccess: () => {
			showDeleteModal.value = false;
			itemToDelete.value = null;
		},
		onError: () => {
			showToast('Gagal menghapus data rekognisi.', 'error');
		},
	});
};

// ==============================
// 6. MEDIA & FORMAT HELPERS
// ==============================
const getFileUrl = (path) => {
	if (!path || typeof path !== 'string') return '';
	if (path.startsWith('http://') || path.startsWith('https://') || path.startsWith('blob:') || path.startsWith('data:')) return path;
	if (path.startsWith('/storage/')) return path;
	if (path.startsWith('storage/')) return `/${path}`;
	if (path.startsWith('/')) return path;
	return `/storage/${path}`;
};

const isPdf = (path) => {
	return typeof path === 'string' && path.toLowerCase().split('?')[0].endsWith('.pdf');
};

const getFileName = (path) => {
	if (!path || typeof path !== 'string') return 'Dokumen.pdf';
	return path.split('/').pop();
};

const formatDate = (dateStr) => {
	if (!dateStr) return '';
	try {
		return new Date(dateStr).toLocaleDateString('id-ID', {
			day: 'numeric',
			month: 'short',
			year: 'numeric',
		});
	} catch {
		return '';
	}
};

const showImageModal = ref(false);
const activeImageUrl = ref('');

const openImagePreview = (path) => {
	const url = getFileUrl(path);
	if (!url) return;
	if (isPdf(path)) {
		window.open(url, '_blank', 'noopener,noreferrer');
		return;
	}
	activeImageUrl.value = url;
	showImageModal.value = true;
};
</script>

<template>
	<Head title="Rekognisi" />

	<MahasiswaLayout>
		<section class="mx-auto w-full max-w-[1520px] px-4 pt-6 pb-24 font-poppins sm:px-6 sm:py-8 lg:px-8">
			<div class="space-y-6">
				<!-- TOAST -->
				<Transition
					enter-active-class="transition-all transform duration-500 ease-out"
					enter-from-class="translate-x-12 opacity-0"
					enter-to-class="translate-x-0 opacity-100"
					leave-active-class="transition-all transform duration-300 ease-in"
					leave-from-class="translate-x-0 opacity-100"
					leave-to-class="translate-x-12 opacity-0"
				>
					<div v-if="toast.show" class="fixed top-8 right-8 z-[100]">
						<ToastNotification :message="toast.message" :show="true" :type="toast.type" @close="toast.show = false" />
					</div>
				</Transition>

				<!-- PAGE HEADER + STRIP RINGKASAN CAPAIAN -->
				<div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
					<div class="space-y-1.5">
						<h1 class="mt-1 text-[34px] font-bold leading-[1.02] tracking-[-0.03em] text-[#17334F] sm:text-[42px] lg:text-[48px]">
							Portofolio Rekognisi
						</h1>
						<p class="mt-1.5 font-inter text-[14px] font-medium leading-tight text-[#4d6786] sm:text-[16px]">
							Dokumentasikan prestasi, karya, dan pengalaman terbaikmu disini!
						</p>
					</div>

					<!-- Ringkasan Mini Capaian (1 Baris Ringkas) -->
					<div class="flex flex-wrap items-center gap-2.5 sm:gap-3 font-inter">
						<div class="flex items-center gap-2.5 rounded-xl border border-[#d6e0ee] bg-white px-3.5 py-2 shadow-2xs">
							<span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#416f65]/10 text-[#416f65]">
								<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
									<path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 013 3h-15a3 3 0 013-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 01-.982-3.172M9.497 14.25a7.454 7.454 0 00.981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 007.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 002.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 012.916.52 6.003 6.003 0 01-5.395 4.972m0 0a6.726 6.726 0 01-2.749 1.35m0 0a6.772 6.772 0 01-3.044 0" />
								</svg>
							</span>
							<div>
								<p class="text-[10.5px] font-semibold uppercase tracking-wider text-slate-400">Total Rekognisi</p>
								<p class="font-poppins text-sm font-bold text-[#17334F]">{{ summary.total || 0 }} Capaian</p>
							</div>
						</div>

						<div class="flex items-center gap-2.5 rounded-xl border border-[#d6e0ee] bg-white px-3.5 py-2 shadow-2xs">
							<span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
								<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
									<path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
								</svg>
							</span>
							<div>
								<p class="text-[10.5px] font-semibold uppercase tracking-wider text-slate-400">Tingkat Tertinggi</p>
								<p class="font-poppins text-sm font-bold text-[#17334F]">
									{{ summary.highest_kategori ? getKategoriLabel(summary.highest_kategori) : 'Belum Ada' }}
								</p>
							</div>
						</div>

						<div class="flex items-center gap-2.5 rounded-xl border border-[#d6e0ee] bg-white px-3.5 py-2 shadow-2xs">
							<span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#183669]/10 text-[#183669]">
								<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
									<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
								</svg>
							</span>
							<div>
								<p class="text-[10.5px] font-semibold uppercase tracking-wider text-slate-400">Bidang Ditekuni</p>
								<p class="font-poppins text-sm font-bold text-[#17334F]">{{ summary.total_bidang || 0 }} / 7 Bidang</p>
							</div>
						</div>
					</div>
				</div>

				<!-- TOP BAR (SEARCH, FILTER TINGKAT, VIEW TOGGLE, TAMBAH) -->
				<div class="flex flex-row items-center gap-2.5 sm:gap-3 w-full">
					<SearchBarTable
						class="w-full flex-1 min-w-0"
						placeholder="Cari nama kegiatan atau deskripsi rekognisi..."
						v-model="searchQuery"
					/>

					<div class="flex items-center justify-end gap-2 sm:gap-2.5 shrink-0">
						<!-- Filter Kategori Tingkat Dropdown -->
						<div class="relative">
							<button
								type="button"
								@click="showFilter = !showFilter"
								class="relative flex h-[46px] w-[46px] shrink-0 items-center justify-center rounded-[10px] border-2 bg-transparent text-[#183669] transition-colors hover:border-[#8ea9cb] focus:outline-none select-none cursor-pointer"
								:class="showFilter || hasActiveDropdownFilter ? 'border-[#183669]' : 'border-[#d6e0ee]'"
								title="Filter Kategori Tingkat"
							>
								<img src="/assets/icons/filter.svg" alt="Filter Icon" class="h-5 w-5 shrink-0 object-contain pointer-events-none" />
								<span v-if="hasActiveDropdownFilter" class="absolute top-2.5 right-2.5 h-2 w-2 rounded-full bg-[#ef4444] ring-2 ring-[#eef2f7]"></span>
							</button>

							<Transition
								enter-active-class="transition duration-150 ease-out"
								enter-from-class="transform scale-95 opacity-0 translate-y-1"
								enter-to-class="transform scale-100 opacity-100 translate-y-0"
								leave-active-class="transition duration-100 ease-in"
								leave-from-class="transform scale-100 opacity-100 translate-y-0"
								leave-to-class="transform scale-95 opacity-0 translate-y-1"
							>
								<div
									v-if="showFilter"
									class="absolute right-0 top-14 z-40 w-64 max-w-[calc(100vw-32px)] rounded-[14px] border border-[#d6e0ee] bg-white p-3.5 shadow-2xl ring-1 ring-black/10 font-inter"
								>
									<div class="flex items-center justify-between border-b border-[#f0f4f9] pb-2 mb-2.5">
										<p class="font-poppins text-xs font-bold text-[#183669]">Filter Kategori Tingkat</p>
										<button
											v-if="hasActiveDropdownFilter"
											type="button"
											@click="filterKategori = ''; showFilter = false"
											class="text-[11px] font-semibold text-[#dc2626] hover:underline cursor-pointer"
										>
											Reset
										</button>
									</div>

									<div class="space-y-1">
										<button
											type="button"
											@click="filterKategori = ''; showFilter = false"
											:class="!filterKategori ? 'bg-[#f0f4f9] font-bold text-[#183669]' : 'text-[#334155] font-medium hover:bg-[#f8fafc]'"
											class="flex w-full items-center justify-between rounded-lg px-2.5 py-1.5 text-left text-xs transition cursor-pointer"
										>
											<span>Semua Tingkat</span>
											<svg v-if="!filterKategori" class="h-3.5 w-3.5 text-[#183669]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
												<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
											</svg>
										</button>
										<button
											v-for="opt in kategoriOptions"
											:key="opt.value"
											type="button"
											@click="filterKategori = filterKategori === opt.value ? '' : opt.value; showFilter = false"
											:class="filterKategori === opt.value ? 'bg-[#f0f4f9] font-bold text-[#183669]' : 'text-[#334155] font-medium hover:bg-[#f8fafc]'"
											class="flex w-full items-center justify-between rounded-lg px-2.5 py-1.5 text-left text-xs transition cursor-pointer"
										>
											<span>{{ opt.label }}</span>
											<svg v-if="filterKategori === opt.value" class="h-3.5 w-3.5 text-[#183669]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
												<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
											</svg>
										</button>
									</div>
								</div>
							</Transition>
						</div>

						<div v-if="showFilter" @click="showFilter = false" class="fixed inset-0 z-30"></div>

						<!-- Toggle View: Kartu / Tabel -->
						<div class="hidden sm:flex h-[46px] items-center rounded-[10px] border-2 border-[#d6e0ee] bg-white p-1">
							<button
								type="button"
								@click="viewMode = 'grid'"
								:class="viewMode === 'grid' ? 'bg-[#183669] text-white shadow-xs' : 'text-slate-500 hover:text-[#183669]'"
								class="flex h-full items-center justify-center rounded-[7px] px-2.5 transition cursor-pointer focus:outline-none"
								title="Tampilan Kartu Portofolio"
							>
								<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
									<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
								</svg>
							</button>
							<button
								type="button"
								@click="viewMode = 'table'"
								:class="viewMode === 'table' ? 'bg-[#183669] text-white shadow-xs' : 'text-slate-500 hover:text-[#183669]'"
								class="flex h-full items-center justify-center rounded-[7px] px-2.5 transition cursor-pointer focus:outline-none"
								title="Tampilan Tabel"
							>
								<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
									<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
								</svg>
							</button>
						</div>

						<!-- Tombol Tambah -->
						<button
							type="button"
							@click="openTambah"
							class="flex h-[46px] w-[46px] sm:w-auto shrink-0 items-center justify-center gap-2 rounded-[10px] bg-[#183669] px-0 sm:px-6 font-poppins text-[14px] sm:text-[15px] font-semibold text-white shadow-sm transition hover:bg-[#122b54] active:scale-95 focus:outline-none select-none cursor-pointer"
						>
							<svg class="h-5 w-5 shrink-0 text-white" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
								<path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
							</svg>
							<span class="hidden sm:inline">Tambah</span>
						</button>
					</div>
				</div>

				<!-- QUICK FILTER PILLS (BIDANG REKOGNISI) -->
				<div class="flex flex-wrap items-center gap-2">
					<button
						type="button"
						:disabled="isLoading"
						@click="filterBidang = ''"
						:class="[
							!filterBidang
								? 'bg-[#183669] text-white border-[#183669] shadow-xs'
								: 'bg-white text-[#4d6786] border-[#d6e0ee] hover:border-[#183669] hover:text-[#183669]',
							isLoading ? 'cursor-wait opacity-80' : 'cursor-pointer',
						]"
						class="inline-flex items-center gap-1.5 rounded-full border px-4 py-1.5 font-inter text-[12px] sm:text-[13px] font-semibold transition select-none focus:outline-none"
					>
						<span>Semua</span>
						<span
							class="rounded-full px-1.5 py-0.2 text-[10.5px] font-bold"
							:class="!filterBidang ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'"
						>
							{{ summary.total || 0 }}
						</span>
					</button>

					<button
						v-for="opt in bidangOptions"
						:key="opt.value"
						type="button"
						:disabled="isLoading"
						@click="filterBidang = filterBidang === opt.value ? '' : opt.value"
						:class="[
							filterBidang === opt.value
								? 'bg-[#183669] text-white border-[#183669] shadow-xs'
								: 'bg-white text-[#4d6786] border-[#d6e0ee] hover:border-[#183669] hover:text-[#183669]',
							isLoading ? 'cursor-wait opacity-80' : 'cursor-pointer',
						]"
						class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 font-inter text-[12px] sm:text-[13px] font-semibold transition select-none focus:outline-none"
					>
						<span>{{ opt.label }}</span>
						<span
							v-if="summary.bidang_counts?.[opt.value]"
							class="rounded-full px-1.5 py-0.2 text-[10.5px] font-bold"
							:class="filterBidang === opt.value ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'"
						>
							{{ summary.bidang_counts[opt.value] }}
						</span>
					</button>
				</div>

				<!-- ========================================== -->
				<!-- VIEW 1: GRID KARTU PORTOFOLIO (DEFAULT)    -->
				<!-- ========================================== -->
				<div v-if="viewMode === 'grid'">
					<!-- Skeleton Cards -->
					<div v-if="isLoading" class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 animate-pulse select-none">
						<div
							v-for="n in skeletonCount"
							:key="'card-skel-' + n"
							class="overflow-hidden rounded-2xl border border-[#d6e0ee] bg-white shadow-xs"
						>
							<div class="h-44 w-full bg-slate-200"></div>
							<div class="p-4 sm:p-5 space-y-3">
								<div class="flex items-center justify-between">
									<div class="h-5 w-24 rounded-full bg-slate-200"></div>
									<div class="h-3.5 w-16 rounded bg-slate-200"></div>
								</div>
								<div class="space-y-1.5">
									<div class="h-4 w-11/12 rounded bg-slate-200"></div>
									<div class="h-4 w-2/3 rounded bg-slate-200"></div>
								</div>
								<div class="h-3 w-full rounded bg-slate-100"></div>
								<div class="flex items-center justify-between pt-2 border-t border-slate-100">
									<div class="h-3.5 w-20 rounded bg-slate-200"></div>
									<div class="h-7 w-20 rounded-lg bg-slate-200"></div>
								</div>
							</div>
						</div>
					</div>

					<!-- Empty State -->
					<div
						v-else-if="!rekognisiData?.data?.length"
						class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-[#cbd5e1] bg-white px-6 py-16 text-center"
					>
						<div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-[#416f65]/10 text-[#416f65]">
							<svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
								<path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 013 3h-15a3 3 0 013-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 01-.982-3.172M9.497 14.25a7.454 7.454 0 00.981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 007.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 002.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 012.916.52 6.003 6.003 0 01-5.395 4.972m0 0a6.726 6.726 0 01-2.749 1.35m0 0a6.772 6.772 0 01-3.044 0" />
							</svg>
						</div>
						<h3 class="mt-4 text-base font-bold text-[#17334F]">
							{{ hasAnyFilter ? 'Rekognisi tidak ditemukan' : 'Portofolio Rekognisi Masih Kosong' }}
						</h3>
						<p class="mt-1 max-w-md font-inter text-xs sm:text-sm text-slate-500">
							{{ hasAnyFilter
								? 'Coba ubah kata kunci pencarian atau reset filter yang sedang aktif.'
								: 'Mulai catat prestasi kompetisi, penghargaan, kepengurusan organisasi, karya, atau pengalaman rekognisimu.' }}
						</p>
						<button
							v-if="hasAnyFilter"
							type="button"
							@click="resetAllFilters"
							class="mt-5 rounded-[10px] border border-[#d6e0ee] bg-white px-5 py-2.5 text-xs sm:text-sm font-semibold text-[#183669] transition hover:border-[#183669] cursor-pointer"
						>
							Reset Filter
						</button>
						<button
							v-else
							type="button"
							@click="openTambah"
							class="mt-5 inline-flex items-center gap-2 rounded-[10px] bg-[#183669] px-5 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-xs transition hover:bg-[#122b54] cursor-pointer"
						>
							<svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
								<path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
							</svg>
							<span>Tambah Rekognisi Pertama</span>
						</button>
					</div>

					<!-- Portfolio Cards Grid -->
					<div v-else class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
						<article
							v-for="item in rekognisiData.data"
							:key="item.id"
							@click="openPreview(item)"
							class="group flex flex-col overflow-hidden rounded-2xl border border-[#d6e0ee] bg-white shadow-xs transition-all duration-200 hover:-translate-y-1 hover:border-[#9eb6d4] hover:shadow-md cursor-pointer"
						>
							<!-- Thumbnail Bukti / Cover -->
							<div class="relative h-44 w-full overflow-hidden bg-slate-100 border-b border-slate-100">
								<!-- Jika Gambar -->
								<img
									v-if="item.bukti_sertifikat && !isPdf(item.bukti_sertifikat)"
									:src="getFileUrl(item.bukti_sertifikat)"
									:alt="item.nama_kegiatan"
									class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
								/>

								<!-- Jika PDF -->
								<div
									v-else-if="item.bukti_sertifikat && isPdf(item.bukti_sertifikat)"
									class="flex h-full w-full flex-col items-center justify-center bg-gradient-to-br from-[#f8fafc] via-[#f1f5f9] to-[#e2e8f0] px-6 text-center"
								>
									<div class="flex h-12 w-12 items-center justify-center rounded-xl bg-red-100 text-red-600 font-extrabold text-sm shadow-2xs ring-1 ring-red-200">
										PDF
									</div>
									<p class="mt-2.5 max-w-full truncate font-inter text-xs font-semibold text-[#17334F]">
										{{ getFileName(item.bukti_sertifikat) }}
									</p>
									<p class="mt-0.5 font-inter text-[11px] text-slate-500">Dokumen Bukti PDF</p>
								</div>

								<!-- Fallback jika kosong -->
								<div v-else class="flex h-full w-full items-center justify-center text-xs text-slate-400">
									Tidak ada lampiran bukti
								</div>

								<!-- Overlay Gradient Halus di Atas -->
								<div class="pointer-events-none absolute inset-x-0 top-0 h-16 bg-gradient-to-b from-slate-900/35 to-transparent"></div>

								<!-- Badge Kategori Tingkat (Kiri Atas) -->
								<span
									:class="[
										'absolute left-3 top-3 inline-flex items-center rounded-full border px-2.5 py-0.5 font-inter text-[10.5px] font-bold uppercase tracking-wider shadow-xs',
										getKategoriBadgeClass(item.kategori),
									]"
								>
									{{ getKategoriLabel(item.kategori) }}
								</span>

								<!-- Quick Action Buttons (Kanan Atas) -->
								<div class="absolute right-3 top-3 flex items-center gap-1.5" @click.stop>
									<EditButtonTable @click="openEdit(item)" title="Edit Rekognisi" />
									<DeleteButtonTable @click="openDeleteModal(item)" title="Hapus Rekognisi" />
								</div>
							</div>

							<!-- Body Kartu -->
							<div class="flex flex-1 flex-col justify-between p-4 sm:p-5">
								<div>
									<div class="flex items-center justify-between gap-2">
										<span :class="['inline-flex items-center rounded-full border px-2.5 py-0.5 font-inter text-[11px] font-semibold', getBidangBadgeClass(item.bidang)]">
											{{ getBidangLabel(item.bidang) }}
										</span>
										<span class="font-inter text-[11px] font-medium text-slate-400">
											{{ formatDate(item.created_at) }}
										</span>
									</div>

									<h3 class="mt-2.5 font-poppins text-[15px] sm:text-[16px] font-bold leading-snug text-[#17334F] line-clamp-2 group-hover:text-[#416f65] transition-colors">
										{{ item.nama_kegiatan }}
									</h3>

									<p class="mt-1.5 font-inter text-xs leading-relaxed text-slate-500 line-clamp-2">
										{{ item.deskripsi }}
									</p>
								</div>

								<!-- Footer Kartu -->
								<div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3">
									<span class="inline-flex items-center gap-1 font-inter text-xs font-semibold text-[#416f65]">
										<span>Lihat Detail</span>
										<svg class="h-3.5 w-3.5 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
											<path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
										</svg>
									</span>

									<button
										v-if="item.bukti_sertifikat"
										type="button"
										@click.stop="openImagePreview(item.bukti_sertifikat)"
										class="inline-flex items-center gap-1 rounded-lg border border-[#d6e0ee] bg-slate-50 px-2.5 py-1 font-inter text-[11.5px] font-semibold text-[#183669] transition hover:border-[#183669] hover:bg-white cursor-pointer"
									>
										<span>{{ isPdf(item.bukti_sertifikat) ? 'Buka PDF' : 'Lihat Bukti' }}</span>
									</button>
								</div>
							</div>
						</article>
					</div>
				</div>

				<!-- ========================================== -->
				<!-- VIEW 2: TABEL RINGKAS (OPSIONAL)           -->
				<!-- ========================================== -->
				<div v-else :class="['overflow-x-auto lg:overflow-visible rounded-[12px] bg-white shadow-sm ring-1 ring-[#d6e0ee] transition-all', isLoading ? 'cursor-wait' : '']">
					<div class="overflow-x-auto lg:overflow-visible">
						<table class="w-full min-w-[920px] table-fixed border-separate border-spacing-0 text-sm">
							<thead class="bg-[#416f65]">
								<tr class="h-[48px]">
									<th class="w-[60px] px-2 py-2.5 text-center font-poppins text-[13px] font-semibold text-white select-none border-r border-white/15 lg:border-r-0 rounded-tl-[12px]">
										<button type="button" :disabled="isLoading" @click="handleSort('id')" class="group relative inline-flex items-center justify-center mx-auto transition-colors hover:text-white/80 focus:outline-none whitespace-nowrap cursor-pointer">
											<span>No</span>
											<span class="absolute left-full ml-1 top-1/2 -translate-y-1/2 inline-flex shrink-0 items-center text-white/70 group-hover:text-white">
												<svg v-if="sortColumn === 'id'" :class="['h-3.5 w-3.5 text-white transition-transform duration-200', sortDirection === 'desc' ? 'rotate-180' : '']" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.69l3.72-3.72a.75.75 0 111.06 1.06l-5 5a.75.75 0 01-1.06 0l-5-5a.75.75 0 111.06-1.06l3.72 3.72V3.75A.75.75 0 0110 3z" clip-rule="evenodd" /></svg>
												<svg v-else class="h-3.5 w-3.5 opacity-50 group-hover:opacity-100" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.69l3.72-3.72a.75.75 0 111.06 1.06l-5 5a.75.75 0 01-1.06 0l-5-5a.75.75 0 111.06-1.06l3.72 3.72V3.75A.75.75 0 0110 3z" clip-rule="evenodd" /></svg>
											</span>
										</button>
									</th>
									<th class="w-[260px] px-3 py-2.5 text-center font-poppins text-[13px] font-semibold text-white select-none border-r border-white/15 lg:border-r-0">
										<button type="button" :disabled="isLoading" @click="handleSort('nama_kegiatan')" class="group relative inline-flex items-center justify-center mx-auto transition-colors hover:text-white/80 focus:outline-none whitespace-nowrap cursor-pointer">
											<span>Nama Kegiatan</span>
											<span class="absolute left-full ml-1 top-1/2 -translate-y-1/2 inline-flex shrink-0 items-center text-white/70 group-hover:text-white">
												<svg v-if="sortColumn === 'nama_kegiatan'" :class="['h-3.5 w-3.5 text-white transition-transform duration-200', sortDirection === 'desc' ? 'rotate-180' : '']" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.69l3.72-3.72a.75.75 0 111.06 1.06l-5 5a.75.75 0 01-1.06 0l-5-5a.75.75 0 111.06-1.06l3.72 3.72V3.75A.75.75 0 0110 3z" clip-rule="evenodd" /></svg>
												<svg v-else class="h-3.5 w-3.5 opacity-50 group-hover:opacity-100" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.69l3.72-3.72a.75.75 0 111.06 1.06l-5 5a.75.75 0 01-1.06 0l-5-5a.75.75 0 111.06-1.06l3.72 3.72V3.75A.75.75 0 0110 3z" clip-rule="evenodd" /></svg>
											</span>
										</button>
									</th>
									<th class="w-[160px] px-2 py-2.5 text-center font-poppins text-[13px] font-semibold text-white select-none border-r border-white/15 lg:border-r-0">Bidang Rekognisi</th>
									<th class="w-[150px] px-2 py-2.5 text-center font-poppins text-[13px] font-semibold text-white select-none border-r border-white/15 lg:border-r-0">Kategori Tingkat</th>
									<th class="w-[130px] px-2 py-2.5 text-center font-poppins text-[13px] font-semibold text-white select-none border-r border-white/15 lg:border-r-0">Bukti</th>
									<th class="w-[140px] px-2 py-2.5 text-center font-poppins text-[13px] font-semibold text-white select-none rounded-tr-[12px]">Aksi</th>
								</tr>
							</thead>

							<TableSkeleton v-if="isLoading" :rows="skeletonCount" :columns="6" />

							<tbody v-else class="divide-y divide-[#eef2f7] font-inter text-[13px] text-[#334155]">
								<tr v-if="!rekognisiData?.data?.length">
									<td colspan="6" class="py-12 text-center text-sm font-medium text-slate-400">
										Belum ada data rekognisi. Klik tombol <strong>Tambah</strong> untuk mencatat rekognisi baru.
									</td>
								</tr>
								<tr
									v-for="(item, index) in rekognisiData.data"
									:key="item.id"
									class="transition-colors hover:bg-[#f8fafc]"
								>
									<td class="px-2 py-3.5 text-center font-semibold text-[#17334F]">
										{{ getRowNumber(index) }}
									</td>
									<td class="px-3 py-3.5">
										<p class="font-semibold text-[#17334F] line-clamp-1" :title="item.nama_kegiatan">
											{{ item.nama_kegiatan }}
										</p>
									</td>
									<td class="px-2 py-3.5 text-center">
										<span :class="['inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold', getBidangBadgeClass(item.bidang)]">
											{{ getBidangLabel(item.bidang) }}
										</span>
									</td>
									<td class="px-2 py-3.5 text-center">
										<span :class="['inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold', getKategoriSoftBadgeClass(item.kategori)]">
											{{ getKategoriLabel(item.kategori) }}
										</span>
									</td>
									<td class="px-2 py-3.5 text-center">
										<button
											v-if="item.bukti_sertifikat"
											type="button"
											@click="openImagePreview(item.bukti_sertifikat)"
											class="inline-flex items-center gap-1.5 rounded-lg border border-[#d6e0ee] bg-slate-50 px-2.5 py-1 text-xs font-semibold text-[#183669] transition hover:border-[#183669] cursor-pointer"
										>
											<span>{{ isPdf(item.bukti_sertifikat) ? 'Lihat PDF' : 'Lihat Bukti' }}</span>
										</button>
										<span v-else class="text-xs text-slate-400">-</span>
									</td>
									<td class="px-2 py-3.5">
										<div class="flex items-center justify-center gap-1.5">
											<PreviewButtonTable @click="openPreview(item)" title="Detail Rekognisi" />
											<EditButtonTable @click="openEdit(item)" title="Edit Rekognisi" />
											<DeleteButtonTable @click="openDeleteModal(item)" title="Hapus Rekognisi" />
										</div>
									</td>
								</tr>
							</tbody>
						</table>
					</div>
				</div>

				<!-- PAGINATION -->
				<div v-if="rekognisiData?.total > 0" class="pt-2">
					<TablePagination
						:current-page="currentPage"
						:total-pages="totalPages"
						:rows-per-page="rowsPerPage"
						:total-items="rekognisiData.total"
						:rows-options="[6, 9, 12, 18, 24]"
						:disabled="isLoading"
						item-label="Rekognisi"
						@update:current-page="handlePageChange"
						@update:rows-per-page="handleRowsPerPageChange"
					/>
				</div>
			</div>
		</section>

		<!-- MODAL CREATE / EDIT / PREVIEW -->
		<RekognisiModal
			:show="showFormModal"
			:mode="modalMode"
			:initial-data="selectedItem || {}"
			:is-submitting="isSubmitting"
			@close="showFormModal = false"
			@submit="handleFormSubmit"
			@switch-edit="modalMode = 'edit'"
		/>

		<!-- MODAL DELETE -->
		<DeleteModal
			:show="showDeleteModal"
			title="Hapus Data Rekognisi?"
			:message="`Apakah Anda yakin ingin menghapus data rekognisi '${itemToDelete?.nama_kegiatan || ''}'? Tindakan ini tidak dapat dibatalkan.`"
			@close="showDeleteModal = false"
			@confirm="executeDelete"
		/>

		<!-- MODAL IMAGE PREVIEW -->
		<ImagePreviewModal
			:show="showImageModal"
			:images="activeImageUrl ? [activeImageUrl] : []"
			:initial-index="0"
			@close="showImageModal = false"
		/>
	</MahasiswaLayout>
</template>
