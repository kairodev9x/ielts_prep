import { type ReactNode } from 'react'
import { Card } from '@/shared/ui/Card'

interface AuthCardProps {
  title: string
  description: string
  children: ReactNode
  footer: ReactNode
}

export function AuthCard({ title, description, children, footer }: AuthCardProps) {
  return (
    <Card className="w-full max-w-md" aria-labelledby="auth-card-title">
      <header className="mb-6 space-y-1.5">
        <h1 id="auth-card-title" className="text-2xl font-semibold tracking-tight text-slate-900">
          {title}
        </h1>
        <p className="text-sm text-slate-600">{description}</p>
      </header>
      {children}
      <footer className="mt-6 text-center text-sm text-slate-600">{footer}</footer>
    </Card>
  )
}
