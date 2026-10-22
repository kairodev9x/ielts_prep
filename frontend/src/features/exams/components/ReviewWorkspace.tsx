import { useState } from 'react'
import { PublishPanel } from '@/features/exams/components/PublishPanel'
import { SectionPanel } from '@/features/exams/components/SectionPanel'
import { allQuestions, questionNeedsReview, sectionLabel } from '@/features/exams/draftReview'
import { Badge } from '@/shared/ui/Badge'
import { Tabs } from '@/shared/ui/Tabs'
import { type ExamVersion, type Section } from '@/types/api/exams'

function needsReviewCount(section: Section): number {
  return section.groups.flatMap((group) => group.questions).filter(questionNeedsReview).length
}

/** S-12: one exam version, a tab per passage. */
export function ReviewWorkspace({ version }: { version: ExamVersion }) {
  const [selected, setSelected] = useState(String(version.sections[0]?.id ?? ''))
  const [onlyNeedsReview, setOnlyNeedsReview] = useState(false)
  const readOnly = version.state === 'published'
  const flagged = allQuestions(version).filter(questionNeedsReview).length

  return (
    <div className="flex flex-col gap-6">
      <header className="flex flex-col gap-2">
        <div className="flex flex-wrap items-center gap-3">
          <h1 className="text-2xl font-semibold tracking-tight text-slate-900">{version.title}</h1>
          <Badge tone={readOnly ? 'success' : 'neutral'}>
            {readOnly ? 'Đã publish' : 'Bản nháp'} · phiên bản {version.number}
          </Badge>
        </div>
        <p className="text-sm text-slate-600">
          {version.module === 'academic' ? 'Academic' : 'General Training'} ·{' '}
          {allQuestions(version).length} câu
        </p>
      </header>

      <PublishPanel version={version} />

      {!readOnly && (
        <label className="flex items-center gap-2 self-start text-sm font-medium text-slate-700">
          <input
            type="checkbox"
            checked={onlyNeedsReview}
            onChange={(event) => {
              setOnlyNeedsReview(event.target.checked)
            }}
            className="size-4 accent-brand-600"
          />
          Chỉ hiện câu cần xem ({flagged})
        </label>
      )}

      {version.sections.length === 0 ? (
        <p className="text-sm text-slate-500">Bản nháp chưa có passage nào.</p>
      ) : (
        <Tabs
          label="Các passage"
          selected={selected}
          onSelect={setSelected}
          items={version.sections.map((section, index) => {
            const count = needsReviewCount(section)
            return {
              key: String(section.id),
              label: (
                <>
                  {sectionLabel(index)}
                  {count > 0 && (
                    <Badge tone="danger">
                      <span aria-hidden="true">{count}</span>
                      <span className="sr-only">{`, ${String(count)} câu cần xem`}</span>
                    </Badge>
                  )}
                </>
              ),
              panel: (
                <SectionPanel
                  versionId={version.id}
                  section={section}
                  readOnly={readOnly}
                  onlyNeedsReview={onlyNeedsReview}
                />
              ),
            }
          })}
        />
      )}
    </div>
  )
}
