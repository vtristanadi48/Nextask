export default function grupChat(config) {
    return {
        grups: config.initialGrups ?? [],
        selectedId: config.selectedId ?? null,
        selectedTipe: config.selectedTipe ?? null,
        currentUserId: config.currentUserId,
        routes: config.routes,
        tugasCard: config.tugasCard ?? null,

        pesans: config.initialPesans ?? [],
        lastPesanId: config.initialLastId ?? 0,
        checklists: config.initialChecklists ?? [],

        draft: '',
        lampiranFile: null,
        sending: false,
        sendingError: '',
        checklistOpen: false,
        checklistMembers: config.checklistMembers ?? [],
        newChecklistTitle: '',
        newChecklistAssignee: '',

        tabFilter: 'semua',
        searchQuery: '',
        chatError: '',
        removingGrupId: null,
        previewImageUrl: null,
        lampiranPreviewUrl: null,
        pollTimer: null,

        get filteredGrups() {
            return this.grups.filter((g) => {
                const matchTab =
                    this.tabFilter === 'semua' ||
                    g.tipe === this.tabFilter;
                const q = this.searchQuery.trim().toLowerCase();
                const matchSearch =
                    q === '' ||
                    g.displayName.toLowerCase().includes(q) ||
                    (g.meta ?? '').toLowerCase().includes(q);
                return matchTab && matchSearch;
            });
        },

        scrollToBottom() {
            this.$nextTick(() => {
                const container = this.$refs.pesanContainer;
                if (container) {
                    container.scrollTop = container.scrollHeight;
                }
            });
        },

        init() {
            this.scrollToBottom();
            this.pollTimer = window.setInterval(() => {
                if (!document.hidden) {
                    this.poll();
                }
            }, 4000);
        },

        destroy() {
            window.clearInterval(this.pollTimer);
            if (this.lampiranPreviewUrl) {
                URL.revokeObjectURL(this.lampiranPreviewUrl);
            }
        },

        initials(name) {
            return (name ?? '')
                .trim()
                .split(/\s+/)
                .slice(0, 2)
                .map((part) => part.charAt(0))
                .join('')
                .toUpperCase();
        },

        pilihGrup(grupId) {
            window.location.href = `${this.routes.index}?grup=${grupId}`;
        },

        async hapusGrup(grup) {
            if (this.removingGrupId || !window.confirm(`Hapus obrolan "${grup.displayName}" dari daftar Anda?`)) {
                return;
            }

            this.removingGrupId = grup.id;
            this.chatError = '';

            try {
                const response = await fetch(
                    grup.hideUrl ?? this.routes.hideGrup.replace(':id', grup.id),
                    {
                        method: 'DELETE',
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                        },
                        credentials: 'same-origin',
                    },
                );
                const result = await response.json().catch(() => null);

                if (!response.ok || result?.deleted !== true) {
                    throw new Error(result?.message ?? 'Obrolan gagal dihapus dari daftar.');
                }

                this.grups = this.grups.filter((item) => item.id !== grup.id);

                if (Number(this.selectedId) === Number(grup.id)) {
                    this.selectedId = null;
                    this.selectedTipe = null;
                    this.pesans = [];
                    this.lastPesanId = 0;
                    this.checklists = [];
                    this.draft = '';
                    this.hapusLampiran();
                    window.history.replaceState({}, '', this.routes.index);
                }
            } catch (error) {
                this.chatError = error instanceof Error ? error.message : 'Obrolan gagal dihapus dari daftar.';
                console.error('Hapus obrolan gagal.', error);
            } finally {
                this.removingGrupId = null;
            }
        },

        async poll() {
            if (!this.selectedId) {
                return;
            }

            try {
                const response = await fetch(`${this.routes.pesans}?after_id=${this.lastPesanId}`, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!response.ok) {
                    return;
                }

                const result = await response.json();
                const fresh = result.pesans ?? [];

                if (fresh.length > 0) {
                    const known = new Set(this.pesans.map((pesan) => pesan.id));
                    const additions = fresh.filter((pesan) => !known.has(pesan.id));

                    if (additions.length > 0) {
                        this.pesans = [...this.pesans, ...additions];
                        this.lastPesanId = Math.max(...additions.map((p) => p.id), this.lastPesanId);
                        this.scrollToBottom();
                    }
                }

                if (this.selectedTipe !== 'pribadi') {
                    this.checklists = result.checklists ?? this.checklists;
                }
            } catch (error) {
                console.error('Polling chat gagal.', error);
            }
        },

        async kirimPesan() {
            if (this.sending) {
                return;
            }

            const isi = this.draft.trim();

            if (!isi && !this.lampiranFile) {
                return;
            }

            this.sending = true;
            this.sendingError = '';

            const payload = new FormData();
            payload.append('pesan', isi);

            if (this.lampiranFile instanceof File) {
                payload.append('lampiran', this.lampiranFile);
            }

            try {
                const response = await fetch(this.routes.kirimPesan, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    },
                    body: payload,
                });

                const result = await response.json().catch(() => null);

                if (!response.ok) {
                    this.sendingError = result?.message ?? 'Pesan gagal dikirim. Coba lagi.';
                    return;
                }

                const pesan = result.pesan;

                if (pesan && !this.pesans.some((item) => item.id === pesan.id)) {
                    this.pesans = [...this.pesans, pesan];
                    this.lastPesanId = Math.max(this.lastPesanId, pesan.id);
                    this.scrollToBottom();
                }

                this.draft = '';
                this.hapusLampiran();
            } catch (error) {
                this.sendingError = 'Pesan gagal dikirim karena koneksi bermasalah.';
                console.error('Kirim pesan gagal.', error);
            } finally {
                this.sending = false;
            }
        },

        onLampiranChange(event) {
            const file = event.target instanceof HTMLInputElement ? event.target.files?.[0] ?? null : null;
            this.setLampiran(file);
        },

        onPaste(event) {
            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            const imageItem = Array.from(event.clipboardData?.items ?? [])
                .find((item) => item.kind === 'file' && allowedTypes.includes(item.type));
            const file = imageItem?.getAsFile();

            if (!file) {
                return;
            }

            event.preventDefault();
            const extension = file.type.split('/')[1] === 'jpeg' ? 'jpg' : file.type.split('/')[1];
            const clipboardFile = file.name
                ? file
                : new File([file], `clipboard-${Date.now()}.${extension}`, { type: file.type });

            this.setLampiran(clipboardFile);
        },

        setLampiran(file) {
            if (this.lampiranPreviewUrl) {
                URL.revokeObjectURL(this.lampiranPreviewUrl);
            }

            this.lampiranFile = file;
            this.lampiranPreviewUrl = file?.type.startsWith('image/')
                ? URL.createObjectURL(file)
                : null;
        },

        hapusLampiran() {
            if (this.lampiranPreviewUrl) {
                URL.revokeObjectURL(this.lampiranPreviewUrl);
            }

            this.lampiranFile = null;
            this.lampiranPreviewUrl = null;

            if (this.$refs.lampiranInput) {
                this.$refs.lampiranInput.value = '';
            }
        },

        bukaPreview(url) {
            this.previewImageUrl = url;
        },

        tutupPreview() {
            this.previewImageUrl = null;
        },

        onEnterKey(event) {
            if (event.shiftKey) {
                return;
            }
            event.preventDefault();
            this.kirimPesan();
        },

        progress() {
            const total = this.checklists.length;

            if (total === 0) {
                return { selesai: 0, total: 0, persen: 0 };
            }

            const selesai = this.checklists.filter((item) => item.is_selesai).length;

            return {
                selesai,
                total,
                persen: Math.round((selesai / total) * 100),
            };
        },

        async toggleChecklist(item) {
            try {
                const response = await fetch(item.toggleUrl ?? `${this.routes.checklistToggle.replace(':id', item.id)}`, {
                    method: 'PATCH',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    },
                });

                if (!response.ok) {
                    return;
                }

                const result = await response.json();
                this.checklists = result.checklists ?? this.checklists;
            } catch (error) {
                console.error('Toggle checklist gagal.', error);
            }
        },

        async hapusChecklist(item) {
            try {
                const response = await fetch(item.deleteUrl ?? `${this.routes.checklistDelete.replace(':id', item.id)}`, {
                    method: 'DELETE',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    },
                });

                if (!response.ok) {
                    return;
                }

                this.checklists = this.checklists.filter((entry) => entry.id !== item.id);
            } catch (error) {
                console.error('Hapus checklist gagal.', error);
            }
        },

        async tambahChecklist() {
            const judul = this.newChecklistTitle.trim();

            if (!judul) {
                return;
            }

            const payload = new FormData();
            payload.append('judul_item', judul);

            if (this.newChecklistAssignee) {
                payload.append('ditugaskan_ke', this.newChecklistAssignee);
            }

            try {
                const response = await fetch(this.routes.checklistStore, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    },
                    body: payload,
                });

                if (!response.ok) {
                    return;
                }

                this.newChecklistTitle = '';
                this.newChecklistAssignee = '';

                await this.poll();
            } catch (error) {
                console.error('Tambah checklist gagal.', error);
            }
        },

        roleLabelClass(roleName) {
            if (roleName === 'admin') return 'badge-role-admin';
            if (roleName === 'guru') return 'badge-role-guru';
            return 'badge-role-siswa';
        },

        roleLabelText(roleName) {
            if (roleName === 'admin') return 'Admin';
            if (roleName === 'guru') return 'Guru';
            if (roleName === 'siswa') return 'Siswa';
            return roleName ?? '';
        },
    };
}
