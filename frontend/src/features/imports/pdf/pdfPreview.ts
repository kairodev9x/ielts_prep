import type { PDFDocumentProxy, RenderTask } from 'pdfjs-dist'

/**
 * A PDF opened in the browser to show page thumbnails (SPEC US-10 AC2).
 * pdf.js is loaded on first use, so it stays out of the main bundle.
 */
export interface PdfPreview {
  readonly pageCount: number
  /** Draw a page into the canvas at the given CSS width. */
  renderPage(pageNumber: number, canvas: HTMLCanvasElement, width: number): PageRender
  destroy(): void
}

export interface PageRender {
  readonly done: Promise<void>
  cancel(): void
}

/** The file is not a PDF pdf.js can read (corrupt, encrypted, wrong type). */
export class UnreadablePdfError extends Error {
  constructor(options?: ErrorOptions) {
    super('The file could not be read as a PDF.', options)
    this.name = 'UnreadablePdfError'
  }
}

export async function openPdfPreview(file: File): Promise<PdfPreview> {
  const [pdfjs, { default: workerUrl }] = await Promise.all([
    import('pdfjs-dist'),
    import('pdfjs-dist/build/pdf.worker.min.mjs?url'),
  ])
  pdfjs.GlobalWorkerOptions.workerSrc = workerUrl

  const loadingTask = pdfjs.getDocument({ data: new Uint8Array(await file.arrayBuffer()) })
  let document: PDFDocumentProxy
  try {
    document = await loadingTask.promise
  } catch (error) {
    void loadingTask.destroy()
    throw new UnreadablePdfError({ cause: error })
  }

  return {
    pageCount: document.numPages,
    renderPage(pageNumber, canvas, width) {
      let task: RenderTask | null = null
      let cancelled = false

      const done = document.getPage(pageNumber).then(async (page) => {
        if (cancelled) return
        const unscaled = page.getViewport({ scale: 1 })
        const ratio = window.devicePixelRatio || 1
        const viewport = page.getViewport({ scale: (width / unscaled.width) * ratio })
        canvas.width = Math.floor(viewport.width)
        canvas.height = Math.floor(viewport.height)
        task = page.render({ canvas, viewport })
        await task.promise
      })

      return {
        done,
        cancel() {
          cancelled = true
          task?.cancel()
        },
      }
    },
    destroy() {
      void loadingTask.destroy()
    },
  }
}
