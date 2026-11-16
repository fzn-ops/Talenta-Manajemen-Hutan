<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import ImagePreviewModal from '@/Components/dashboard/ImagePreviewModal.vue';
import CardImage from '@/Components/dashboard/CardImage.vue';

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

const emit = defineEmits(['close', 'approve', 'reject']);

// Height resize state untuk deskripsi output
const deskripsiHeight = ref(150);
const isResizing = ref(false);

const startResize = (e) => {
	if (e.type === 'mousedown') {
		e.preventDefault();
	}

	e.stopPropagation();
	isResizing.value = true;

	const startY = e.type.includes('touch')
		? e.touches[0].clientY
		: e.clientY;

	const startHeight = deskripsiHeight.value;

	const onMouseMove = (moveEvent) => {
		if (!isResizing.value) return;

		const clientY = moveEvent.type.includes('touch')
			? moveEvent.touches[0].clientY
			: moveEvent.clientY;

		const newHeight = Math.max(
			90,
			Math.min(450, startHeight + (clientY - startY)),
		);

		deskripsiHeight.value = newHeight;
	};

	const onMouseUp = (upEvent) => {
		upEvent.stopPropagation();
		isResizing.value = false;

		window.removeEventListener('mousemove', onMouseMove);
		window.removeEventListener('mouseup', onMouseUp);
		window.removeEventListener('touchmove', onMouseMove);
		window.removeEventListener('touchend', onMouseUp);
	};

	window.addEventListener('mousemove', onMouseMove);
	window.addEventListener('mouseup', onMouseUp);
	window.addEventListener('touchmove', onMouseMove, {
		passive: false,
	});
	window.addEventListener('touchend', onMouseUp);
};

// Lightbox gambar
const showImageModal = ref(false);
const selectedImage = ref('');

/**
 * Menghasilkan URL file yang dapat dipakai oleh gambar atau iframe PDF.
 */
const getFileSrc = (file) => {
	if (file && typeof file === 'object') {
		file = file.url || file.path || file.src || '';
	}

	if (typeof file !== 'string' || !file) return '';

	if (
		file.startsWith('http://') ||
		file.startsWith('https://') ||
		file.startsWith('blob:') ||
		file.startsWith('data:')
	) {
		return file;
	}

	if (file.startsWith('/storage/')) return file;
	if (file.startsWith('storage/')) return `/${file}`;
	if (file.startsWith('/')) return file;

	return `/storage/${file}`;
};

/**
 * Mendeteksi PDF berdasarkan MIME type, nama file, atau URL.
 */
const isPdfFile = (file) => {
	if (!file) return false;

	if (typeof file === 'object') {
		const mimeType = String(
			file.type ||
			file.mime_type ||
			file.mimeType ||
			'',
		).toLowerCase();

		const fileName =
			file.name ||
			file.filename ||
			file.original_name ||
			file.url ||
			file.path ||
			file.src ||
			'';

		return (
			mimeType.includes('pdf') ||
			/\.pdf(?:$|[?#])/i.test(String(fileName))
		);
	}

	return (
		/^data:application\/pdf(?:;|,)/i.test(file) ||
		/\.pdf(?:$|[?#])/i.test(file)
	);
};

const openImage = (gambar) => {
	selectedImage.value = gambar;
	showImageModal.value = true;
};

// Backdrop dan keyboard
const isBackdropClick = ref(false);

const handleBackdropMouseDown = (e) => {
	isBackdropClick.value = e.target === e.currentTarget;
};

const handleBackdropMouseUp = (e) => {
	if (
		isBackdropClick.value &&
		e.target === e.currentTarget
	) {
		handleClose();
	}

	isBackdropClick.value = false;
};

const handleClose = () => {
	if (document.activeElement instanceof HTMLElement) {
		document.activeElement.blur();
	}

	emit('close');
};

const handleKeyDown = (e) => {
	if (e.key !== 'Escape' || !props.show) return;

	if (document.activeElement instanceof HTMLElement) {
		document.activeElement.blur();
	}

	if (showImageModal.value) {
		e.preventDefault();
		e.stopPropagation();
		e.stopImmediatePropagation();
		showImageModal.value = false;
		return;
	}

	handleClose();
};

onMounted(() => {
	document.addEventListener('keydown', handleKeyDown);
});

onBeforeUnmount(() => {
	document.removeEventListener('keydown', handleKeyDown);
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
				class="fixed inset-0 z-50 flex min-h-screen items-start justify-center overflow-y-auto overscroll-contain bg-slate-900/40 p-3 backdrop-blur-xs sm:p-6"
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
						class="relative my-auto w-full max-w-4xl transform overflow-visible rounded-[16px] border border-[#e2e8f0] bg-white p-4 font-poppins shadow-2xl sm:rounded-[20px] sm:p-7"
					>
						<!-- Modal Header -->
						<div class="mb-4 sm:mb-6">
							<h2
								class="text-[18px] font-bold tracking-tight text-[#183669] sm:text-[22px]"
							>
								Detail Hasil Kegiatan Mahasiswa
							</h2>
						</div>

						<div
							class="grid grid-cols-1 gap-4 sm:gap-6 md:grid-cols-2"
						>
							<!-- Kolom Kiri -->
							<div class="flex flex-col gap-3.5 sm:gap-4">
								<!-- Nama & NIM -->
								<div
									class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4"
								>
									<div>
										<label
											class="block text-[12.5px] font-semibold text-[#183669] sm:text-[13px]"
										>
											Nama Mahasiswa
										</label>

										<p
											class="mt-0.5 font-inter text-[10.5px] text-[#7188a3] sm:text-[11px]"
										>
											Nama lengkap mahasiswa
										</p>

										<input
											type="text"
											readonly
											:value="data?.nama_mahasiswa || '-'"
											class="mt-1 h-[42px] w-full cursor-default rounded-[10px] border border-[#d6e0ee] bg-[#f8fafc] px-3.5 font-inter text-[13px] text-[#1e3456] outline-none ring-0 transition-none focus:border-[#d6e0ee] focus:outline-none focus:ring-0 sm:mt-1.5 sm:h-[44px] sm:text-[14px]"
											style="outline: none !important; box-shadow: none !important;"
										/>
									</div>

									<div>
										<label
											class="block text-[12.5px] font-semibold text-[#183669] sm:text-[13px]"
										>
											NIM
										</label>

										<p
											class="mt-0.5 font-inter text-[10.5px] text-[#7188a3] sm:text-[11px]"
										>
											Nomor Induk Mahasiswa
										</p>

										<input
											type="text"
											readonly
											:value="data?.nim || '-'"
											class="mt-1 h-[42px] w-full cursor-default rounded-[10px] border border-[#d6e0ee] bg-[#f8fafc] px-3.5 font-inter text-[13px] text-[#1e3456] outline-none ring-0 transition-none focus:border-[#d6e0ee] focus:outline-none focus:ring-0 sm:mt-1.5 sm:h-[44px] sm:text-[14px]"
											style="outline: none !important; box-shadow: none !important;"
										/>
									</div>
								</div>

								<!-- Nama Kegiatan & Jenis Roadmap -->
								<div
									class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4"
								>
									<div>
										<label
											class="block text-[12.5px] font-semibold text-[#183669] sm:text-[13px]"
										>
											Nama Kegiatan
										</label>

										<p
											class="mt-0.5 font-inter text-[10.5px] text-[#7188a3] sm:text-[11px]"
										>
											Judul aktivitas yang diikuti
										</p>

										<input
											type="text"
											readonly
											:value="data?.nama_kegiatan || '-'"
											class="mt-1 h-[42px] w-full cursor-default rounded-[10px] border border-[#d6e0ee] bg-[#f8fafc] px-3.5 font-inter text-[13px] text-[#1e3456] outline-none ring-0 transition-none focus:border-[#d6e0ee] focus:outline-none focus:ring-0 sm:mt-1.5 sm:h-[44px] sm:text-[14px]"
											style="outline: none !important; box-shadow: none !important;"
										/>
									</div>

									<div>
										<label
											class="block text-[12.5px] font-semibold text-[#183669] sm:text-[13px]"
										>
											Jenis Roadmap
										</label>

										<p
											class="mt-0.5 font-inter text-[10.5px] text-[#7188a3] sm:text-[11px]"
										>
											Kategori jalur karir
										</p>

										<input
											type="text"
											readonly
											:value="data?.jenis_roadmap || '-'"
											class="mt-1 h-[42px] w-full cursor-default rounded-[10px] border border-[#d6e0ee] bg-[#f8fafc] px-3.5 font-inter text-[13px] text-[#1e3456] outline-none ring-0 transition-none focus:border-[#d6e0ee] focus:outline-none focus:ring-0 sm:mt-1.5 sm:h-[44px] sm:text-[14px]"
											style="outline: none !important; box-shadow: none !important;"
										/>
									</div>
								</div>

								<!-- Deskripsi Output -->
								<div class="flex flex-1 flex-col">
									<label
										class="block text-[12.5px] font-semibold text-[#183669] sm:text-[13px]"
									>
										Deskripsi Output
									</label>

									<p
										class="mb-1.5 mt-0.5 font-inter text-[10.5px] text-[#7188a3] sm:text-[11px]"
									>
										Rincian hasil kegiatan yang diserahkan
										oleh mahasiswa
									</p>

									<div
										class="relative flex flex-1 flex-col overflow-hidden rounded-[10px] border border-[#d6e0ee] bg-[#f8fafc]"
									>
										<textarea
											readonly
											:value="data?.deskripsi || '-'"
											:style="{
												height: `${deskripsiHeight}px`,
											}"
											class="w-full cursor-default resize-none overflow-y-auto border-0 bg-transparent p-3.5 pb-6 font-inter text-[13px] leading-relaxed text-[#1e3456] outline-none ring-0 shadow-none focus:border-transparent focus:outline-none focus:ring-0 sm:text-[14px]"
											style="border: none !important; outline: none !important; box-shadow: none !important;"
										></textarea>

										<div
											class="absolute bottom-0 left-0 flex h-3.5 w-full cursor-ns-resize select-none items-center justify-center rounded-b-[9px] border-t border-[#d6e0ee] bg-[#fafcff] transition hover:bg-[#e8eef8]"
											style="touch-action: none;"
											title="Tarik ke bawah untuk memanjangkan kotak deskripsi"
											@mousedown="startResize"
											@touchstart.passive="startResize"
										>
											<div
												class="h-1 w-12 rounded-full bg-[#cbd5e1]"
											></div>
										</div>
									</div>
								</div>
							</div>

							<!-- Kolom Kanan -->
							<div class="flex flex-col gap-3.5 sm:gap-4">
								<!-- Bukti Kegiatan -->
								<div>
									<label
										class="block text-[12.5px] font-semibold text-[#183669] sm:text-[13px]"
									>
										Bukti Kegiatan
									</label>

									<p
										class="mb-1.5 mt-0.5 font-inter text-[10.5px] text-[#7188a3] sm:text-[11px]"
									>
										Dokumentasi / bukti keikutsertaan
										kegiatan
									</p>

									<!-- Tampilan PDF -->
									<div
										v-if="isPdfFile(data?.gambar)"
										class="mt-1.5 overflow-hidden rounded-[12px] border border-[#d6e0ee] bg-[#fafcff] shadow-xs"
									>
										<div
											class="flex items-center justify-between gap-3 border-b border-[#d6e0ee] bg-white px-3 py-2.5"
										>
											<div
												class="flex min-w-0 items-center gap-2 text-left"
											>
												<svg
													class="h-5 w-5 shrink-0 text-red-500"
													fill="none"
													stroke="currentColor"
													stroke-width="2"
													viewBox="0 0 24 24"
													aria-hidden="true"
												>
													<path
														stroke-linecap="round"
														stroke-linejoin="round"
														d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8m-6-6l6 6m-6-6v6h6M8 15h8m-8 3h5"
													/>
												</svg>

												<span
													class="truncate font-inter text-[12px] font-semibold text-[#1e3456]"
												>
													Dokumen PDF
												</span>
											</div>

											<a
												:href="getFileSrc(data?.gambar)"
												target="_blank"
												rel="noopener noreferrer"
												class="shrink-0 rounded-[8px] bg-[#183669] px-3 py-1.5 font-inter text-[11px] font-semibold text-white transition hover:bg-[#244b82] focus:outline-none focus:ring-2 focus:ring-[#183669]/30"
												title="Buka PDF di tab baru"
											>
												Buka PDF
											</a>
										</div>

										<iframe
											:src="getFileSrc(data?.gambar)"
											title="Pratinjau bukti kegiatan dalam format PDF"
											class="h-[360px] w-full border-0 bg-white sm:h-[430px]"
											loading="lazy"
										></iframe>

										<p
											class="border-t border-[#d6e0ee] px-3 py-2 font-inter text-[10.5px] text-[#7188a3] sm:hidden"
										>
											Jika PDF tidak tampil, gunakan tombol
											“Buka PDF”.
										</p>
									</div>

									<!-- Tampilan Gambar -->
									<div
										v-else
										class="mt-1.5 flex min-h-[145px] flex-col items-center justify-center rounded-[12px] border-2 border-dashed border-[#183669]/30 bg-[#fafcff] p-3.5 text-center"
									>
										<div
											class="group relative aspect-[4/3] w-full max-w-[180px] overflow-hidden rounded-[10px] border border-[#d6e0ee] bg-white shadow-xs sm:max-w-[200px]"
										>
											<CardImage
												:src="data?.gambar"
												class="h-full w-full"
												img-class="h-full w-full object-cover"
												alt="Hasil Aktivitas"
												label-text="Gambar tidak ditemukan"
												icon-class="h-6 w-6"
											/>

											<div
												class="absolute inset-0 flex items-center justify-center bg-black/40 p-1.5 opacity-100 transition-opacity sm:opacity-0 sm:group-hover:opacity-100 sm:group-focus-within:opacity-100"
											>
												<button
													type="button"
													class="flex h-7 w-7 cursor-pointer items-center justify-center rounded-full bg-black/60 text-white shadow-sm outline-none transition hover:scale-110 hover:bg-black/85 active:scale-95"
													style="outline: none !important; box-shadow: none !important;"
													title="Lihat Gambar Penuh"
													@click.stop.prevent="
														(e) => {
															if (
																e.currentTarget
															) {
																e.currentTarget.blur();
															}

															openImage(
																data?.gambar,
															);
														}
													"
												>
													<svg
														class="h-3.5 w-3.5"
														fill="none"
														stroke="currentColor"
														stroke-width="2"
														viewBox="0 0 24 24"
													>
														<path
															stroke-linecap="round"
															stroke-linejoin="round"
															d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607zM10.5 7.5v6m3-3h-6"
														/>
													</svg>
												</button>
											</div>
										</div>
									</div>
								</div>

								<!-- Catatan Penolakan -->
								<div class="flex flex-1 flex-col">
									<label
										class="block text-[12.5px] font-semibold text-[#183669] sm:text-[13px]"
									>
										Catatan Penolakan Sebelumnya
									</label>

									<p
										class="mb-1.5 mt-0.5 font-inter text-[10.5px] text-[#7188a3] sm:text-[11px]"
									>
										Berikut catatan penolakan jika submisi
										ini pernah ditolak
									</p>

									<div
										class="min-h-[90px] flex-1 select-text rounded-[10px] border p-3.5 font-inter text-[13px] leading-relaxed sm:text-[14px]"
										:class="
											String(data?.status).toLowerCase() ===
												'ditolak' &&
											(data?.alasan_tolak ||
												data?.catatan_penolakan)
												? 'border-red-200 bg-red-50/70 text-red-700'
												: 'border-[#d6e0ee] bg-[#f8fafc] italic text-[#7188a3]'
										"
									>
										{{
											String(
												data?.status,
											).toLowerCase() === 'ditolak' &&
											(data?.alasan_tolak ||
												data?.catatan_penolakan)
												? data.alasan_tolak ||
													data.catatan_penolakan
												: '- Tidak ada catatan penolakan sebelumnya -'
										}}
									</div>
								</div>
							</div>
						</div>

						<!-- Tombol Aksi -->
						<div
							class="mt-6 flex flex-row items-center justify-center gap-3 border-t border-slate-100 pt-3 sm:mt-8 sm:justify-end sm:gap-4 sm:pt-4"
						>
							<button
								type="button"
								class="h-[42px] min-w-[100px] cursor-pointer select-none rounded-[10px] border border-[#d6e0ee] bg-white px-5 font-poppins text-[13px] font-bold text-[#183669] outline-none transition hover:border-[#183669] hover:bg-slate-50 active:scale-98 sm:h-[44px] sm:min-w-[120px] sm:px-6 sm:text-[14px]"
								style="outline: none !important; box-shadow: none !important;"
								@click="handleClose"
							>
								Kembali
							</button>

							<button
								type="button"
								class="h-[42px] min-w-[100px] cursor-pointer select-none whitespace-nowrap rounded-[10px] bg-[#ef4444] px-5 font-poppins text-[13px] font-bold text-white shadow-sm outline-none transition hover:bg-red-600 active:scale-98 sm:h-[44px] sm:min-w-[120px] sm:px-6 sm:text-[14px]"
								style="outline: none !important; box-shadow: none !important;"
								@click="$emit('reject', data)"
							>
								Tolak
							</button>

							<button
								type="button"
								class="h-[42px] min-w-[100px] cursor-pointer select-none whitespace-nowrap rounded-[10px] bg-[#10b981] px-5 font-poppins text-[13px] font-bold text-white shadow-sm outline-none transition hover:bg-[#059669] active:scale-98 sm:h-[44px] sm:min-w-[120px] sm:px-6 sm:text-[14px]"
								style="outline: none !important; box-shadow: none !important;"
								@click="$emit('approve', data)"
							>
								Setujui
							</button>
						</div>
					</div>
				</Transition>
			</div>
		</Transition>
	</Teleport>

	<ImagePreviewModal
		:show="showImageModal"
		:images="selectedImage"
		label="Bukti"
		@close="showImageModal = false"
	/>
</template>