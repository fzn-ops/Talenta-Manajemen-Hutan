<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import ImagePreviewModal from '@/Components/dashboard/ImagePreviewModal.vue';

const props = defineProps({
	show: {
		type: Boolean,
		default: false,
	},
	data: {
		type: Object,
		default: () => ({}),
	},
});

const emit = defineEmits(['close']);

const showImagePreview = ref(false);

const bidangMap = {
	kompetisi: 'Kompetisi',
	pengakuan: 'Pengakuan',
	penghargaan: 'Penghargaan',
	organisasi: 'Organisasi',
	hasil_karya: 'Hasil Karya',
	kewirausahaan: 'Kewirausahaan',
	aksi_kemanusiaan: 'Aksi Kemanusiaan',
};

const kategoriMap = {
	internasional: 'Internasional',
	regional: 'Regional',
	nasional: 'Nasional',
	provinsi: 'Provinsi',
	lokal_pt: 'Lokal / Perguruan Tinggi',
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

const buktiUrl = computed(() => getFileSrc(props.data?.bukti_sertifikat));
const buktiIsPdf = computed(() => {
	const p = props.data?.bukti_sertifikat;
	return typeof p === 'string' && p.toLowerCase().split('?')[0].endsWith('.pdf');
});
const buktiFileName = computed(() => {
	const p = props.data?.bukti_sertifikat;
	return typeof p === 'string' ? p.split('/').pop() : 'Sertifikat.pdf';
});

const formatDate = (dateStr) => {
	if (!dateStr) return '-';
	try {
		return new Date(dateStr).toLocaleDateString('id-ID', {
			day: 'numeric',
			month: 'long',
			year: 'numeric',
		});
	} catch {
		return dateStr;
	}
};

const handleKeydown = (e) => {
	if (e.key === 'Escape' && props.show && !showImagePreview.value) {
		emit('close');
	}
};

onMounted(() => window.addEventListener('keydown', handleKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', handleKeydown));
</script>

<template>
	<Teleport to="body">
		<Transition
			enter-active-class="transition duration-200 ease-out"
			enter-from-class="opacity-0"
			enter-to-class="opacity-100"
			leave-active-class="transition duration-150 ease-in"
			leave-from-class="opacity-100"
			leave-to-class="opacity-0"
		>
			<div
				v-if="show"
				class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[2px] font-poppins"
				@click.self="$emit('close')"
			>
				<div class="relative flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-200">
					<!-- Header -->
					<div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
						<div>
							<h3 class="text-lg font-bold text-[#17334F]">Detail Rekognisi Mahasiswa</h3>
							<p class="font-inter text-xs text-slate-500 mt-0.5">
								Diunggah pada {{ formatDate(data?.created_at) }}
							</p>
						</div>
						<button
							type="button"
							@click="$emit('close')"
							class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 cursor-pointer"
							aria-label="Tutup modal"
						>
							<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
								<path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
							</svg>
						</button>
					</div>

					<!-- Body -->
					<div class="flex-1 overflow-y-auto px-6 py-5 space-y-4 font-inter">
						<!-- Identitas Mahasiswa -->
						<div class="grid grid-cols-1 gap-3 sm:grid-cols-3 rounded-xl border border-[#e2e8f0] bg-slate-50/70 p-3.5">
							<div>
								<p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Nama Mahasiswa</p>
								<p class="mt-0.5 text-sm font-bold text-[#17334F]">{{ data?.user?.nama || data?.user?.name || '-' }}</p>
							</div>
							<div>
								<p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">NIM</p>
								<p class="mt-0.5 text-sm font-semibold text-slate-700">{{ data?.user?.nim || '-' }}</p>
							</div>
							<div>
								<p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Angkatan</p>
								<p class="mt-0.5 text-sm font-semibold text-slate-700">{{ data?.user?.angkatan ? `Angkatan ${data.user.angkatan}` : '-' }}</p>
							</div>
						</div>

						<!-- Nama Kegiatan -->
						<div>
							<label class="mb-1.5 block font-poppins text-xs font-semibold text-[#17334F]">Nama Kegiatan</label>
							<div class="rounded-[10px] border border-gray-200 bg-gray-100 px-3.5 py-2.5 text-sm font-semibold text-[#17334F]">
								{{ data?.nama_kegiatan || '-' }}
							</div>
						</div>

						<!-- Bidang & Kategori -->
						<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
							<div>
								<label class="mb-1.5 block font-poppins text-xs font-semibold text-[#17334F]">Bidang</label>
								<div class="rounded-[10px] border border-gray-200 bg-gray-100 px-3.5 py-2.5 text-sm font-medium text-gray-700">
									{{ bidangMap[data?.bidang] || data?.bidang || '-' }}
								</div>
							</div>
							<div>
								<label class="mb-1.5 block font-poppins text-xs font-semibold text-[#17334F]">Kategori Tingkat</label>
								<div class="rounded-[10px] border border-gray-200 bg-gray-100 px-3.5 py-2.5 text-sm font-medium text-gray-700">
									{{ kategoriMap[data?.kategori] || data?.kategori || '-' }}
								</div>
							</div>
						</div>

						<!-- Deskripsi -->
						<div>
							<label class="mb-1.5 block font-poppins text-xs font-semibold text-[#17334F]">Deskripsi</label>
							<div class="min-h-[84px] whitespace-pre-line rounded-[10px] border border-gray-200 bg-gray-100 px-3.5 py-2.5 text-sm text-gray-700">
								{{ data?.deskripsi || '-' }}
							</div>
						</div>

						<!-- Bukti -->
						<div>
							<label class="mb-1.5 block font-poppins text-xs font-semibold text-[#17334F]">Bukti</label>
							<div v-if="buktiUrl">
								<div v-if="buktiIsPdf" class="flex items-center justify-between gap-3 rounded-xl border border-[#d6e0ee] bg-slate-50 px-4 py-3">
									<div class="flex items-center gap-3 min-w-0">
										<div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-red-100 text-red-600 font-bold text-xs">
											PDF
										</div>
										<div class="min-w-0">
											<p class="truncate text-xs font-semibold text-[#17334F]">{{ buktiFileName }}</p>
											<p class="text-[11px] text-slate-500">Dokumen PDF</p>
										</div>
									</div>
									<a
										:href="buktiUrl"
										target="_blank"
										rel="noopener noreferrer"
										class="shrink-0 rounded-lg bg-[#183669] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#122b54]"
									>
										Buka PDF
									</a>
								</div>

								<div v-else class="flex flex-col items-start">
									<button
										type="button"
										@click="showImagePreview = true"
										class="overflow-hidden rounded-xl border border-[#d6e0ee] bg-slate-50 cursor-pointer focus:outline-none"
										title="Tekan untuk melihat ukuran penuh"
									>
										<img
											:src="buktiUrl"
											alt="Bukti Sertifikat"
											class="max-h-60 w-auto object-contain"
										/>
									</button>
									<p class="mt-1.5 text-[11px] italic text-slate-500">
										<span class="text-red-500">*</span>Tekan gambar untuk melihat ukuran penuh
									</p>
								</div>
							</div>
							<div v-else class="rounded-[10px] border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-xs text-slate-400">
								Tidak ada file bukti sertifikat.
							</div>
						</div>
					</div>

					<!-- Footer -->
					<div class="flex items-center justify-end border-t border-slate-100 bg-slate-50/70 px-6 py-4">
						<button
							type="button"
							@click="$emit('close')"
							class="rounded-[10px] bg-[#183669] px-6 py-2.5 text-xs sm:text-sm font-semibold text-white transition hover:bg-[#122b54] cursor-pointer"
						>
							Tutup
						</button>
					</div>
				</div>
			</div>
		</Transition>

		<!-- Fullscreen Image Preview -->
		<ImagePreviewModal
			:show="showImagePreview"
			:images="buktiUrl ? [buktiUrl] : []"
			:initial-index="0"
			@close="showImagePreview = false"
		/>
	</Teleport>
</template>
