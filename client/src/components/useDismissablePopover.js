import { useCallback, useEffect, useRef, useState } from 'react'

export function useDismissablePopover() {
  const [isOpen, setIsOpen] = useState(false)
  const triggerRef = useRef(null)
  const panelRef = useRef(null)
  const close = useCallback(() => setIsOpen(false), [])

  useEffect(() => {
    if (!isOpen) return undefined

    const dismissOutside = (event) => {
      if (triggerRef.current?.contains(event.target) || panelRef.current?.contains(event.target)) return
      close()
    }
    const dismissOnEscape = (event) => {
      if (event.key !== 'Escape') return
      close()
      triggerRef.current?.focus()
    }

    document.addEventListener('pointerdown', dismissOutside)
    document.addEventListener('keydown', dismissOnEscape)
    return () => {
      document.removeEventListener('pointerdown', dismissOutside)
      document.removeEventListener('keydown', dismissOnEscape)
    }
  }, [close, isOpen])

  return {
    close,
    isOpen,
    panelRef,
    setIsOpen,
    toggle: () => setIsOpen((open) => !open),
    triggerRef,
  }
}
