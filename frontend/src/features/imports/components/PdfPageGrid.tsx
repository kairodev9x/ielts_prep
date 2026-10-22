import { PdfPageThumbnail, type PageRole } from '@/features/imports/components/PdfPageThumbnail'
import { type PdfPreview } from '@/features/imports/pdf/pdfPreview'
import { type PageRange } from '@/types/api/imports'

interface PdfPageGridProps {
  preview: PdfPreview
  questionPages: PageRange | null
  answerPages: PageRange | null
  anchor: number | null
  onPageClick: (pageNumber: number) => void
}

function contains(range: PageRange | null, page: number): boolean {
  return range !== null && page >= range.from && page <= range.to
}

/** Every page of the PDF as a clickable thumbnail (SPEC US-10 AC2). */
export function PdfPageGrid({
  preview,
  questionPages,
  answerPages,
  anchor,
  onPageClick,
}: PdfPageGridProps) {
  const pages = Array.from({ length: preview.pageCount }, (_, index) => index + 1)

  function roleOf(page: number): PageRole {
    if (contains(questionPages, page)) return 'question'
    if (contains(answerPages, page)) return 'answer'
    return null
  }

  return (
    <ul
      aria-label="Các trang của file PDF"
      className="grid max-h-[36rem] grid-cols-3 gap-3 overflow-y-auto rounded-xl border border-slate-200 bg-slate-100 p-3 sm:grid-cols-4"
    >
      {pages.map((page) => (
        <li key={page}>
          <PdfPageThumbnail
            preview={preview}
            pageNumber={page}
            role={roleOf(page)}
            isAnchor={anchor === page}
            onClick={onPageClick}
          />
        </li>
      ))}
    </ul>
  )
}
