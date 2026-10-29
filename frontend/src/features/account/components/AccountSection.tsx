import { type ReactNode, useId } from 'react'
import { Card } from '@/shared/ui/Card'

interface AccountSectionProps {
	title: string
	description: string
	children: ReactNode
}

/** One titled block of S-03; the card is labelled by its heading. */
export function AccountSection({ title, description, children }: AccountSectionProps) {
	const headingId = useId()

	return (
		<Card aria-labelledby={headingId} className="flex flex-col gap-5">
			<header className="space-y-1">
				<h2 id={headingId} className="text-lg font-semibold text-slate-900">
					{title}
				</h2>
				<p className="text-sm text-slate-600">{description}</p>
			</header>
			{children}
		</Card>
	)
}
