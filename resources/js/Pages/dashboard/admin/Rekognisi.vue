<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';

import AdminLayout from '@/Layouts/dashboard/AdminLayout.vue';
import ToastNotification from '@/Components/dashboard/ToastNotification.vue';
import SearchBarTable from '@/Components/dashboard/SearchBarTable.vue';
import TablePagination from '@/Components/dashboard/TablePagination.vue';
import PreviewButtonTable from '@/Components/dashboard/PreviewButtonTable.vue';
import DeleteButtonTable from '@/Components/dashboard/DeleteButtonTable.vue';
import DeleteModal from '@/Components/dashboard/DeleteModal.vue';
import TableSkeleton from '@/Components/dashboard/TableSkeleton.vue';
import ImagePreviewModal from '@/Components/dashboard/ImagePreviewModal.vue';
import ModalDetailRekognisi from '@/Components/dashboard/admin/ModalDetailRekognisi.vue';
import RekognisiChartSection from '@/Components/dashboard/admin/RekognisiChartSection.vue';

const props = defineProps({
	rekognisiData: {
		type: Object,
		default: () => ({ data: [], total: 0, current_page: 1, last_page: 1, per_page: 10 }),
	},
	filters: {
		type: Object,
		default: () => ({}),
	},
	availableAngkatans: {
		type: Array,
		default: () => [],
	},
	chartData: {
		type: Object,
		default: () => ({
			records: [],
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
		internasional: 'bg-violet-50 text-violet-700 border-violet-200',
		regional: 'bg-blue-50 text-blue-700 border-blue-200',
		nasional: 'bg-teal-50 text-teal-700 border-teal-200',
		provinsi: 'bg-amber-50 text-amber-700 border-amber-200',
		lokal_pt: 'bg-slate-100 text-slate-700 border-slate-200',
	};
	return map[val] || 'bg-slate-100 text-slate-700 border-slate-200';
};

// ==============================
// 1. FILTER, SEARCH & SORT STATE
// ==============================
const searchQuery = ref(props.filters?.search || '');
const filterBidang = ref(props.filters?.bidang || '');
const filterKategori = ref(props.filters?.kategori || '');
const filterAngkatan = ref(props.filters?.angkatan || '');
const showFilter = ref(false);

const sortColumn = ref(props.filters?.sort || 'updated_at');
const sortDirection = ref(props.filters?.direction || 'desc');

const currentPage = ref(props.rekognisiData?.current_page || 1);
const totalPages = computed(() => props.rekognisiData?.last_page || 1);
const rowsPerPage = ref(Number(props.rekognisiData?.per_page || props.filters?.per_page || 10));
const isLoading = ref(false);

const hasActiveFilter = computed(() => Boolean(filterBidang.value || filterKategori.value || filterAngkatan.value));

const skeletonCount = computed(() => {
	const count = props.rekognisiData?.data?.length || 0;
	return count > 0 ? count : rowsPerPage.value || 5;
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
		rowsPerPage.value = 5;
	}
});

// ==============================
// 2. FETCH DATA
// ==============================
const fetchRekognisi = (page = null) => {
	isLoading.value = true;
	const targetPage = page !== null ? page : currentPage.value;

	router.get(
		'/admin/rekognisi',
		{
			search: searchQuery.value || undefined,
			bidang: filterBidang.value || undefined,
			kategori: filterKategori.value || undefined,
			angkatan: filterAngkatan.value || undefined,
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
watch([searchQuery, filterBidang, filterKategori, filterAngkatan], () => {
	currentPage.value = 1;
	clearTimeout(filterTimer);
	filterTimer = setTimeout(() => {
		fetchRekognisi(1);
	}, 300);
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

const resetFilters = () => {
	filterBidang.value = '';
	filterKategori.value = '';
	filterAngkatan.value = '';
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
// 4. DETAIL & DELETE MODALS
// ==============================
const showDetailModal = ref(false);
const selectedItem = ref(null);

const openDetail = (item) => {
	selectedItem.value = item;
	showDetailModal.value = true;
};

const showDeleteModal = ref(false);
const itemToDelete = ref(null);

const openDeleteModal = (item) => {
	itemToDelete.value = item;
	showDeleteModal.value = true;
};

const executeDelete = () => {
	if (!itemToDelete.value) return;
	router.delete(`/admin/rekognisi/${itemToDelete.value.id}`, {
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
// 5. MEDIA / SERTIFIKAT HELPERS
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

const exportUrl = computed(() => {
	const params = new URLSearchParams();
	if (searchQuery.value) params.set('search', searchQuery.value);
	if (filterBidang.value) params.set('bidang', filterBidang.value);
	if (filterKategori.value) params.set('kategori', filterKategori.value);
	if (filterAngkatan.value) params.set('angkatan', filterAngkatan.value);
	const qs = params.toString();
	return `/admin/rekognisi/export${qs ? `?${qs}` : ''}`;
});
</script>

<template>
	<Head title="Rekognisi Mahasiswa" />

	<AdminLayout>
		<section class="mx-auto w-full max-w-[1520px] px-4 py-6 font-poppins sm:px-6 sm:py-8 lg:px-8">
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

				<!-- PAGE HEADER -->
				<div class="space-y-1.5">
					<h1 class="mt-1 text-[34px] font-bold leading-[1.02] tracking-[-0.03em] text-[#17334F] sm:text-[42px] lg:text-[48px]">
						Daftar Rekognisi
					</h1>
					<p class="mt-1.5 font-inter text-[14px] font-medium leading-tight text-[#4d6786] sm:text-[16px]">
						Pantau data rekognisi prestasi, karya, dan pengalaman mahasiswa.
					</p>
				</div>

				<!-- DOUGHNUT CHARTS: DISTRIBUSI BIDANG & PORSI TINGKAT PER BIDANG -->
				<RekognisiChartSection
					:chart-data="chartData"
					:available-angkatans="availableAngkatans"
					:is-loading="isLoading"
				/>

				<!-- TOP BAR (SEARCH, FILTER & EXPORT) -->
				<div class="flex flex-row items-center gap-2.5 sm:gap-3 w-full">
					<SearchBarTable
						class="w-full flex-1 min-w-0"
						placeholder="Cari nama mahasiswa, NIM, atau nama kegiatan..."
						v-model="searchQuery"
					/>

					<div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
						<div class="relative shrink-0">
						<button
							type="button"
							@click="showFilter = !showFilter"
							class="relative flex h-[46px] w-[46px] shrink-0 items-center justify-center rounded-[10px] border-2 bg-transparent text-[#183669] transition-colors hover:border-[#8ea9cb] focus:outline-none select-none cursor-pointer"
							:class="showFilter || hasActiveFilter ? 'border-[#183669]' : 'border-[#d6e0ee]'"
							title="Filter Rekognisi"
						>
							<img src="/assets/icons/filter.svg" alt="Filter Icon" class="h-5 w-5 shrink-0 object-contain pointer-events-none" />
							<span v-if="hasActiveFilter" class="absolute top-2.5 right-2.5 h-2 w-2 rounded-full bg-[#ef4444] ring-2 ring-[#eef2f7]"></span>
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
								class="absolute right-0 top-14 z-40 w-72 sm:w-80 max-w-[calc(100vw-32px)] max-h-[460px] overflow-y-auto rounded-[14px] border border-[#d6e0ee] bg-white p-3.5 shadow-2xl ring-1 ring-black/10 font-inter"
							>
								<div class="flex items-center justify-between border-b border-[#f0f4f9] pb-2 mb-3">
									<p class="font-poppins text-xs font-bold text-[#183669]">Filter Rekognisi</p>
									<button
										v-if="hasActiveFilter"
										type="button"
										@click="resetFilters"
										class="text-[11px] font-semibold text-[#dc2626] hover:underline cursor-pointer"
									>
										Reset Semua
									</button>
								</div>

								<!-- Bidang -->
								<div class="mb-3.5">
									<p class="text-[10.5px] font-bold uppercase tracking-wider text-[#7188a3] mb-2">Bidang</p>
									<div class="flex flex-wrap gap-1.5">
										<button
											type="button"
											@click="filterBidang = ''"
											:class="!filterBidang ? 'bg-[#183669] text-white border-[#183669]' : 'bg-slate-50 text-slate-600 border-slate-200 hover:border-[#183669]'"
											class="rounded-full px-2.5 py-1 text-[11px] font-semibold border cursor-pointer transition"
										>
											Semua
										</button>
										<button
											v-for="opt in bidangOptions"
											:key="opt.value"
											type="button"
											@click="filterBidang = filterBidang === opt.value ? '' : opt.value"
											:class="filterBidang === opt.value ? 'bg-[#183669] text-white border-[#183669]' : 'bg-slate-50 text-slate-600 border-slate-200 hover:border-[#183669]'"
											class="rounded-full px-2.5 py-1 text-[11px] font-semibold border cursor-pointer transition"
										>
											{{ opt.label }}
										</button>
									</div>
								</div>

								<!-- Kategori -->
								<div class="border-t border-[#f0f4f9] pt-3 mb-3.5">
									<p class="text-[10.5px] font-bold uppercase tracking-wider text-[#7188a3] mb-2">Kategori Tingkat</p>
									<div class="flex flex-wrap gap-1.5">
										<button
											type="button"
											@click="filterKategori = ''"
											:class="!filterKategori ? 'bg-[#183669] text-white border-[#183669]' : 'bg-slate-50 text-slate-600 border-slate-200 hover:border-[#183669]'"
											class="rounded-full px-2.5 py-1 text-[11px] font-semibold border cursor-pointer transition"
										>
											Semua
										</button>
										<button
											v-for="opt in kategoriOptions"
											:key="opt.value"
											type="button"
											@click="filterKategori = filterKategori === opt.value ? '' : opt.value"
											:class="filterKategori === opt.value ? 'bg-[#183669] text-white border-[#183669]' : 'bg-slate-50 text-slate-600 border-slate-200 hover:border-[#183669]'"
											class="rounded-full px-2.5 py-1 text-[11px] font-semibold border cursor-pointer transition"
										>
											{{ opt.label }}
										</button>
									</div>
								</div>

								<!-- Angkatan -->
								<div class="border-t border-[#f0f4f9] pt-3">
									<p class="text-[10.5px] font-bold uppercase tracking-wider text-[#7188a3] mb-2">Angkatan</p>
									<div class="flex flex-wrap gap-1.5">
										<button
											type="button"
											@click="filterAngkatan = ''"
											:class="!filterAngkatan ? 'bg-[#183669] text-white border-[#183669]' : 'bg-slate-50 text-slate-600 border-slate-200 hover:border-[#183669]'"
											class="rounded-full px-2.5 py-1 text-[11px] font-semibold border cursor-pointer transition"
										>
											Semua
										</button>
										<button
											v-for="ang in availableAngkatans"
											:key="ang"
											type="button"
											@click="filterAngkatan = filterAngkatan === String(ang) ? '' : String(ang)"
											:class="filterAngkatan === String(ang) ? 'bg-[#183669] text-white border-[#183669]' : 'bg-slate-50 text-slate-600 border-slate-200 hover:border-[#183669]'"
											class="rounded-full px-2.5 py-1 text-[11px] font-semibold border cursor-pointer transition"
										>
											{{ ang }}
										</button>
									</div>
								</div>
							</div>
						</Transition>
						</div>

						<!-- Tombol Export XLSX -->
						<a
							:href="exportUrl"
							class="flex h-[46px] w-[46px] sm:w-auto shrink-0 items-center justify-center gap-2 rounded-[10px] bg-[#416f65] px-0 sm:px-5 font-poppins text-[14px] font-semibold text-white shadow-sm transition hover:bg-[#345c53] active:scale-95 focus:outline-none select-none cursor-pointer"
							title="Export Data Rekognisi (.xlsx)"
						>
							<svg class="h-4 w-4 sm:h-4.5 sm:w-4.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
								<path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
							</svg>
							<span class="hidden sm:inline">Export Excel</span>
						</a>
					</div>

					<div v-if="showFilter" @click="showFilter = false" class="fixed inset-0 z-30"></div>
				</div>

				<!-- TABEL REKOGNISI ADMIN -->
				<div :class="['overflow-x-auto lg:overflow-visible rounded-[12px] bg-white shadow-sm ring-1 ring-[#d6e0ee] transition-all', isLoading ? 'cursor-wait' : '']">
					<div class="overflow-x-auto lg:overflow-visible">
						<table class="w-full min-w-[1140px] table-fixed border-separate border-spacing-0 text-sm">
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
									<th class="w-[180px] px-3 py-2.5 text-center font-poppins text-[13px] font-semibold text-white select-none border-r border-white/15 lg:border-r-0">
										<button type="button" :disabled="isLoading" @click="handleSort('nama_mahasiswa')" class="group relative inline-flex items-center justify-center mx-auto transition-colors hover:text-white/80 focus:outline-none whitespace-nowrap cursor-pointer">
											<span>Nama Mahasiswa</span>
											<span class="absolute left-full ml-1 top-1/2 -translate-y-1/2 inline-flex shrink-0 items-center text-white/70 group-hover:text-white">
												<svg v-if="sortColumn === 'nama_mahasiswa'" :class="['h-3.5 w-3.5 text-white transition-transform duration-200', sortDirection === 'desc' ? 'rotate-180' : '']" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.69l3.72-3.72a.75.75 0 111.06 1.06l-5 5a.75.75 0 01-1.06 0l-5-5a.75.75 0 111.06-1.06l3.72 3.72V3.75A.75.75 0 0110 3z" clip-rule="evenodd" /></svg>
												<svg v-else class="h-3.5 w-3.5 opacity-50 group-hover:opacity-100" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.69l3.72-3.72a.75.75 0 111.06 1.06l-5 5a.75.75 0 01-1.06 0l-5-5a.75.75 0 111.06-1.06l3.72 3.72V3.75A.75.75 0 0110 3z" clip-rule="evenodd" /></svg>
											</span>
										</button>
									</th>
									<th class="w-[115px] px-2 py-2.5 text-center font-poppins text-[13px] font-semibold text-white select-none border-r border-white/15 lg:border-r-0">
										<button type="button" :disabled="isLoading" @click="handleSort('nim')" class="group relative inline-flex items-center justify-center mx-auto transition-colors hover:text-white/80 focus:outline-none whitespace-nowrap cursor-pointer">
											<span>NIM</span>
											<span class="absolute left-full ml-1 top-1/2 -translate-y-1/2 inline-flex shrink-0 items-center text-white/70 group-hover:text-white">
												<svg v-if="sortColumn === 'nim'" :class="['h-3.5 w-3.5 text-white transition-transform duration-200', sortDirection === 'desc' ? 'rotate-180' : '']" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.69l3.72-3.72a.75.75 0 111.06 1.06l-5 5a.75.75 0 01-1.06 0l-5-5a.75.75 0 111.06-1.06l3.72 3.72V3.75A.75.75 0 0110 3z" clip-rule="evenodd" /></svg>
												<svg v-else class="h-3.5 w-3.5 opacity-50 group-hover:opacity-100" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.69l3.72-3.72a.75.75 0 111.06 1.06l-5 5a.75.75 0 01-1.06 0l-5-5a.75.75 0 111.06-1.06l3.72 3.72V3.75A.75.75 0 0110 3z" clip-rule="evenodd" /></svg>
											</span>
										</button>
									</th>
									<th class="w-[100px] px-2 py-2.5 text-center font-poppins text-[13px] font-semibold text-white select-none border-r border-white/15 lg:border-r-0">
										<button type="button" :disabled="isLoading" @click="handleSort('angkatan')" class="group relative inline-flex items-center justify-center mx-auto transition-colors hover:text-white/80 focus:outline-none whitespace-nowrap cursor-pointer">
											<span>Angkatan</span>
											<span class="absolute left-full ml-1 top-1/2 -translate-y-1/2 inline-flex shrink-0 items-center text-white/70 group-hover:text-white">
												<svg v-if="sortColumn === 'angkatan'" :class="['h-3.5 w-3.5 text-white transition-transform duration-200', sortDirection === 'desc' ? 'rotate-180' : '']" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.69l3.72-3.72a.75.75 0 111.06 1.06l-5 5a.75.75 0 01-1.06 0l-5-5a.75.75 0 111.06-1.06l3.72 3.72V3.75A.75.75 0 0110 3z" clip-rule="evenodd" /></svg>
												<svg v-else class="h-3.5 w-3.5 opacity-50 group-hover:opacity-100" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.69l3.72-3.72a.75.75 0 111.06 1.06l-5 5a.75.75 0 01-1.06 0l-5-5a.75.75 0 111.06-1.06l3.72 3.72V3.75A.75.75 0 0110 3z" clip-rule="evenodd" /></svg>
											</span>
										</button>
									</th>
									<th class="w-[215px] px-3 py-2.5 text-center font-poppins text-[13px] font-semibold text-white select-none border-r border-white/15 lg:border-r-0">
										<button type="button" :disabled="isLoading" @click="handleSort('nama_kegiatan')" class="group relative inline-flex items-center justify-center mx-auto transition-colors hover:text-white/80 focus:outline-none whitespace-nowrap cursor-pointer">
											<span>Nama Kegiatan</span>
											<span class="absolute left-full ml-1 top-1/2 -translate-y-1/2 inline-flex shrink-0 items-center text-white/70 group-hover:text-white">
												<svg v-if="sortColumn === 'nama_kegiatan'" :class="['h-3.5 w-3.5 text-white transition-transform duration-200', sortDirection === 'desc' ? 'rotate-180' : '']" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.69l3.72-3.72a.75.75 0 111.06 1.06l-5 5a.75.75 0 01-1.06 0l-5-5a.75.75 0 111.06-1.06l3.72 3.72V3.75A.75.75 0 0110 3z" clip-rule="evenodd" /></svg>
												<svg v-else class="h-3.5 w-3.5 opacity-50 group-hover:opacity-100" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.69l3.72-3.72a.75.75 0 111.06 1.06l-5 5a.75.75 0 01-1.06 0l-5-5a.75.75 0 111.06-1.06l3.72 3.72V3.75A.75.75 0 0110 3z" clip-rule="evenodd" /></svg>
											</span>
										</button>
									</th>
									<th class="w-[140px] px-2 py-2.5 text-center font-poppins text-[13px] font-semibold text-white select-none border-r border-white/15 lg:border-r-0">Bidang Rekognisi</th>
									<th class="w-[120px] px-2 py-2.5 text-center font-poppins text-[13px] font-semibold text-white select-none border-r border-white/15 lg:border-r-0">Kategori Tingkat</th>
									<th class="w-[110px] px-2 py-2.5 text-center font-poppins text-[13px] font-semibold text-white select-none border-r border-white/15 lg:border-r-0">Bukti</th>
									<th class="w-[100px] px-2 py-2.5 text-center font-poppins text-[13px] font-semibold text-white select-none rounded-tr-[12px]">Aksi</th>
								</tr>
							</thead>

							<TableSkeleton v-if="isLoading" :rows="skeletonCount" :columns="9" />

							<tbody v-else class="divide-y divide-[#eef2f7] font-inter text-[13px] text-[#334155]">
								<tr v-if="!rekognisiData?.data?.length">
									<td colspan="9" class="py-12 text-center text-sm font-medium text-slate-400">
										Belum ada data rekognisi mahasiswa.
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
										<p class="font-semibold text-[#17334F] truncate" :title="item.user?.nama">
											{{ item.user?.nama || '-' }}
										</p>
									</td>
									<td class="px-2 py-3.5 text-center font-medium text-slate-600">
										{{ item.user?.nim || '-' }}
									</td>
									<td class="px-2 py-3.5 text-center font-medium text-slate-600">
										{{ item.user?.angkatan || '-' }}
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
										<span :class="['inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold', getKategoriBadgeClass(item.kategori)]">
											{{ getKategoriLabel(item.kategori) }}
										</span>
									</td>
									<td class="px-2 py-3.5 text-center">
										<button
											v-if="item.bukti_sertifikat"
											type="button"
											@click="openImagePreview(item.bukti_sertifikat)"
											class="inline-flex items-center gap-1 rounded-lg border border-[#d6e0ee] bg-slate-50 px-2.5 py-1 text-xs font-semibold text-[#183669] transition hover:border-[#183669] hover:bg-blue-50/40 cursor-pointer"
										>
											<span>{{ isPdf(item.bukti_sertifikat) ? 'Lihat PDF' : 'Lihat Bukti' }}</span>
										</button>
										<span v-else class="text-xs text-slate-400">-</span>
									</td>
									<td class="px-2 py-3.5">
										<div class="flex items-center justify-center gap-1.5">
											<PreviewButtonTable @click="openDetail(item)" title="Detail Rekognisi" />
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
						:disabled="isLoading"
						item-label="Rekognisi"
						@update:current-page="handlePageChange"
						@update:rows-per-page="handleRowsPerPageChange"
					/>
				</div>
			</div>
		</section>

		<!-- MODAL DETAIL -->
		<ModalDetailRekognisi
			:show="showDetailModal"
			:data="selectedItem || {}"
			@close="showDetailModal = false"
		/>

		<!-- MODAL DELETE -->
		<DeleteModal
			:show="showDeleteModal"
			title="Hapus Data Rekognisi?"
			:message="`Apakah Anda yakin ingin menghapus data rekognisi '${itemToDelete?.nama_kegiatan || ''}' milik ${itemToDelete?.user?.nama || 'mahasiswa'}?`"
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
	</AdminLayout>
</template>
