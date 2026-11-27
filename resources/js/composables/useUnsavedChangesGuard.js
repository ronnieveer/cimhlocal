/**
 * useUnsavedChangesGuard
 *
 * Reusable confirmation prompt for closing a dirty form/dialog.
 * Returns true when the user confirms leaving; false otherwise.
 */
import Swal from 'sweetalert2'

export const useUnsavedChangesGuard = () => {
  const confirmLeave = async ({
    title = 'Unsaved changes',
    text = 'You have unsaved changes. Leave without saving?',
    confirmText = 'Leave',
    cancelText = 'Stay',
    confirmColor = '#FF4C51',
    cancelColor = '#28C76F',
  } = {}) => {
    const { isConfirmed } = await Swal.fire({
      zIndex: 100000,
      icon: 'warning',
      title,
      text,
      showCancelButton: true,
      confirmButtonText: confirmText,
      cancelButtonText: cancelText,
      confirmButtonColor: confirmColor,
      cancelButtonColor: cancelColor,
    })

    return Boolean(isConfirmed)
  }

  return { confirmLeave }
}