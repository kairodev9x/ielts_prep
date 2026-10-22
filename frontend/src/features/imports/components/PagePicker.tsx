import { PdfPageGrid } from '@/features/imports/components/PdfPageGrid'
import { type PdfPreview } from '@/features/imports/pdf/pdfPreview'
import { RadioGroup } from '@/shared/ui/RadioGroup'
import { type PageRange } from '@/types/api/imports'

export type PageTarget = 'question' | 'answer'

interface PagePickerProps {
  preview: PdfPreview
  target: PageTarget
  onTargetChange: (target: PageTarget) => void
  questionPages: PageRange | null
  answerPages: PageRange | null
  anchor: number | null
  onPageClick: (pageNumber: number) => void
}

const targetOptions = [
  { value: 'question', label: 'Trang đề' },
  { value: 'answer', label: 'Trang đáp án' },
] as const

/** SPEC US-10 AC2: pick the question and answer pages on the thumbnails. */
export function PagePicker({
  preview,
  target,
  onTargetChange,
  questionPages,
  answerPages,
  anchor,
  onPageClick,
}: PagePickerProps) {
  return (
    <div className="flex flex-col gap-3">
      <RadioGroup
        legend="Bấm vào trang để chọn"
        options={targetOptions}
        value={target}
        onChange={onTargetChange}
      />
      <p className="text-sm text-slate-500">
        Bấm trang đầu rồi bấm trang cuối của khoảng cần chọn. File có {preview.pageCount} trang.
      </p>
      <PdfPageGrid
        preview={preview}
        questionPages={questionPages}
        answerPages={answerPages}
        anchor={anchor}
        onPageClick={onPageClick}
      />
    </div>
  )
}
