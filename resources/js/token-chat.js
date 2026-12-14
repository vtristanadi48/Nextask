export default (config) => ({
    messages: config.messages,
    status: config.status,
    isAdmin: config.isAdmin,
    endpoint: config.endpoint,
    draft: '',
    isSending: false,
    isPolling: false,
    isClosed: false,
    errorMessage: '',
    selectedImage: null,
    pollTimer: null,

    init() {
        this.$nextTick(() => this.scrollToBottom(false));
        this.pollTimer = window.setInterval(() => {
            if (!document.hidden) {
                this.poll();
            }
        }, 4000);
    },

    destroy() {
        window.clearInterval(this.pollTimer);
    },

    get lastId() {
        return this.messages.reduce((lastId, message) => Math.max(lastId, Number(message.id)), 0);
    },

    isMine(message) {
        return this.isAdmin ? message.is_admin : !message.is_admin;
    },

    statusLabel() {
        if (this.isAdmin) {
            return this.status === 'dibalas' ? 'Dibalas' : 'Menunggu Balasan';
        }

        return this.status === 'dibalas' ? 'Dibalas Admin' : 'Menunggu Balasan Admin';
    },

    async poll() {
        if (this.isPolling || this.isClosed) {
            return;
        }

        this.isPolling = true;

        try {
            const response = await fetch(`${this.endpoint}?after_id=${this.lastId}`, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });
            const payload = await response.json();

            if (!response.ok) {
                throw new Error(payload.message || 'Gagal memuat percakapan.');
            }

            this.appendMessages(payload.messages);
            this.status = payload.status_token;
            this.errorMessage = '';

            if (this.status === 'selesai') {
                this.isClosed = true;
                window.clearInterval(this.pollTimer);
            }
        } catch (error) {
            this.errorMessage = error instanceof Error ? error.message : 'Gagal memuat percakapan.';
        } finally {
            this.isPolling = false;
        }
    },

    async send() {
        if (this.isSending || this.isClosed) {
            return;
        }

        this.isSending = true;
        this.errorMessage = '';

        try {
            const response = await fetch(this.endpoint, {
                method: 'POST',
                body: new FormData(this.$refs.form),
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });
            const payload = await response.json();

            if (!response.ok) {
                const validationErrors = Object.values(payload.errors || {}).flat();
                throw new Error(validationErrors.join(' ') || payload.message || 'Pesan gagal dikirim.');
            }

            this.appendMessages([payload.message]);
            this.status = payload.status_token;
            this.draft = '';
            this.$refs.form.querySelector('input[type="file"]').value = '';
        } catch (error) {
            this.errorMessage = error instanceof Error ? error.message : 'Pesan gagal dikirim.';
        } finally {
            this.isSending = false;
        }
    },

    appendMessages(messages) {
        let hasNewMessage = false;

        messages.forEach((message) => {
            if (!this.messages.some((existingMessage) => Number(existingMessage.id) === Number(message.id))) {
                this.messages.push(message);
                hasNewMessage = true;
            }
        });

        if (hasNewMessage) {
            this.$nextTick(() => this.scrollToBottom());
        }
    },

    scrollToBottom(smooth = true) {
        const messageList = this.$refs.messageList;

        if (messageList) {
            messageList.scrollTo({
                top: messageList.scrollHeight,
                behavior: smooth ? 'smooth' : 'auto',
            });
        }
    },

    handleEnter(event) {
        if (!event.shiftKey && !event.isComposing) {
            event.preventDefault();
            this.$refs.form.requestSubmit();
        }
    },

    openImage(url) {
        this.selectedImage = url;
    },

    closeImage() {
        this.selectedImage = null;
    },
});
