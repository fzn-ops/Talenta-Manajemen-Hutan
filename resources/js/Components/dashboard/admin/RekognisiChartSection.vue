<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Doughnut } from 'vue-chartjs';
import {
	Chart as ChartJS,
	ArcElement,
	Tooltip,
	Legend,
} from 'chart.js';

ChartJS.register(ArcElement, Tooltip, Legend);

const props = defineProps({
	chartData: {
		type: Object,
		default: () => ({
			records: [],
		}),
	},
	availableAngkatans: {
		type: Array,
		default: () => [],
	},
	isLoading: {
		type: Boolean,
		default: false,
	},
});

const bidangMeta = [
	{ key: 'kompetisi', label: 'Kompetisi', color: '#6366f1' },
	{ key: 'pengakuan', label: 'Pengakuan', color: '#0ea5e9' },
	{ key: 'penghargaan', label: 'Penghargaan', color: '#f59e0b' },
	{ key: 'organisasi', label: 'Organisasi', color: '#10b981' },
	{ key: 'hasil_karya', label: 'Hasil Karya', color: '#a855f7' },
	{ key: 'kewirausahaan', label: 'Kewirausahaan', color: '#f97316' },
	{ key: 'aksi_kemanusiaan', label: 'Aksi Kemanusiaan', color: '#f43f5e' },
];

const kategoriMeta = [
	{ key: 'internasional', label: 'Internasional', color: '#7c3aed' },
	{ key: 'regional', label: 'Regional', color: '#2563eb' },
	{ key: 'nasional', label: 'Nasional', color: '#0d9488' },
	{ key: 'provinsi', label: 'Provinsi', color: '#f59e0b' },
	{ key: 'lokal_pt', label: 'Lokal / PT', color: '#64748b' },
];

// ==========================================
// 1. FILTER STATE (INDEPENDEN PER CARD)
// ==========================================
// Card Kiri: Filter Angkatan
const leftAngkatan = ref('');
const isLeftFilterOpen = ref(false);
const leftFilterRef = ref(null);

// Card Kanan: Filter Bidang & Angkatan (1 Dropdown Terpadu)
const rightBidang = ref('');
const rightAngkatan = ref('');
const isRightFilterOpen = ref(false);
const rightFilterRef = ref(null);

const hasRightFilter = computed(() => Boolean(rightBidang.value || rightAngkatan.value));

const rightBidangLabel = computed(() => {
	if (!rightBidang.value) return 'Semua Bidang';
	return bidangMeta.find((b) => b.key === rightBidang.value)?.label || rightBidang.value;
});

const toggleLeftFilter = () => {
	isLeftFilterOpen.value = !isLeftFilterOpen.value;
	if (isLeftFilterOpen.value) isRightFilterOpen.value = false;
};

const selectLeftAngkatan = (ang) => {
	leftAngkatan.value = leftAngkatan.value === String(ang) ? '' : String(ang);
	isLeftFilterOpen.value = false;
};

const toggleRightFilter = () => {
	isRightFilterOpen.value = !isRightFilterOpen.value;
	if (isRightFilterOpen.value) isLeftFilterOpen.value = false;
};

const selectRightBidang = (key) => {
	rightBidang.value = rightBidang.value === key ? '' : key;
};

const selectRightAngkatan = (ang) => {
	rightAngkatan.value = rightAngkatan.value === String(ang) ? '' : String(ang);
};

const resetRightFilters = () => {
	rightBidang.value = '';
	rightAngkatan.value = '';
};

const handleOutsideClick = (e) => {
	if (leftFilterRef.value && !leftFilterRef.value.contains(e.target)) {
		isLeftFilterOpen.value = false;
	}
	if (rightFilterRef.value && !rightFilterRef.value.contains(e.target)) {
		isRightFilterOpen.value = false;
	}
};

// ==========================================
// 2. CHART KIRI: DISTRIBUSI BIDANG REKOGNISI
// ==========================================
const leftFilteredRecords = computed(() => {
	const records = props.chartData?.records || [];
	if (!leftAngkatan.value) return records;
	return records.filter((r) => String(r.angkatan) === String(leftAngkatan.value));
});

const bidangItems = computed(() => {
	const counts = {};
	for (const rec of leftFilteredRecords.value) {
		const b = String(rec.bidang || '').toLowerCase().trim();
		counts[b] = (counts[b] || 0) + 1;
	}
	return bidangMeta.map((b) => ({
		...b,
		count: counts[b.key] || 0,
	}));
});

const totalLeftRekognisi = computed(() => {
	return bidangItems.value.reduce((acc, item) => acc + item.count, 0);
});

const bidangDoughnutData = computed(() => ({
	labels: bidangItems.value.map((b) => b.label),
	datasets: [
		{
			data: bidangItems.value.map((b) => b.count),
			backgroundColor: bidangItems.value.map((b) => b.color),
			borderColor: '#ffffff',
			borderWidth: 2,
			hoverOffset: 6,
		},
	],
}));

const bidangCenterPlugin = {
	id: 'bidangCenterPlugin',
	beforeDraw(chart) {
		const { ctx, chartArea } = chart;
		if (!chartArea) return;
		const total = totalLeftRekognisi.value || 0;
		const centerX = (chartArea.left + chartArea.right) / 2;
		const centerY = (chartArea.top + chartArea.bottom) / 2;

		ctx.save();
		ctx.textAlign = 'center';
		ctx.textBaseline = 'middle';

		ctx.font = '800 28px Poppins, sans-serif';
		ctx.fillStyle = '#17334F';
		ctx.fillText(String(total), centerX, centerY - 8);

		ctx.font = '500 11.5px Inter, sans-serif';
		ctx.fillStyle = '#64748b';
		ctx.fillText(leftAngkatan.value ? `Angkatan ${leftAngkatan.value}` : 'Total Rekognisi', centerX, centerY + 14);
		ctx.restore();
	},
};

const bidangDoughnutOptions = {
	responsive: true,
	maintainAspectRatio: false,
	cutout: '70%',
	layout: { padding: 12 },
	animation: { duration: 700, easing: 'easeOutQuart' },
	plugins: {
		legend: { display: false },
		tooltip: {
			backgroundColor: 'rgba(15, 23, 42, 0.95)',
			padding: { top: 8, bottom: 8, left: 12, right: 12 },
			cornerRadius: 8,
			titleFont: { family: 'Poppins', size: 13, weight: 'bold' },
			bodyFont: { family: 'Inter', size: 12 },
			callbacks: {
				label(context) {
					const val = context.parsed;
					const pct = totalLeftRekognisi.value > 0 ? ((val / totalLeftRekognisi.value) * 100).toFixed(1) : 0;
					return ` ${context.label}: ${val} data (${pct}%)`;
				},
			},
		},
		datalabels: { display: false },
	},
};

// ==========================================
// 3. CHART KANAN: PORSI KATEGORI TINGKAT (FILTER BIDANG + ANGKATAN)
// ==========================================
const rightFilteredRecords = computed(() => {
	let records = props.chartData?.records || [];
	if (rightAngkatan.value) {
		records = records.filter((r) => String(r.angkatan) === String(rightAngkatan.value));
	}
	if (rightBidang.value) {
		records = records.filter((r) => String(r.bidang || '').toLowerCase().trim() === rightBidang.value);
	}
	return records;
});

const kategoriItems = computed(() => {
	const counts = {};
	for (const rec of rightFilteredRecords.value) {
		const k = String(rec.kategori || '').toLowerCase().trim();
		counts[k] = (counts[k] || 0) + 1;
	}
	return kategoriMeta.map((k) => ({
		...k,
		count: counts[k.key] || 0,
	}));
});

const totalRightKategori = computed(() => {
	return kategoriItems.value.reduce((acc, item) => acc + item.count, 0);
});

const kategoriDoughnutData = computed(() => ({
	labels: kategoriItems.value.map((k) => k.label),
	datasets: [
		{
			data: kategoriItems.value.map((k) => k.count),
			backgroundColor: kategoriItems.value.map((k) => k.color),
			borderColor: '#ffffff',
			borderWidth: 2,
			hoverOffset: 6,
		},
	],
}));

const kategoriCenterPlugin = {
	id: 'kategoriCenterPlugin',
	beforeDraw(chart) {
		const { ctx, chartArea } = chart;
		if (!chartArea) return;
		const total = totalRightKategori.value || 0;
		const centerX = (chartArea.left + chartArea.right) / 2;
		const centerY = (chartArea.top + chartArea.bottom) / 2;

		ctx.save();
		ctx.textAlign = 'center';
		ctx.textBaseline = 'middle';

		ctx.font = '800 28px Poppins, sans-serif';
		ctx.fillStyle = '#17334F';
		ctx.fillText(String(total), centerX, centerY - 8);

		ctx.font = '500 11.5px Inter, sans-serif';
		ctx.fillStyle = '#64748b';
		ctx.fillText(rightBidang.value ? rightBidangLabel.value : 'Semua Bidang', centerX, centerY + 14);
		ctx.restore();
	},
};

const kategoriDoughnutOptions = {
	responsive: true,
	maintainAspectRatio: false,
	cutout: '70%',
	layout: { padding: 12 },
	animation: { duration: 700, easing: 'easeOutQuart' },
	plugins: {
		legend: { display: false },
		tooltip: {
			backgroundColor: 'rgba(15, 23, 42, 0.95)',
			padding: { top: 8, bottom: 8, left: 12, right: 12 },
			cornerRadius: 8,
			titleFont: { family: 'Poppins', size: 13, weight: 'bold' },
			bodyFont: { family: 'Inter', size: 12 },
			callbacks: {
				label(context) {
					const val = context.parsed;
					const pct = totalRightKategori.value > 0 ? ((val / totalRightKategori.value) * 100).toFixed(1) : 0;
					return ` ${context.label}: ${val} data (${pct}%)`;
				},
			},
		},
		datalabels: { display: false },
	},
};

// ==========================================
// 4. MOBILE SWIPE SLIDER
// ==========================================
const activeSlideIndex = ref(0);
const isDesktop = ref(false);
const isDragging = ref(false);
const dragStartX = ref(0);
const dragStartY = ref(0);
const dragOffset = ref(0);
let isHorizontalDrag = null;

const updateScreenSize = () => {
	if (typeof window !== 'undefined') {
		isDesktop.value = window.innerWidth >= 1024;
	}
};

onMounted(() => {
	updateScreenSize();
	document.addEventListener('click', handleOutsideClick);
	window.addEventListener('resize', updateScreenSize, { passive: true });
});

onBeforeUnmount(() => {
	document.removeEventListener('click', handleOutsideClick);
	if (typeof window !== 'undefined') {
		window.removeEventListener('resize', updateScreenSize);
	}
});

const goToSlide = (idx) => {
	activeSlideIndex.value = idx;
	dragOffset.value = 0;
};

const startDrag = (x, y) => {
	if (isDesktop.value) return;
	isDragging.value = true;
	dragStartX.value = x;
	dragStartY.value = y;
	dragOffset.value = 0;
	isHorizontalDrag = null;
};

const moveDrag = (x, y, e) => {
	if (!isDragging.value || isDesktop.value) return;
	const dx = x - dragStartX.value;
	const dy = y - dragStartY.value;

	if (isHorizontalDrag === null && (Math.abs(dx) > 6 || Math.abs(dy) > 6)) {
		isHorizontalDrag = Math.abs(dx) > Math.abs(dy);
	}
	if (isHorizontalDrag === false) {
		isDragging.value = false;
		dragOffset.value = 0;
		return;
	}
	if (isHorizontalDrag === true) {
		if (e?.cancelable && e?.preventDefault) e.preventDefault();
		if ((activeSlideIndex.value === 0 && dx > 0) || (activeSlideIndex.value === 1 && dx < 0)) {
			dragOffset.value = dx * 0.28;
		} else {
			dragOffset.value = dx;
		}
	}
};

const endDrag = () => {
	if (!isDragging.value) return;
	isDragging.value = false;
	if (dragOffset.value < -40 && activeSlideIndex.value < 1) activeSlideIndex.value = 1;
	else if (dragOffset.value > 40 && activeSlideIndex.value > 0) activeSlideIndex.value = 0;
	dragOffset.value = 0;
	isHorizontalDrag = null;
};

const handleTouchStart = (e) => { if (e.touches?.length === 1) startDrag(e.touches[0].clientX, e.touches[0].clientY); };
const handleTouchMove = (e) => { if (e.touches?.length === 1) moveDrag(e.touches[0].clientX, e.touches[0].clientY, e); };
const handleTouchEnd = () => endDrag();

const mobileTrackStyle = computed(() => {
	if (isDesktop.value) return {};
	if (isDragging.value) {
		return { transform: `translateX(calc(-${activeSlideIndex.value * 100}% + ${dragOffset.value}px))` };
	}
	return { transform: `translateX(-${activeSlideIndex.value * 100}%)` };
});
</script>

<template>
	<div class="w-full">
		<div class="w-full overflow-hidden lg:overflow-visible select-none lg:select-auto p-1 lg:p-0">
			<div
				class="flex lg:grid lg:grid-cols-2 lg:gap-6 will-change-transform lg:!transform-none"
				:class="isDragging ? 'transition-none' : 'transition-transform duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]'"
				:style="mobileTrackStyle"
				@touchstart="handleTouchStart"
				@touchmove="handleTouchMove"
				@touchend="handleTouchEnd"
			>
				<!-- ========================================== -->
				<!-- CARD KIRI: DISTRIBUSI BIDANG REKOGNISI     -->
				<!-- ========================================== -->
				<div class="w-full shrink-0 lg:shrink px-1 lg:px-0">
					<div class="w-full rounded-2xl bg-white p-5 sm:p-6 shadow-xs border border-[#e2e8f0] flex flex-col items-center justify-between min-h-[380px] relative">
						<!-- Header: Judul Tengah + Filter Angkatan -->
						<div class="w-full relative flex items-center justify-center min-h-[42px] px-10 z-20">
							<div class="text-center">
								<h2 class="font-poppins text-[14px] sm:text-[16px] font-bold text-[#17334F] leading-snug">
									Distribusi Bidang Rekognisi
								</h2>
								<div class="mt-1 flex flex-wrap items-center justify-center gap-1.5 font-inter">
									<span v-if="!leftAngkatan" class="text-[11px] font-medium text-[#64748b]">
										Semua Angkatan
									</span>
									<span
										v-else
										class="inline-flex items-center gap-1 rounded-full bg-[#183669]/10 px-2.5 py-0.5 text-[11px] font-semibold text-[#183669]"
									>
										<span>Angkatan {{ leftAngkatan }}</span>
										<button
											type="button"
											@click="leftAngkatan = ''"
											class="ml-0.5 hover:text-red-600 cursor-pointer focus:outline-none"
											title="Hapus filter angkatan"
										>
											&times;
										</button>
									</span>
								</div>
							</div>

							<!-- Filter Angkatan Dropdown (Card Kiri) -->
							<div ref="leftFilterRef" class="absolute right-0 top-1/2 -translate-y-1/2 shrink-0" @click.stop>
								<button
									type="button"
									@click="toggleLeftFilter"
									class="relative flex h-[38px] w-[38px] sm:h-[40px] sm:w-[40px] items-center justify-center rounded-[10px] border-2 bg-transparent text-[#183669] transition-colors focus:outline-none select-none cursor-pointer"
									:class="isLeftFilterOpen || leftAngkatan ? 'border-[#183669]' : 'border-[#d6e0ee] hover:border-[#8ea9cb]'"
									title="Filter Angkatan"
								>
									<img src="/assets/icons/filter.svg" alt="Filter Angkatan" class="h-4 w-4 sm:h-4.5 sm:w-4.5 shrink-0 object-contain pointer-events-none" />
									<span v-if="leftAngkatan" class="absolute top-2 right-2 h-2 w-2 rounded-full bg-[#ef4444] ring-2 ring-[#eef2f7]"></span>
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
										v-if="isLeftFilterOpen"
										class="absolute right-0 top-full mt-2 w-56 z-50 rounded-[14px] border border-[#d6e0ee] bg-white p-3 shadow-2xl ring-1 ring-black/10 font-inter"
									>
										<div class="flex items-center justify-between border-b border-[#f0f4f9] pb-2">
											<p class="font-poppins text-xs font-bold text-[#183669]">Filter Angkatan</p>
											<button
												v-if="leftAngkatan"
												type="button"
												@click="leftAngkatan = ''; isLeftFilterOpen = false"
												class="text-[11px] font-semibold text-[#dc2626] hover:underline cursor-pointer"
											>
												Reset
											</button>
										</div>

										<div class="mt-2 max-h-[220px] overflow-y-auto space-y-1 pr-0.5">
											<button
												type="button"
												@click="leftAngkatan = ''; isLeftFilterOpen = false"
												class="w-full flex items-center justify-between rounded-lg px-2.5 py-1.5 hover:bg-[#f8fafc] cursor-pointer transition text-left text-xs select-none"
												:class="!leftAngkatan ? 'bg-[#f0f4f9] font-bold text-[#183669]' : 'text-[#334155] font-medium'"
											>
												<span>Semua Angkatan</span>
												<svg v-if="!leftAngkatan" class="h-3.5 w-3.5 text-[#183669]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
													<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
												</svg>
											</button>

											<button
												v-for="ang in availableAngkatans"
												:key="ang"
												type="button"
												@click="selectLeftAngkatan(ang)"
												class="w-full flex items-center justify-between rounded-lg px-2.5 py-1.5 hover:bg-[#f8fafc] cursor-pointer transition text-left text-xs select-none"
												:class="leftAngkatan === String(ang) ? 'bg-[#f0f4f9] font-bold text-[#183669]' : 'text-[#334155] font-medium'"
											>
												<span>Angkatan {{ ang }}</span>
												<svg v-if="leftAngkatan === String(ang)" class="h-3.5 w-3.5 text-[#183669]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
													<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
												</svg>
											</button>

											<div v-if="!availableAngkatans.length" class="py-2 text-center text-xs text-slate-400">
												Tidak ada data angkatan
											</div>
										</div>
									</div>
								</Transition>
							</div>
						</div>

						<!-- Doughnut Chart Bidang -->
						<div class="relative w-full max-w-[230px] sm:max-w-[250px] h-[200px] sm:h-[225px] my-2 flex items-center justify-center">
							<div v-if="isLoading" class="h-44 w-44 rounded-full bg-slate-100 animate-pulse"></div>
							<div v-else-if="totalLeftRekognisi === 0" class="flex h-40 w-40 flex-col items-center justify-center rounded-full border-[14px] border-slate-100 text-center px-3">
								<span class="font-poppins text-2xl font-extrabold text-slate-300">0</span>
								<span class="font-inter text-[11px] text-slate-400">Belum ada data</span>
							</div>
							<Doughnut
								v-else
								:key="`bidang-${leftAngkatan || 'all'}-${totalLeftRekognisi}`"
								:data="bidangDoughnutData"
								:options="bidangDoughnutOptions"
								:plugins="[bidangCenterPlugin]"
								aria-label="Grafik Distribusi Bidang Rekognisi"
							/>
						</div>

						<!-- Legend Badges -->
						<div class="flex flex-wrap items-center justify-center gap-x-3.5 gap-y-2 text-xs font-semibold text-[#475569] pt-2">
							<div
								v-for="item in bidangItems"
								:key="item.key"
								class="inline-flex items-center gap-1.5"
							>
								<span class="h-2.5 w-2.5 rounded-full shrink-0" :style="{ backgroundColor: item.color }"></span>
								<span>{{ item.label }} ({{ item.count }})</span>
							</div>
						</div>
					</div>
				</div>

				<!-- ========================================== -->
				<!-- CARD KANAN: PORSI KATEGORI TINGKAT         -->
				<!-- ========================================== -->
				<div class="w-full shrink-0 lg:shrink px-1 lg:px-0">
					<div class="w-full rounded-2xl bg-white p-5 sm:p-6 shadow-xs border border-[#e2e8f0] flex flex-col items-center justify-between min-h-[380px] relative">
						<!-- Header: Judul Tengah + Filter Terpadu (Bidang & Angkatan) -->
						<div class="w-full relative flex items-center justify-center min-h-[42px] px-10 z-20">
							<div class="text-center">
								<h2 class="font-poppins text-[14px] sm:text-[16px] font-bold text-[#17334F] leading-snug">
									Porsi Kategori Tingkat
								</h2>
								<!-- Active Filter Chips (UI-Friendly) -->
								<div class="mt-1 flex flex-wrap items-center justify-center gap-1.5 font-inter">
									<span v-if="!hasRightFilter" class="text-[11px] font-medium text-[#64748b]">
										Semua Bidang · Semua Angkatan
									</span>
									<span
										v-if="rightBidang"
										class="inline-flex items-center gap-1 rounded-full bg-[#416f65]/10 px-2.5 py-0.5 text-[11px] font-semibold text-[#416f65]"
									>
										<span>{{ rightBidangLabel }}</span>
										<button
											type="button"
											@click="rightBidang = ''"
											class="ml-0.5 hover:text-red-600 cursor-pointer focus:outline-none"
											title="Hapus filter bidang"
										>
											&times;
										</button>
									</span>
									<span
										v-if="rightAngkatan"
										class="inline-flex items-center gap-1 rounded-full bg-[#183669]/10 px-2.5 py-0.5 text-[11px] font-semibold text-[#183669]"
									>
										<span>Angkatan {{ rightAngkatan }}</span>
										<button
											type="button"
											@click="rightAngkatan = ''"
											class="ml-0.5 hover:text-red-600 cursor-pointer focus:outline-none"
											title="Hapus filter angkatan"
										>
											&times;
										</button>
									</span>
								</div>
							</div>

							<!-- Filter Terpadu Dropdown (Bidang + Angkatan) -->
							<div ref="rightFilterRef" class="absolute right-0 top-1/2 -translate-y-1/2 shrink-0" @click.stop>
								<button
									type="button"
									@click="toggleRightFilter"
									class="relative flex h-[38px] w-[38px] sm:h-[40px] sm:w-[40px] items-center justify-center rounded-[10px] border-2 bg-transparent text-[#183669] transition-colors focus:outline-none select-none cursor-pointer"
									:class="isRightFilterOpen || hasRightFilter ? 'border-[#183669]' : 'border-[#d6e0ee] hover:border-[#8ea9cb]'"
									title="Filter Bidang & Angkatan"
								>
									<img src="/assets/icons/filter.svg" alt="Filter Chart" class="h-4 w-4 sm:h-4.5 sm:w-4.5 shrink-0 object-contain pointer-events-none" />
									<span v-if="hasRightFilter" class="absolute top-2 right-2 h-2 w-2 rounded-full bg-[#ef4444] ring-2 ring-[#eef2f7]"></span>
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
										v-if="isRightFilterOpen"
										class="absolute right-0 top-full mt-2 w-72 max-w-[calc(100vw-32px)] max-h-[380px] overflow-y-auto z-50 rounded-[14px] border border-[#d6e0ee] bg-white p-3.5 shadow-2xl ring-1 ring-black/10 font-inter"
									>
										<div class="flex items-center justify-between border-b border-[#f0f4f9] pb-2 mb-3">
											<p class="font-poppins text-xs font-bold text-[#183669]">Filter Porsi Tingkat</p>
											<button
												v-if="hasRightFilter"
												type="button"
												@click="resetRightFilters"
												class="text-[11px] font-semibold text-[#dc2626] hover:underline cursor-pointer"
											>
												Reset Semua
											</button>
										</div>

										<!-- Section 1: Bidang -->
										<div class="mb-3.5">
											<p class="text-[10.5px] font-bold uppercase tracking-wider text-[#7188a3] mb-2">Bidang Rekognisi</p>
											<div class="flex flex-wrap gap-1.5">
												<button
													type="button"
													@click="rightBidang = ''"
													:class="!rightBidang ? 'bg-[#183669] text-white border-[#183669]' : 'bg-slate-50 text-slate-600 border-slate-200 hover:border-[#183669]'"
													class="rounded-full px-2.5 py-1 text-[11px] font-semibold border cursor-pointer transition"
												>
													Semua
												</button>
												<button
													v-for="item in bidangMeta"
													:key="item.key"
													type="button"
													@click="selectRightBidang(item.key)"
													:class="rightBidang === item.key ? 'bg-[#183669] text-white border-[#183669]' : 'bg-slate-50 text-slate-600 border-slate-200 hover:border-[#183669]'"
													class="rounded-full px-2.5 py-1 text-[11px] font-semibold border cursor-pointer transition"
												>
													{{ item.label }}
												</button>
											</div>
										</div>

										<!-- Section 2: Angkatan -->
										<div class="border-t border-[#f0f4f9] pt-3">
											<p class="text-[10.5px] font-bold uppercase tracking-wider text-[#7188a3] mb-2">Angkatan</p>
											<div class="flex flex-wrap gap-1.5">
												<button
													type="button"
													@click="rightAngkatan = ''"
													:class="!rightAngkatan ? 'bg-[#183669] text-white border-[#183669]' : 'bg-slate-50 text-slate-600 border-slate-200 hover:border-[#183669]'"
													class="rounded-full px-2.5 py-1 text-[11px] font-semibold border cursor-pointer transition"
												>
													Semua
												</button>
												<button
													v-for="ang in availableAngkatans"
													:key="ang"
													type="button"
													@click="selectRightAngkatan(ang)"
													:class="rightAngkatan === String(ang) ? 'bg-[#183669] text-white border-[#183669]' : 'bg-slate-50 text-slate-600 border-slate-200 hover:border-[#183669]'"
													class="rounded-full px-2.5 py-1 text-[11px] font-semibold border cursor-pointer transition"
												>
													{{ ang }}
												</button>
												<span v-if="!availableAngkatans.length" class="text-xs text-slate-400">
													Tidak ada data angkatan
												</span>
											</div>
										</div>
									</div>
								</Transition>
							</div>
						</div>

						<!-- Doughnut Chart Kategori Tingkat -->
						<div class="relative w-full max-w-[230px] sm:max-w-[250px] h-[200px] sm:h-[225px] my-2 flex items-center justify-center">
							<div v-if="isLoading" class="h-44 w-44 rounded-full bg-slate-100 animate-pulse"></div>
							<div v-else-if="totalRightKategori === 0" class="flex h-40 w-40 flex-col items-center justify-center rounded-full border-[14px] border-slate-100 text-center px-3">
								<span class="font-poppins text-2xl font-extrabold text-slate-300">0</span>
								<span class="font-inter text-[11px] text-slate-400 leading-tight">Belum ada data sesuai filter</span>
							</div>
							<Doughnut
								v-else
								:key="`kat-${rightAngkatan || 'all'}-${rightBidang || 'all'}-${totalRightKategori}`"
								:data="kategoriDoughnutData"
								:options="kategoriDoughnutOptions"
								:plugins="[kategoriCenterPlugin]"
								aria-label="Grafik Porsi Kategori Tingkat Rekognisi"
							/>
						</div>

						<!-- Legend Badges -->
						<div class="flex flex-wrap items-center justify-center gap-x-3.5 gap-y-2 text-xs font-semibold text-[#475569] pt-2">
							<div v-for="item in kategoriItems" :key="item.key" class="flex items-center gap-1.5">
								<span class="h-2.5 w-2.5 rounded-full shrink-0" :style="{ backgroundColor: item.color }"></span>
								<span>{{ item.label }} ({{ item.count }})</span>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- Dots Indicator (Mobile only) -->
		<div class="flex items-center justify-center gap-2 lg:hidden mt-3">
			<button
				type="button"
				@click="goToSlide(0)"
				class="h-2 rounded-full transition-all duration-300 cursor-pointer"
				:class="activeSlideIndex === 0 ? 'w-6 bg-[#416f65]' : 'w-2 bg-slate-300 hover:bg-slate-400'"
				aria-label="Slide 1: Distribusi Bidang"
			></button>
			<button
				type="button"
				@click="goToSlide(1)"
				class="h-2 rounded-full transition-all duration-300 cursor-pointer"
				:class="activeSlideIndex === 1 ? 'w-6 bg-[#416f65]' : 'w-2 bg-slate-300 hover:bg-slate-400'"
				aria-label="Slide 2: Porsi Kategori Tingkat"
			></button>
		</div>
	</div>
</template>
