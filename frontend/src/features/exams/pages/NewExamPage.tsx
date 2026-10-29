import { BlankExamForm } from '@/features/exams/components/BlankExamForm'
import { Card } from '@/shared/ui/Card'

/** S-13 Soạn đề mới (SPEC US-13). */
export function NewExamPage() {
	return (
		<div className="flex max-w-2xl flex-col gap-6">
			<title>Soạn đề mới · IELTS Prep</title>
			<header className="space-y-1">
				<h1 className="text-2xl font-semibold tracking-tight text-slate-900">Soạn đề mới</h1>
				<p className="text-sm text-slate-600">
					Bản nháp có sẵn 3 passage trống như đề thật. Bạn dán bài đọc, thêm nhóm câu và đáp án trên
					màn review, rồi publish khi đủ 40 câu.
				</p>
			</header>
			<Card>
				<BlankExamForm />
			</Card>
		</div>
	)
}
