import { useEffect, useState } from 'react'

const SAVE_DELAY_MS = 500

function read<T>(key: string, fallback: T, isValid: (value: unknown) => value is T): T {
  try {
    const stored = window.localStorage.getItem(key)
    if (stored === null) return fallback
    const parsed: unknown = JSON.parse(stored)
    return isValid(parsed) ? parsed : fallback
  } catch {
    // Private mode, blocked storage or a broken value: start empty.
    return fallback
  }
}

/**
 * A draft kept in this browser so a reload does not lose it (SPEC US-40 AC3). Storage
 * can be unavailable; the form then simply works without it.
 */
export function useLocalDraft<T>(
  key: string,
  fallback: T,
  isValid: (value: unknown) => value is T,
) {
  const [draft, setDraft] = useState<T>(() => read(key, fallback, isValid))

  useEffect(() => {
    const timer = setTimeout(() => {
      try {
        window.localStorage.setItem(key, JSON.stringify(draft))
      } catch {
        // Not saved: nothing to do but keep the draft in memory.
      }
    }, SAVE_DELAY_MS)
    return () => {
      clearTimeout(timer)
    }
  }, [key, draft])

  function clear() {
    try {
      window.localStorage.removeItem(key)
    } catch {
      // Already unavailable.
    }
  }

  return { draft, setDraft, clear }
}
