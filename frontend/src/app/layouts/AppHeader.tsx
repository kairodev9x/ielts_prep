import { NavLink } from 'react-router'
import { Brand } from '@/app/layouts/Brand'
import { useCurrentLearner } from '@/features/auth/api/queries'
import { LogoutButton } from '@/features/auth/components/LogoutButton'
import { cx } from '@/shared/lib/cx'

const navItems = [
  { to: '/', label: 'Trang chủ', end: true },
  { to: '/exams', label: 'Đề của tôi', end: false },
  { to: '/imports', label: 'Import đề', end: false },
  { to: '/writing', label: 'Writing', end: false },
  { to: '/stats', label: 'Thống kê', end: false },
] as const

export function AppHeader() {
  const { data: learner } = useCurrentLearner()

  return (
    <header className="border-b border-slate-200 bg-white">
      <div className="mx-auto flex h-16 max-w-6xl items-center justify-between gap-6 px-4 sm:px-6">
        <div className="flex items-center gap-8">
          <Brand />
          <nav aria-label="Điều hướng chính">
            <ul className="flex items-center gap-1">
              {navItems.map((item) => (
                <li key={item.to}>
                  <NavLink
                    to={item.to}
                    end={item.end}
                    className={({ isActive }) =>
                      cx(
                        'rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                        isActive
                          ? 'bg-brand-50 text-brand-700'
                          : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                      )
                    }
                  >
                    {item.label}
                  </NavLink>
                </li>
              ))}
            </ul>
          </nav>
        </div>

        <div className="flex items-center gap-3">
          {learner !== undefined && learner !== null && (
            <span className="hidden text-sm text-slate-600 sm:inline">{learner.name}</span>
          )}
          <LogoutButton />
        </div>
      </div>
    </header>
  )
}
