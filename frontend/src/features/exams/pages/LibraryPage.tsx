import { ArchivedExams } from '@/features/exams/components/ArchivedExams'
import { ExamLibrary } from '@/features/exams/components/ExamLibrary'
import { ButtonLink } from '@/shared/ui/ButtonLink'

/**
 * S-20 Thư viện đề, with the two ways to add an exam: a PDF or by hand (SPEC US-13), and
 * the archived exams below (SPEC US-22).
 */
export function LibraryPage() {
	return (
		<div className="flex flex-col gap-6">
			<title>Đề của tôi · IELTS Prep</title>
			<header className="flex flex-wrap items-end justify-between gap-4">
				<div className="space-y-1">
					<h1 className="text-2xl font-semibold tracking-tight text-slate-900">Đề của tôi</h1>
					<p className="text-sm text-slate-600">
						Luyện tập từng passage không giới hạn giờ, hoặc thi thử cả đề trong 60 phút.
					</p>
				</div>
				<div className="flex flex-wrap gap-2">
					<ButtonLink variant="secondary" to="/imports/new">
						Tải đề PDF
					</ButtonLink>
					<ButtonLink variant="secondary" to="/exams/new">
						Soạn đề mới
					</ButtonLink>
				</div>
			</header>
			<ExamLibrary />
			<ArchivedExams />
		</div>
	)
}
