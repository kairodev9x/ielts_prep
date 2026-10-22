import { useEffect, useRef, useState } from 'react'
import { type PdfPreview } from '@/features/imports/pdf/pdfPreview'
import { cx } from '@/shared/lib/cx'

export type PageRole = 'question' | 'answer' | null

interface PdfPageThumbnailProps {
  preview: PdfPreview
  pageNumber: number
  role: PageRole
  /** First page of a range waiting for its second click. */
  isAnchor: boolean
  onClick: (pageNumber: number) => void
}

const THUMBNAIL_WIDTH = 120

const roleLabels: Record<Exclude<PageRole, null>, string> = {
  question: 'trang đề',
  answer: 'trang đáp án',
}

/** One page of the PDF; drawn only once it scrolls into view, since a book has 150+ pages. */
export function PdfPageThumbnail({
  preview,
  pageNumber,
  role,
  isAnchor,
  onClick,
}: PdfPageThumbnailProps) {
  const canvasRef = useRef<HTMLCanvasElement>(null)
  const [isVisible, setIsVisible] = useState(typeof IntersectionObserver === 'undefined')

  useEffect(() => {
    const canvas = canvasRef.current
    if (isVisible || canvas === null) return

    const observer = new IntersectionObserver(
      (entries) => {
        if (entries.some((entry) => entry.isIntersecting)) {
          setIsVisible(true)
        }
      },
      { rootMargin: '200px' },
    )
    observer.observe(canvas)
    return () => {
      observer.disconnect()
    }
  }, [isVisible])

  useEffect(() => {
    const canvas = canvasRef.current
    if (!isVisible || canvas === null) return

    const render = preview.renderPage(pageNumber, canvas, THUMBNAIL_WIDTH)
    // A cancelled or failed thumbnail just stays blank; the page can still be picked.
    render.done.catch(() => undefined)
    return () => {
      render.cancel()
    }
  }, [isVisible, preview, pageNumber])

  const label = [`Trang ${String(pageNumber)}`, role !== null && roleLabels[role]]
    .filter(Boolean)
    .join(', ')

  return (
    <button
      type="button"
      aria-label={label}
      aria-pressed={role !== null}
      onClick={() => {
        onClick(pageNumber)
      }}
      className={cx(
        'group flex flex-col items-center gap-1 rounded-lg p-1.5 text-xs font-medium transition-colors',
        role === 'question' && 'bg-brand-50 text-brand-800 ring-2 ring-brand-600',
        role === 'answer' && 'bg-success-50 text-success-800 ring-2 ring-success-700',
        role === null && 'text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50',
        isAnchor && 'ring-4',
      )}
    >
      <canvas
        ref={canvasRef}
        aria-hidden="true"
        className="aspect-[1/1.414] w-full rounded bg-white shadow-sm"
      />
      <span>{pageNumber}</span>
    </button>
  )
}
