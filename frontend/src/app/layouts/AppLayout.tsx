import { Outlet } from 'react-router'
import { AppHeader } from '@/app/layouts/AppHeader'

const MAIN_ID = 'main-content'

/** Layout of every page behind login. */
export function AppLayout() {
  return (
    <div className="flex min-h-dvh flex-col">
      <a
        href={`#${MAIN_ID}`}
        className="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow"
      >
        Bỏ qua đến nội dung chính
      </a>
      <AppHeader />
      <main
        id={MAIN_ID}
        tabIndex={-1}
        className="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6"
      >
        <Outlet />
      </main>
    </div>
  )
}
