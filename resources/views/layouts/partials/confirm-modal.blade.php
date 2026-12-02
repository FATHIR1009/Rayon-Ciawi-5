<dialog id="confirm-dialog" aria-labelledby="confirm-dialog-title"
        class="m-auto w-[min(92vw,420px)] rounded-2xl border-0 bg-transparent p-0 backdrop:bg-[#1E2B49]/60 backdrop:backdrop-blur-sm">
    <div class="rounded-2xl border border-[#E2E8F0] bg-white p-6 shadow-2xl">
        <h2 id="confirm-dialog-title" class="text-[16px] font-extrabold tracking-tight text-[#1E2B49]"></h2>
        <p id="confirm-dialog-message" class="mt-1.5 text-[12px] leading-relaxed text-[#6B7C96]"></p>
        <div id="confirm-dialog-details" class="mt-4 hidden divide-y divide-[#E2E8F0] rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] px-4 py-2 text-[12px]"></div>

        <div class="mt-6 flex justify-end gap-2">
            <button type="button" id="confirm-dialog-cancel"
                    class="rounded-lg border border-[#E2E8F0] px-4 py-2 text-[12px] font-bold text-[#304970] transition hover:bg-[#F1F4F8]">
                Batal
            </button>
            <button type="button" id="confirm-dialog-confirm"
                    class="rounded-lg px-4 py-2 text-[12px] font-bold text-white transition">
                Ya, Lanjutkan
            </button>
        </div>
    </div>
</dialog>

<script>
    (() => {
        const dialog = document.getElementById('confirm-dialog');

        if (!dialog) {
            return;
        }

        const titleElement = document.getElementById('confirm-dialog-title');
        const messageElement = document.getElementById('confirm-dialog-message');
        const detailsElement = document.getElementById('confirm-dialog-details');
        const cancelButton = document.getElementById('confirm-dialog-cancel');
        const confirmButton = document.getElementById('confirm-dialog-confirm');

        const tones = {
            orange: 'bg-[#E8863A] hover:bg-[#d9772e]',
            green: 'bg-[#10B981] hover:bg-[#0ea472]',
            red: 'bg-[#EF4444] hover:bg-[#dc2626]',
            navy: 'bg-[#304970] hover:bg-[#1E2B49]',
        };

        let resolver = null;

        window.confirmAction = (options = {}) => new Promise((resolve) => {
            if (dialog.open) {
                dialog.close('cancel');
            }

            titleElement.textContent = options.title || 'Konfirmasi';
            messageElement.textContent = options.message || '';
            messageElement.classList.toggle('hidden', !options.message);

            const details = options.details || [];
            detailsElement.innerHTML = '';
            detailsElement.classList.toggle('hidden', details.length === 0);

            details.forEach((detail) => {
                const row = document.createElement('div');
                row.className = 'flex items-center justify-between gap-3 py-2';

                const label = document.createElement('span');
                label.className = 'text-[#6B7C96]';
                label.textContent = detail.label;

                const value = document.createElement('span');
                value.className = 'text-right font-semibold text-[#1E2B49]';
                value.textContent = detail.value;

                row.append(label, value);
                detailsElement.append(row);
            });

            confirmButton.textContent = options.confirmLabel || 'Ya, Lanjutkan';
            confirmButton.className = 'rounded-lg px-4 py-2 text-[12px] font-bold text-white transition '
                + (tones[options.tone] || tones.orange);

            resolver = resolve;
            dialog.returnValue = '';
            dialog.showModal();
        });

        dialog.addEventListener('close', () => {
            if (!resolver) {
                return;
            }

            const resolve = resolver;
            resolver = null;
            resolve(dialog.returnValue === 'confirm');
        });

        cancelButton.addEventListener('click', () => dialog.close('cancel'));
        confirmButton.addEventListener('click', () => dialog.close('confirm'));
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close('cancel');
            }
        });
    })();
</script>
