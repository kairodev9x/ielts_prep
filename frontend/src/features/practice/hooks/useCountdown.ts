import { useEffect, useRef, useState } from 'react'
import { reminderCrossed, secondsLeft } from '@/features/practice/countdown'

/**
 * Seconds left until the server's deadline, recomputed from the deadline every second
 * (never counted down on its own, so a reload or a sleeping tab cannot drift).
 */
export function useCountdown(
  deadline: string | null,
  { onReminder, onExpire }: { onReminder: (seconds: number) => void; onExpire: () => void },
) {
  const [left, setLeft] = useState(() =>
    deadline === null ? null : secondsLeft(deadline, Date.now()),
  )
  const callbacks = useRef({ onReminder, onExpire })

  useEffect(() => {
    callbacks.current = { onReminder, onExpire }
  }, [onReminder, onExpire])

  useEffect(() => {
    if (deadline === null) return
    let previous = secondsLeft(deadline, Date.now())
    let expired = previous === 0
    if (expired) callbacks.current.onExpire()

    const timer = setInterval(() => {
      const next = secondsLeft(deadline, Date.now())
      setLeft(next)
      const reminder = reminderCrossed(previous, next)
      if (reminder !== null) callbacks.current.onReminder(reminder)
      if (next === 0 && !expired) {
        expired = true
        callbacks.current.onExpire()
      }
      previous = next
    }, 1000)

    return () => {
      clearInterval(timer)
    }
  }, [deadline])

  return left
}
