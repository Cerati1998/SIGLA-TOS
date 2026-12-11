import Swal from 'sweetalert2';

/**
 * Ask for confirmation with SweetAlert2 and run the callback when it is accepted. The confirm button says
 * «Sí, continuar» unless another text is given, such as «Sí, eliminar».
 */
window.confirmAction = (title, text, onConfirm, confirmButtonText = 'Sí, continuar') =>
    Swal.fire({
        titleText: title,
        text,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText,
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
        buttonsStyling: false,
        customClass: {
            popup: 'rounded-card! bg-badge-warning!',
            title: 'font-heading! font-normal! text-h3! text-ink!',
            htmlContainer: 'text-base! text-ink-muted!',
            actions: 'gap-3',
            confirmButton: 'h-10.25 cursor-pointer rounded-control bg-brand px-4 text-base text-white max-md:h-11',
            cancelButton: 'h-10.25 cursor-pointer rounded-control border border-line bg-white px-4 text-base text-ink max-md:h-11',
        },
    }).then((result) => {
        if (result.isConfirmed) {
            onConfirm();
        }
    });
