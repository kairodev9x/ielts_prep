import { type AttemptSection } from '@/types/api/practice'

/** The passage text, scrolling on its own (SPEC US-30 AC1). Exam text stays in English. */
export function PassagePane({ section, label }: { section: AttemptSection; label: string }) {
  return (
    <article lang="en" aria-label={`${label}: bài đọc`} className="flex flex-col gap-3">
      <p className="text-xs font-semibold tracking-wide text-slate-500 uppercase">{label}</p>
      {section.title !== null && (
        <h2 className="text-xl font-semibold text-slate-900">{section.title}</h2>
      )}
      <div className="font-serif text-[1.02rem] leading-relaxed whitespace-pre-line text-slate-800">
        {section.passage ?? ''}
      </div>
    </article>
  )
}
