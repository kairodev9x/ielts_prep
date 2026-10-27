const dateTimeFormat = new Intl.DateTimeFormat('vi-VN', {
	day: '2-digit',
	month: '2-digit',
	year: 'numeric',
	hour: '2-digit',
	minute: '2-digit',
})

/** "09:30 22/10/2026" in the learner's time zone, from an ISO 8601 string. */
export function formatDateTime(iso: string): string {
	return dateTimeFormat.format(new Date(iso))
}

const dateFormat = new Intl.DateTimeFormat('vi-VN', {
	day: '2-digit',
	month: '2-digit',
	year: 'numeric',
})

/** "22/10/2026" in the learner's time zone, from an ISO 8601 string. */
export function formatDate(iso: string): string {
	return dateFormat.format(new Date(iso))
}
