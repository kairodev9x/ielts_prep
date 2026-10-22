import { useCallback, useEffect, useRef, useState } from 'react'
import { openPdfPreview, type PdfPreview } from '@/features/imports/pdf/pdfPreview'

export type PdfPreviewState =
  | { status: 'idle' }
  | { status: 'loading' }
  | { status: 'ready'; preview: PdfPreview }
  | { status: 'error'; error: unknown }

/**
 * Opens the chosen file with pdf.js. Choosing another file (or leaving the page)
 * releases the previous document; a slower, older load never replaces a newer one.
 */
export function usePdfPreview() {
  const [state, setState] = useState<PdfPreviewState>({ status: 'idle' })
  const latestRequest = useRef(0)

  const open = useCallback((file: File) => {
    const request = ++latestRequest.current
    setState({ status: 'loading' })

    openPdfPreview(file).then(
      (preview) => {
        if (request === latestRequest.current) {
          setState({ status: 'ready', preview })
        } else {
          preview.destroy()
        }
      },
      (error: unknown) => {
        if (request === latestRequest.current) {
          setState({ status: 'error', error })
        }
      },
    )
  }, [])

  const clear = useCallback(() => {
    latestRequest.current++
    setState({ status: 'idle' })
  }, [])

  const preview = state.status === 'ready' ? state.preview : null
  useEffect(
    () => () => {
      preview?.destroy()
    },
    [preview],
  )

  return { state, open, clear }
}
