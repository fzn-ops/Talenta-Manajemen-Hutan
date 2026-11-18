<script setup>
import { computed, ref, onMounted, onUnmounted, onBeforeUnmount } from 'vue';
import { router } from '@inertiajs/vue3';
import { Pie, Doughnut } from 'vue-chartjs';
import {
	Chart as ChartJS,
	ArcElement,
	Tooltip,
	Legend,
} from 'chart.js';
import ChartDataLabels from 'chartjs-plugin-datalabels';

ChartJS.register(ArcElement, Tooltip, Legend);

const props = defineProps({
	participantDistribution: {
		type: Array,
		default: () => [
			{ category: 'Professional', count: 0, color: '#7c72ff' },
			{ category: 'Bisnis', count: 0, color: '#ff8b85' },
			{ category: 'Birokrat', count: 0, color: '#38bdf8' },
			{ category: 'Akademisi', count: 0, color: '#fb923c' },
		],
	},
	totalMahasiswa: {
		type: Number,
		default: 0,
	},
	availableAngkatans: {
		type: Array,
		default: () => [],
	},
	selectedAngkatan: {
		type: [String, Number],
		default: null,
	},
	verificationStats: {
		type: Object,
		default: () => ({
			menunggu: 0,
			disetujui: 0,
			ditolak: 0,
			detail: {
				pengajuan: { menunggu: 0, disetujui: 0, ditolak: 0 },
				pendaftaran: { menunggu: 0, disetujui: 0, ditolak: 0 },
				hasil: { menunggu: 0, disetujui: 0, ditolak: 0 },
			},
		}),
	},
	isLoading: {
		type: Boolean,
		default: false,
	},
});

// ==========================================
// 1. FILTER ANGKATAN DROPDOWN STATE
// ==========================================
const isFilterOpen = ref(false);
const filterContainerRef = ref(null);

const activeAngkatan = computed(() => {
	return props.selectedAngkatan !== null && props.selectedAngkatan !== ''
		? String(props.selectedAngkatan)
		: null;
});

const hasActiveFilter = computed(() => activeAngkatan.value !== null);

const toggleFilterDropdown = () => {
	isFilterOpen.value = !isFilterOpen.value;
};

const closeFilterDropdown = (e) => {
	if (filterContainerRef.value && !filterContainerRef.value.contains(e.target)) {
		isFilterOpen.value = false;
	}
};

const selectAngkatan = (ang) => {
	isFilterOpen.value = false;
	const targetAngkatan = ang === activeAngkatan.value ? null : ang;
	router.get(
		'/admin/dashboard',
		{ angkatan: targetAngkatan || undefined },
		{ preserveState: true, preserveScroll: true, replace: true }
	);
};

const resetFilter = () => {
	isFilterOpen.value = false;
	router.get(
		'/admin/dashboard',
		{ angkatan: undefined },
		{ preserveState: true, preserveScroll: true, replace: true }
	);
};

// ==========================================
// 2. DATA PIE CHART: DISTRIBUSI MAHASISWA PER KATEGORI ROADMAP
// ==========================================
const participantStats = computed(() => props.participantDistribution || []);
const totalParticipants = computed(() => {
	return participantStats.value.reduce((acc, curr) => acc + (Number(curr.count) || 0), 0);
});

const roadmapPieData = computed(() => ({
	labels: participantStats.value.map((s) => s.category),
	datasets: [
		{
			data: participantStats.value.map((s) => s.count),
			backgroundColor: participantStats.value.map((s) => s.color),
			borderColor: '#ffffff',
			borderWidth: 2,
			hoverOffset: 6,
		},
	],
}));

const roadmapPieOptions = {
	responsive: true,
	maintainAspectRatio: false,
	layout: { padding: 12 },
	animation: { duration: 1000, easing: 'easeOutQuart' },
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
					const value = context.parsed;
					const percentage = totalParticipants.value > 0 ? ((value / totalParticipants.value) * 100).toFixed(1) : 0;
					return ` ${context.label}: ${value} orang (${percentage}%)`;
				},
			},
		},
		datalabels: {
			color: '#ffffff',
			font: { family: 'Poppins', weight: 'bold', size: 11 },
			formatter(value) {
				if (!totalParticipants.value || value === 0) return '';
				const pct = ((value / totalParticipants.value) * 100).toFixed(0);
				return Number(pct) >= 6 ? `${pct}%` : '';
			},
		},
	},
};

// ==========================================
// 3. DATA DOUGHNUT CHART: STATUS ANTREAN VERIFIKASI BERKAS (HANYA MENUNGGU / PERLU REVIEW)
// ==========================================
const antreanDetail = computed(() => {
	const detail = props.verificationStats?.detail || {};
	return [
		{
			label: 'Persetujuan Aktivitas',
			count: Number(detail?.pengajuan?.menunggu) || 0,
			color: '#3b82f6', // Biru
		},
		{
			label: 'Bukti Pendaftaran',
			count: Number(detail?.pendaftaran?.menunggu) || 0,
			color: '#f59e0b', // Amber / Kuning
		},
		{
			label: 'Hasil Aktivitas',
			count: Number(detail?.hasil?.menunggu) || 0,
			color: '#10b981', // Hijau Emerald
		},
	];
});

const totalAntreanMenunggu = computed(() => {
	return antreanDetail.value.reduce((acc, curr) => acc + curr.count, 0);
});

const verificationPieData = computed(() => ({
	labels: antreanDetail.value.map((item) => item.label),
	datasets: [
		{
			data: antreanDetail.value.map((item) => item.count),
			backgroundColor: antreanDetail.value.map((item) => item.color),
			borderColor: '#ffffff',
			borderWidth: 3,
			hoverOffset: 6,
		},
	],
}));

// Plugin agar angka di tengah digambar ke Canvas Chart.js (di bawah layer tooltip)
const centerTextPlugin = {
	id: 'centerTextPlugin',
	beforeDraw(chart) {
		const { ctx, chartArea } = chart;
		if (!chartArea) return;
		const total = totalAntreanMenunggu.value || 0;
		const centerX = (chartArea.left + chartArea.right) / 2;
		const centerY = (chartArea.top + chartArea.bottom) / 2;

		ctx.save();
		ctx.textAlign = 'center';
		ctx.textBaseline = 'middle';

		// Angka Total
		ctx.font = '800 28px Poppins, sans-serif';
		ctx.fillStyle = '#17334F';
		ctx.fillText(String(total), centerX, centerY - 8);

		// Label "Total Antrean"
		ctx.font = '500 11.5px Inter, sans-serif';
		ctx.fillStyle = '#64748b';
		ctx.fillText('Menunggu Review', centerX, centerY + 14);

		ctx.restore();
	},
};

const verificationPieOptions = {
	responsive: true,
	maintainAspectRatio: false,
	cutout: '70%',
	layout: { padding: 12 },
	animation: { duration: 1000, easing: 'easeOutQuart' },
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
					const pct = totalAntreanMenunggu.value > 0 ? ((val / totalAntreanMenunggu.value) * 100).toFixed(1) : 0;
					return ` ${context.label}: ${val} berkas (${pct}%)`;
				},
			},
		},
		datalabels: {
			display: false,
		},
	},
};

// ==========================================
// 4. RESPONSIVE / TOUCH SLIDER (FOR MOBILE)
// ==========================================
const activeSlideIndex = ref(0);
const isDesktop = ref(false);

const updateScreenSize = () => {
	if (typeof window !== 'undefined') {
		isDesktop.value = window.innerWidth >= 1024;
	}
};

onMounted(() => {
	updateScreenSize();
	document.addEventListener('click', closeFilterDropdown);
	window.addEventListener('resize', updateScreenSize, { passive: true });
});

onBeforeUnmount(() => {
	document.removeEventListener('click', closeFilterDropdown);
	if (typeof window !== 'undefined') {
		window.removeEventListener('resize', updateScreenSize);
	}
});

const goToSlide = (index) => {
	activeSlideIndex.value = index;
	dragOffset.value = 0;
};

// Touch / Mouse Dragging
const isDragging = ref(false);
const dragStartX = ref(0);
const dragStartY = ref(0);
const dragOffset = ref(0);
let isHorizontalDrag = null;

const startDrag = (clientX, clientY) => {
	if (isDesktop.value) return;
	isDragging.value = true;
	dragStartX.value = clientX;
	dragStartY.value = clientY;
	dragOffset.value = 0;
	isHorizontalDrag = null;
};

const moveDrag = (clientX, clientY, e) => {
	if (!isDragging.value || isDesktop.value) return;
	const deltaX = clientX - dragStartX.value;
	const deltaY = clientY - dragStartY.value;

	if (isHorizontalDrag === null && (Math.abs(deltaX) > 6 || Math.abs(deltaY) > 6)) {
		isHorizontalDrag = Math.abs(deltaX) > Math.abs(deltaY);
	}

	if (isHorizontalDrag === false) {
		isDragging.value = false;
		dragOffset.value = 0;
		return;
	}

	if (isHorizontalDrag === true) {
		if (e && e.cancelable && e.preventDefault) {
			e.preventDefault();
		}
		if ((activeSlideIndex.value === 0 && deltaX > 0) || (activeSlideIndex.value === 1 && deltaX < 0)) {
			dragOffset.value = deltaX * 0.28;
		} else {
			dragOffset.value = deltaX;
		}
	}
};

const endDrag = () => {
	if (!isDragging.value) return;
	isDragging.value = false;
	const threshold = 40;
	if (dragOffset.value < -threshold && activeSlideIndex.value < 1) {
		activeSlideIndex.value = 1;
	} else if (dragOffset.value > threshold && activeSlideIndex.value > 0) {
		activeSlideIndex.value = 0;
	}
	dragOffset.value = 0;
	isHorizontalDrag = null;
};

const handleTouchStart = (e) => {
	if (e.touches && e.touches.length === 1) {
		startDrag(e.touches[0].clientX, e.touches[0].clientY);
	}
};
const handleTouchMove = (e) => {
	if (e.touches && e.touches.length === 1) {
		moveDrag(e.touches[0].clientX, e.touches[0].clientY, e);
	}
};
const handleTouchEnd = () => endDrag();

const handleMouseDown = (e) => {
	if (e.button !== 0) return;
	startDrag(e.clientX, e.clientY);
};
const handleMouseMove = (e) => moveDrag(e.clientX, e.clientY, e);
const handleMouseUp = () => endDrag();
const handleMouseLeave = () => {
	if (isDragging.value) endDrag();
};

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
				class="flex lg:grid lg:grid-cols-2 lg:gap-6 will-change-transform lg:!transform-none lg:!cursor-default"
				:class="isDragging ? 'transition-none cursor-grabbing' : 'transition-transform duration-500 ease-[cubic-bezier(0.22,1,0.36,1)] cursor-grab'"
				:style="mobileTrackStyle"
				@touchstart="handleTouchStart"
				@touchmove="handleTouchMove"
				@touchend="handleTouchEnd"
				@mousedown="handleMouseDown"
				@mousemove="handleMouseMove"
				@mouseup="handleMouseUp"
				@mouseleave="handleMouseLeave"
			>
				<!-- Card 1: Pie Chart Distribusi Mahasiswa per Kategori Roadmap -->
				<div class="w-full shrink-0 lg:shrink px-1 lg:px-0">
					<div class="w-full rounded-2xl bg-white p-5 sm:p-6 shadow-xs border border-[#e2e8f0] flex flex-col items-center justify-between min-h-[380px] relative">
						
						<!-- Card 1 Header: Judul (Tengah) & Button Filter Angkatan (Absolute di Kanan) -->
						<div class="w-full relative flex items-center justify-center min-h-[42px] px-8 sm:px-12 z-20">
							<div class="text-center">
								<h2 class="font-poppins text-[14px] sm:text-[16px] font-bold text-[#17334F] leading-snug">
									Distribusi Mahasiswa per Kategori Roadmap
								</h2>
								<p v-if="activeAngkatan" class="font-inter text-[11px] font-semibold text-[#183669] mt-0.5">
									Filter: Angkatan {{ activeAngkatan }}
								</p>
							</div>

							<!-- Button Filter Angkatan (Di pojok kanan atas) -->
							<div ref="filterContainerRef" class="absolute right-0 top-1/2 -translate-y-1/2 shrink-0" @click.stop @keydown.escape="isFilterOpen = false">
								<button
									type="button"
									@click="toggleFilterDropdown"
									class="relative flex h-[38px] w-[38px] sm:h-[42px] sm:w-[42px] shrink-0 items-center justify-center rounded-[10px] border-2 bg-transparent text-[#183669] transition-colors focus:outline-none select-none cursor-pointer"
									:class="isFilterOpen || hasActiveFilter
										? 'border-[#183669]'
										: 'border-[#d6e0ee] hover:border-[#8ea9cb]'"
									title="Filter Angkatan"
								>
									<img
										src="/assets/icons/filter.svg"
										alt="Filter Icon"
										class="h-4 w-4 sm:h-5 sm:w-5 shrink-0 object-contain pointer-events-none"
									/>
									<!-- Red active indicator dot -->
									<span
										v-if="hasActiveFilter"
										class="absolute top-2 right-2 h-2 w-2 rounded-full bg-[#ef4444] ring-2 ring-[#eef2f7]"
									></span>
								</button>

								<!-- Dropdown Menu Filter Angkatan (Gaya Mahasiswa.vue) -->
								<Transition
									enter-active-class="transition duration-150 ease-out"
									enter-from-class="transform scale-95 opacity-0 translate-y-1"
									enter-to-class="transform scale-100 opacity-100 translate-y-0"
									leave-active-class="transition duration-100 ease-in"
									leave-from-class="transform scale-100 opacity-100 translate-y-0"
									leave-to-class="transform scale-95 opacity-0 translate-y-1"
								>
									<div
										v-if="isFilterOpen"
										class="absolute right-0 top-full mt-2 w-60 z-50 rounded-[14px] border border-[#d6e0ee] bg-white p-3.5 shadow-2xl ring-1 ring-black/10 font-inter"
									>
										<!-- Header with Reset -->
										<div class="flex items-center justify-between border-b border-[#f0f4f9] pb-2">
											<p class="font-poppins text-xs font-bold text-[#183669]">
												Filter Angkatan
											</p>
											<button
												v-if="hasActiveFilter"
												type="button"
												@click="resetFilter"
												class="font-inter text-[11px] font-semibold text-[#dc2626] hover:underline cursor-pointer"
											>
												Reset
											</button>
										</div>

										<!-- List Angkatan -->
										<div class="mt-2.5 max-h-[220px] overflow-y-auto space-y-1 pr-1">
											<!-- Opsi Semua Angkatan -->
											<button
												type="button"
												@click="resetFilter"
												class="w-full flex items-center justify-between rounded-lg px-2.5 py-1.5 hover:bg-[#f8fafc] cursor-pointer transition text-left text-xs select-none"
												:class="!hasActiveFilter ? 'bg-[#f0f4f9] font-bold text-[#183669]' : 'text-[#334155] font-medium'"
											>
												<span>Semua Angkatan</span>
												<svg v-if="!hasActiveFilter" class="h-3.5 w-3.5 text-[#183669]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
													<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
												</svg>
											</button>

											<!-- Tiap Angkatan -->
											<button
												v-for="ang in props.availableAngkatans"
												:key="ang"
												type="button"
												@click="selectAngkatan(String(ang))"
												class="w-full flex items-center justify-between rounded-lg px-2.5 py-1.5 hover:bg-[#f8fafc] cursor-pointer transition text-left text-xs select-none"
												:class="activeAngkatan === String(ang) ? 'bg-[#f0f4f9] font-bold text-[#183669]' : 'text-[#334155] font-medium'"
											>
												<span>Angkatan {{ ang }}</span>
												<svg v-if="activeAngkatan === String(ang)" class="h-3.5 w-3.5 text-[#183669]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
													<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
												</svg>
											</button>

											<div v-if="props.availableAngkatans.length === 0" class="py-2 text-center text-xs text-gray-400">
												Tidak ada data angkatan
											</div>
										</div>
									</div>
								</Transition>
							</div>
						</div>

						<!-- Chart Canvas -->
						<div class="relative w-full max-w-[240px] sm:max-w-[260px] h-[210px] sm:h-[250px] my-2 flex items-center justify-center">
							<div v-if="isLoading" class="h-44 w-44 rounded-full bg-slate-100 animate-pulse"></div>
							<Pie
								v-else
								:data="roadmapPieData"
								:options="roadmapPieOptions"
								:plugins="[ChartDataLabels]"
								aria-label="Grafik Distribusi Mahasiswa per Kategori Roadmap"
							/>
						</div>

						<!-- Legend Badges Below Chart -->
						<div class="flex flex-wrap items-center justify-center gap-3 sm:gap-4 text-xs font-semibold text-[#475569] pt-2">
							<div v-for="item in participantStats" :key="item.category" class="flex items-center gap-1.5">
								<span class="h-3 w-3 rounded-full shrink-0" :style="{ backgroundColor: item.color }"></span>
								<span>{{ item.category }} ({{ item.count }})</span>
							</div>
						</div>
					</div>
				</div>

				<!-- Card 2: Doughnut Chart Status Antrean Verifikasi Berkas -->
				<div class="w-full shrink-0 lg:shrink px-1 lg:px-0">
					<div class="w-full rounded-2xl bg-white p-5 sm:p-6 shadow-xs border border-[#e2e8f0] flex flex-col items-center justify-between min-h-[380px]">
						<div class="w-full">
							<h2 class="text-center font-poppins text-[14px] sm:text-[16px] font-bold text-[#17334F] leading-snug px-2">
								Verifikasi Berkas Yang Perlu Ditinjau
							</h2>
						</div>

						<div class="relative w-full max-w-[240px] sm:max-w-[260px] h-[210px] sm:h-[250px] my-2 flex items-center justify-center">
							<div v-if="isLoading" class="h-44 w-44 rounded-full bg-slate-100 animate-pulse"></div>
							<Doughnut
								v-else
								:data="verificationPieData"
								:options="verificationPieOptions"
								:plugins="[centerTextPlugin]"
								aria-label="Grafik Donat Status Antrean Verifikasi Berkas"
							/>
						</div>

						<!-- Legend Badges Below Chart -->
						<div class="flex flex-wrap items-center justify-center gap-3 sm:gap-4 text-xs font-semibold text-[#475569] pt-2">
							<div v-for="item in antreanDetail" :key="item.label" class="flex items-center gap-1.5">
								<span class="h-3 w-3 rounded-full shrink-0" :style="{ backgroundColor: item.color }"></span>
								<span>{{ item.label }} ({{ item.count }})</span>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- Dots Pagination Indicator (Mobile only) -->
		<div class="flex items-center justify-center gap-2 lg:hidden mt-4">
			<button
				type="button"
				@click="goToSlide(0)"
				class="h-2 rounded-full transition-all duration-300 cursor-pointer"
				:class="activeSlideIndex === 0 ? 'w-6 bg-[#416f65]' : 'w-2 bg-slate-300 hover:bg-slate-400'"
				aria-label="Slide 1: Distribusi Roadmap"
			></button>
			<button
				type="button"
				@click="goToSlide(1)"
				class="h-2 rounded-full transition-all duration-300 cursor-pointer"
				:class="activeSlideIndex === 1 ? 'w-6 bg-[#416f65]' : 'w-2 bg-slate-300 hover:bg-slate-400'"
				aria-label="Slide 2: Antrean Verifikasi"
			></button>
		</div>
	</div>
</template>
