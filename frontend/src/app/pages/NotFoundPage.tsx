import { TextLink } from '@/shared/ui/TextLink'

export function NotFoundPage() {
  return (
    <main className="flex min-h-dvh flex-col items-center justify-center gap-3 px-4 text-center">
      <title>Không tìm thấy trang · IELTS Prep</title>
      <p className="text-sm font-semibold text-brand-600">404</p>
      <h1 className="text-2xl font-semibold text-slate-900">Không tìm thấy trang</h1>
      <p className="text-sm text-slate-600">Đường dẫn không tồn tại hoặc đã bị thay đổi.</p>
      <TextLink to="/">Về trang chủ</TextLink>
    </main>
  )
}
