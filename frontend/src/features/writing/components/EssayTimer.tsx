import { useState } from 'react'
import { WRITING_MINUTES } from '@/features/writing/essay'
import { useCountdown } from '@/shared/hooks/useCountdown'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'
import { CountdownClock } from '@/shared/ui/CountdownClock'

/** Mounted when the timer starts, so the clock shows from the first moment. */
function RunningTimer({ deadline, onStop }: { deadline: string; onStop: () => void }) {
  const [timeUp, setTimeUp] = useState(false)
  const left = useCountdown(deadline, {
    onReminder: () => undefined,
    onExpire: () => {
      setTimeUp(true)
    },
  })

  return (
    <div className="flex flex-wrap items-center gap-3">
      {left !== null && <CountdownClock seconds={left} />}
      <Button variant="ghost" size="sm" onClick={onStop}>
        Tắt đồng hồ
      </Button>
      {timeUp && (
        <Alert variant="info">
          Hết {WRITING_MINUTES} phút. Bạn vẫn có thể viết tiếp và nộp bài.
        </Alert>
      )}
    </div>
  )
}

/** SPEC US-40 AC2: an optional 40-minute timer. It only shows the time; it never submits. */
export function EssayTimer() {
  const [deadline, setDeadline] = useState<string | null>(null)

  if (deadline === null) {
    return (
      <Button
        variant="secondary"
        size="sm"
        onClick={() => {
          setDeadline(new Date(Date.now() + WRITING_MINUTES * 60_000).toISOString())
        }}
      >
        Bật đồng hồ {WRITING_MINUTES} phút
      </Button>
    )
  }

  return (
    <RunningTimer
      deadline={deadline}
      onStop={() => {
        setDeadline(null)
      }}
    />
  )
}
