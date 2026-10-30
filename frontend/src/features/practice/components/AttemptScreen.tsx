import { useCallback, useState } from 'react'
import { useNavigate } from 'react-router'
import { useSubmitAttempt } from '@/features/practice/api/queries'
import { CountdownClock } from '@/shared/ui/CountdownClock'
import { PassagePane } from '@/features/practice/components/PassagePane'
import { QuestionGroupBlock } from '@/features/practice/components/QuestionGroupBlock'
import { QuestionNavigator } from '@/features/practice/components/QuestionNavigator'
import { SaveIndicator } from '@/features/practice/components/SaveIndicator'
import { useAnswerAutosave } from '@/features/practice/hooks/useAnswerAutosave'
import { PAUSED_ATTEMPT_STATE } from '@/features/practice/pausedAttempt'
import { useCountdown } from '@/shared/hooks/useCountdown'
import { describeError } from '@/shared/api/errors'
import { useBeforeUnload } from '@/shared/hooks/useBeforeUnload'
import { Alert } from '@/shared/ui/Alert'
import { Badge } from '@/shared/ui/Badge'
import { Button } from '@/shared/ui/Button'
import { ConfirmDialog } from '@/shared/ui/ConfirmDialog'
import { Tabs } from '@/shared/ui/Tabs'
import { type Attempt, type AttemptSection } from '@/types/api/practice'

const reminderText: Record<number, string> = {
	600: 'Còn 10 phút.',
	60: 'Còn 1 phút. Bài sẽ tự nộp khi hết giờ.',
}

function passageLabel(section: AttemptSection): string {
	return `Passage ${String(section.position)}`
}

/** S-30: answering an attempt, saved as the learner goes; a Practice one can be paused (SPEC US-33). */
export function AttemptScreen({ attempt }: { attempt: Attempt }) {
	const navigate = useNavigate()
	const submit = useSubmitAttempt(attempt.id)
	const [selected, setSelected] = useState(String(attempt.sections[0]?.id ?? ''))
	const [confirming, setConfirming] = useState(false)
	const [reminder, setReminder] = useState<string | null>(null)
	const [pausing, setPausing] = useState(false)
	const [pauseError, setPauseError] = useState<string | null>(null)

	const goToResult = useCallback(() => {
		void navigate(`/attempts/${String(attempt.id)}/result`, { replace: true })
	}, [navigate, attempt.id])

	const { answers, setAnswer, status, flush } = useAnswerAutosave(
		attempt.id,
		attempt.answers,
		goToResult,
	)

	const finish = useCallback(() => {
		void flush().then(() => {
			submit.mutate(undefined, { onSuccess: goToResult })
		})
	}, [flush, submit, goToResult])

	// SPEC US-33: leave only once every answer is stored; the attempt stays in progress.
	const pause = useCallback(() => {
		setPausing(true)
		setPauseError(null)
		void flush().then((saved) => {
			if (saved) {
				void navigate('/', { state: PAUSED_ATTEMPT_STATE })
				return
			}
			setPausing(false)
			setPauseError(
				'Chưa lưu được hết câu trả lời nên chưa thể tạm dừng. Kiểm tra kết nối rồi thử lại.',
			)
		})
	}, [flush, navigate])

	const secondsLeft = useCountdown(attempt.deadline, {
		onReminder: (seconds) => {
			setReminder(reminderText[seconds] ?? null)
		},
		// SPEC US-31 AC3: the server also submits it; this takes the learner to the result.
		onExpire: finish,
	})

	// SPEC US-31 AC4.
	useBeforeUnload(attempt.mode === 'test' && !submit.isSuccess)

	const questions = attempt.sections.flatMap((section) =>
		section.groups.flatMap((group) => group.questions),
	)
	const unanswered = questions.filter((question) => (answers.get(question.id) ?? '') === '').length

	function goTo(sectionId: number, questionId: number) {
		setSelected(String(sectionId))
		// After the tab switch renders, bring the question into view.
		requestAnimationFrame(() => {
			const target = document.querySelector<HTMLElement>(
				`[data-questions~="${String(questionId)}"]`,
			)
			target?.scrollIntoView({ block: 'center' })
			target?.focus({ preventScroll: true })
		})
	}

	function workspace(section: AttemptSection) {
		return (
			<div className="grid gap-6 lg:h-[calc(100dvh-15rem)] lg:grid-cols-2">
				<div className="rounded-2xl border border-slate-200 bg-white p-5 lg:overflow-y-auto">
					<PassagePane section={section} label={passageLabel(section)} />
				</div>
				<div className="flex flex-col gap-8 rounded-2xl border border-slate-200 bg-white p-5 lg:overflow-y-auto">
					{section.groups.map((group) => (
						<QuestionGroupBlock
							key={group.id}
							group={group}
							answers={answers}
							onChange={setAnswer}
						/>
					))}
				</div>
			</div>
		)
	}

	const onlySection = attempt.sections.length === 1 ? attempt.sections[0] : undefined

	return (
		<div className="flex flex-col gap-4">
			<header className="flex flex-wrap items-center justify-between gap-4">
				<div className="flex min-w-0 flex-col gap-1">
					<h1 className="truncate text-xl font-semibold text-slate-900">{attempt.examTitle}</h1>
					<div className="flex items-center gap-3">
						<Badge tone={attempt.mode === 'test' ? 'info' : 'neutral'}>
							{attempt.mode === 'test' ? 'Thi thử' : 'Luyện tập'}
						</Badge>
						<SaveIndicator status={status} />
					</div>
				</div>
				<div className="flex items-center gap-3">
					{secondsLeft !== null && <CountdownClock seconds={secondsLeft} />}
					{attempt.mode === 'practice' && (
						<Button variant="secondary" isLoading={pausing} onClick={pause}>
							Tạm dừng
						</Button>
					)}
					<Button
						onClick={() => {
							setConfirming(true)
						}}
					>
						Nộp bài
					</Button>
				</div>
			</header>

			{reminder !== null && <Alert variant="warning">{reminder}</Alert>}
			{pauseError !== null && <Alert variant="error">{pauseError}</Alert>}

			<QuestionNavigator sections={attempt.sections} answers={answers} onGoTo={goTo} />

			{onlySection !== undefined ? (
				workspace(onlySection)
			) : (
				<Tabs
					label="Các passage"
					selected={selected}
					onSelect={setSelected}
					items={attempt.sections.map((section) => ({
						key: String(section.id),
						label: passageLabel(section),
						panel: workspace(section),
					}))}
				/>
			)}

			<ConfirmDialog
				open={confirming}
				title="Nộp bài?"
				confirmLabel="Nộp bài"
				isConfirming={submit.isPending}
				onConfirm={finish}
				onCancel={() => {
					setConfirming(false)
				}}
			>
				{unanswered === 0
					? 'Bạn đã trả lời tất cả các câu. Nộp xong sẽ không sửa được nữa.'
					: `Còn ${String(unanswered)} câu chưa trả lời. Nộp xong sẽ không sửa được nữa.`}
				{submit.isError && (
					<Alert variant="error" className="mt-3">
						{describeError(submit.error)}
					</Alert>
				)}
			</ConfirmDialog>
		</div>
	)
}
