document.addEventListener('DOMContentLoaded', () => {
    const dialog = document.getElementById('vote-confirmation');
    const selectedCandidate = document.getElementById('selected-candidate');
    const confirmButton = document.querySelector('[data-dialog-confirm]');
    const cancelButton = document.querySelector('[data-dialog-cancel]');
    let selectedForm = null;
    let confirmedForm = null;

    if (!(dialog instanceof HTMLDialogElement) || !selectedCandidate || !confirmButton || !cancelButton) {
        return;
    }

    document.querySelectorAll('.vote-form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form === confirmedForm) {
                confirmedForm = null;
                return;
            }

            event.preventDefault();
            selectedForm = form;
            selectedCandidate.textContent = form.dataset.candidateName || 'kandidat pilihan Anda';
            dialog.showModal();
        });
    });

    confirmButton.addEventListener('click', () => {
        const form = selectedForm;
        selectedForm = null;
        confirmedForm = form;
        dialog.close();
        form?.requestSubmit();
    });

    cancelButton.addEventListener('click', () => {
        selectedForm = null;
        dialog.close();
    });

    dialog.addEventListener('close', () => {
        selectedForm = null;
    });
});
