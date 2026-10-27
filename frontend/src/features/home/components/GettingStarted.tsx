import { ButtonLink } from '@/shared/ui/ButtonLink'

const steps = [
  'Tải lên file PDF đề Reading và chọn trang đề, trang đáp án.',
  'Review bản nháp AI dựng ra, sửa chỗ chưa đúng rồi publish.',
  'Luyện từng passage hoặc thi thử 60 phút; app theo dõi dạng câu bạn còn yếu.',
] as const

/** SPEC US-60 AC2: a new learner starts by importing a PDF. */
export function GettingStarted() {
  return (
    <section
      aria-labelledby="start-heading"
      className="flex flex-col gap-4 rounded-2xl border border-brand-200 bg-brand-50 p-6"
    >
      <h2 id="start-heading" className="text-lg font-semibold text-slate-900">
        Bắt đầu trong 3 bước
      </h2>
      <ol className="flex list-decimal flex-col gap-1 pl-5 text-sm text-slate-700">
        {steps.map((step) => (
          <li key={step}>{step}</li>
        ))}
      </ol>
      <div className="flex flex-wrap gap-3">
        <ButtonLink to="/imports/new">Tải đề Reading lên</ButtonLink>
        <ButtonLink variant="secondary" to="/writing/new">
          Hoặc viết một bài Writing
        </ButtonLink>
      </div>
    </section>
  )
}
