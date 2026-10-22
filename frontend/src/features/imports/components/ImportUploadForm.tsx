import { type SubmitEvent, useId, useRef, useState } from 'react'
import { useNavigate } from 'react-router'
import { useStartImport } from '@/features/imports/api/queries'
import { PagePicker, type PageTarget } from '@/features/imports/components/PagePicker'
import { PageRangeFields } from '@/features/imports/components/PageRangeFields'
import { PdfFileField } from '@/features/imports/components/PdfFileField'
import { SelectedPagesSummary } from '@/features/imports/components/SelectedPagesSummary'
import { UnreadablePdfError } from '@/features/imports/pdf/pdfPreview'
import { usePdfPreview } from '@/features/imports/pdf/usePdfPreview'
import {
  clickPage,
  INITIAL_UPLOAD_VALUES,
  MAX_SELECTED_PAGES,
  readRange,
  selectedPageCount,
  suggestTitle,
  type UploadValues,
  validatePdfFile,
  validateUpload,
} from '@/features/imports/uploadForm'
import { describeError, readDomainError, ValidationError } from '@/shared/api/errors'
import { firstInvalidField, hasErrors, useFormState } from '@/shared/hooks/useFormState'
import { Alert } from '@/shared/ui/Alert'
import { Button } from '@/shared/ui/Button'
import { RadioGroup } from '@/shared/ui/RadioGroup'
import { Spinner } from '@/shared/ui/Spinner'
import { TextField } from '@/shared/ui/TextField'
import { type Module } from '@/types/api/imports'

const FIELD_ORDER = [
  'title',
  'questionFrom',
  'questionTo',
  'answerFrom',
  'answerTo',
] as const satisfies readonly (keyof UploadValues)[]

const moduleOptions = [
  { value: 'academic', label: 'Academic' },
  { value: 'general_training', label: 'General Training' },
] as const satisfies readonly { value: Module; label: string }[]

/** Server field names (StartImportRequest) → form fields. */
const SERVER_FIELDS: Record<string, keyof UploadValues> = {
  title: 'title',
  module: 'module',
  'questionPages.from': 'questionFrom',
  'questionPages.to': 'questionTo',
  'answerPages.from': 'answerFrom',
  'answerPages.to': 'answerTo',
}

function previewErrorMessage(error: unknown): string {
  return error instanceof UnreadablePdfError
    ? 'Không đọc được file PDF này (file hỏng hoặc có mật khẩu).'
    : 'Không mở được file để xem trước. Vui lòng thử lại.'
}

function uploadErrorMessage(error: unknown): string {
  const domainError = readDomainError(error)
  if (domainError?.code === 'invalid_import') {
    const pageCount = domainError.details['pageCount']
    return typeof pageCount === 'number'
      ? `Khoảng trang nằm ngoài file: file chỉ có ${String(pageCount)} trang.`
      : 'File hoặc khoảng trang không hợp lệ. Kiểm tra lại rồi gửi lại.'
  }
  return error instanceof ValidationError
    ? 'Một số thông tin chưa hợp lệ. Kiểm tra lại các ô được đánh dấu.'
    : describeError(error)
}

/** S-10: choose the PDF, the pages and the details, then queue the extraction. */
export function ImportUploadForm() {
  const navigate = useNavigate()
  const startImport = useStartImport()
  const pdf = usePdfPreview()
  const { values, setField, errors, setErrors } = useFormState<UploadValues>(INITIAL_UPLOAD_VALUES)

  const [file, setFile] = useState<File | null>(null)
  const [fileError, setFileError] = useState<string | undefined>(undefined)
  const [formError, setFormError] = useState<string | null>(null)
  const [target, setTarget] = useState<PageTarget>('question')
  const [anchor, setAnchor] = useState<number | null>(null)
  const lastSuggestedTitle = useRef('')
  const summaryId = useId()

  const fileRef = useRef<HTMLInputElement>(null)
  const titleRef = useRef<HTMLInputElement>(null)
  const questionFromRef = useRef<HTMLInputElement>(null)
  const questionToRef = useRef<HTMLInputElement>(null)
  const answerFromRef = useRef<HTMLInputElement>(null)
  const answerToRef = useRef<HTMLInputElement>(null)

  const preview = pdf.state.status === 'ready' ? pdf.state.preview : null
  const selected = selectedPageCount(values)
  const overLimit = selected > MAX_SELECTED_PAGES

  function handleFileSelect(chosen: File) {
    setFormError(null)
    const error = validatePdfFile(chosen)
    if (error !== undefined) {
      setFile(null)
      setFileError(error)
      pdf.clear()
      return
    }

    setFile(chosen)
    setFileError(undefined)
    setAnchor(null)
    for (const field of ['questionFrom', 'questionTo', 'answerFrom', 'answerTo'] as const) {
      setField(field, '')
    }
    // Suggest a title unless the learner already typed their own (SPEC US-10 AC4).
    if (values.title === '' || values.title === lastSuggestedTitle.current) {
      lastSuggestedTitle.current = suggestTitle(chosen.name)
      setField('title', lastSuggestedTitle.current)
    }
    pdf.open(chosen)
  }

  function handlePageClick(page: number) {
    const next = clickPage(anchor, page)
    setAnchor(next.anchor)
    const [fromField, toField] =
      target === 'question'
        ? (['questionFrom', 'questionTo'] as const)
        : (['answerFrom', 'answerTo'] as const)
    setField(fromField, String(next.range.from))
    setField(toField, String(next.range.to))
  }

  function handleSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault()
    setFormError(null)

    if (file === null || preview === null) {
      setFileError(fileError ?? 'Chọn file PDF đề Reading.')
      fileRef.current?.focus()
      return
    }

    const validation = validateUpload(values, preview.pageCount)
    if (hasErrors(validation)) {
      setErrors(validation)
      const fieldRefs = {
        title: titleRef,
        questionFrom: questionFromRef,
        questionTo: questionToRef,
        answerFrom: answerFromRef,
        answerTo: answerToRef,
      }
      const field = firstInvalidField(FIELD_ORDER, validation)
      if (field !== undefined) fieldRefs[field].current?.focus()
      return
    }
    if (overLimit) return

    const questionPages = readRange(values.questionFrom, values.questionTo)
    if (questionPages === null) return

    startImport.mutate(
      {
        file,
        title: values.title.trim(),
        module: values.module,
        questionPages,
        answerPages: readRange(values.answerFrom, values.answerTo),
      },
      {
        onSuccess: () => {
          void navigate('/imports')
        },
        onError: (error) => {
          if (error instanceof ValidationError) {
            setFileError(error.firstError('file'))
            const serverErrors: Partial<Record<keyof UploadValues, string>> = {}
            for (const [serverField, formField] of Object.entries(SERVER_FIELDS)) {
              serverErrors[formField] = error.firstError(serverField)
            }
            setErrors(serverErrors)
          }
          setFormError(uploadErrorMessage(error))
        },
      },
    )
  }

  return (
    <form noValidate onSubmit={handleSubmit} className="grid gap-8 lg:grid-cols-[22rem_1fr]">
      <div className="flex flex-col gap-6">
        {formError !== null && <Alert variant="error">{formError}</Alert>}

        <PdfFileField ref={fileRef} file={file} error={fileError} onSelect={handleFileSelect} />

        {preview !== null && (
          <>
            <TextField
              ref={titleRef}
              label="Tên đề"
              required
              value={values.title}
              error={errors.title}
              onChange={(event) => {
                setField('title', event.target.value)
              }}
            />

            <RadioGroup
              legend="Module"
              options={moduleOptions}
              value={values.module}
              onChange={(module) => {
                setField('module', module)
              }}
            />

            <PageRangeFields
              legend="Trang đề"
              hint="Các trang có passage và câu hỏi."
              required
              pageCount={preview.pageCount}
              from={values.questionFrom}
              to={values.questionTo}
              fromError={errors.questionFrom}
              toError={errors.questionTo}
              fromRef={questionFromRef}
              toRef={questionToRef}
              onFromChange={(value) => {
                setField('questionFrom', value)
              }}
              onToChange={(value) => {
                setField('questionTo', value)
              }}
            />

            <PageRangeFields
              legend="Trang đáp án"
              hint="Không bắt buộc. Không có thì bạn điền đáp án khi review."
              pageCount={preview.pageCount}
              from={values.answerFrom}
              to={values.answerTo}
              fromError={errors.answerFrom}
              toError={errors.answerTo}
              fromRef={answerFromRef}
              toRef={answerToRef}
              onFromChange={(value) => {
                setField('answerFrom', value)
              }}
              onToChange={(value) => {
                setField('answerTo', value)
              }}
            />

            <SelectedPagesSummary id={summaryId} selected={selected} />

            <Button
              type="submit"
              size="lg"
              fullWidth
              disabled={overLimit}
              aria-describedby={summaryId}
              isLoading={startImport.isPending}
            >
              Tải lên và dựng đề
            </Button>
          </>
        )}
      </div>

      <div>
        {pdf.state.status === 'loading' && (
          <div className="flex justify-center py-12 text-brand-600">
            <Spinner size="lg" label="Đang mở file PDF…" />
          </div>
        )}
        {pdf.state.status === 'error' && (
          <Alert variant="error">{previewErrorMessage(pdf.state.error)}</Alert>
        )}
        {preview !== null && (
          <PagePicker
            preview={preview}
            target={target}
            onTargetChange={(next) => {
              setTarget(next)
              setAnchor(null)
            }}
            questionPages={readRange(values.questionFrom, values.questionTo)}
            answerPages={readRange(values.answerFrom, values.answerTo)}
            anchor={anchor}
            onPageClick={handlePageClick}
          />
        )}
      </div>
    </form>
  )
}
