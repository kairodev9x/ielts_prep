import { Outlet } from 'react-router'
import { Brand } from '@/app/layouts/Brand'

/** Centered layout for login and register. */
export function AuthLayout() {
  return (
    <div className="flex min-h-dvh flex-col items-center justify-center gap-8 bg-gradient-to-b from-brand-50 to-slate-50 px-4 py-12">
      <Brand size="lg" />
      <main className="flex w-full justify-center">
        <Outlet />
      </main>
    </div>
  )
}
