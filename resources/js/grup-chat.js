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
            window.setInterval(() => {
                if (!document.hidden) {
                    this.poll();
                }
            }, 4000);
        },

        pilihGrup(grupId) {
            window.location.href = `${this.routes.index}?grup=${grupId}`;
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
                this.lampiranFile = null;
                this.$refs.lampiranInput.value = '';
            } catch (error) {
                this.sendingError = 'Pesan gagal dikirim karena koneksi bermasalah.';
                console.error('Kirim pesan gagal.', error);
            } finally {
                this.sending = false;
            }
        },

        onLampiranChange(event) {
            this.lampiranFile = event.target instanceof HTMLInputElement ? event.target.files?.[0] ?? null : null;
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
