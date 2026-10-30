import { type RouteObject } from 'react-router'
import { AppLayout } from '@/app/layouts/AppLayout'
import { AuthLayout } from '@/app/layouts/AuthLayout'
import { NotFoundPage } from '@/app/pages/NotFoundPage'
import { RouteErrorPage } from '@/app/pages/RouteErrorPage'
import { AccountPage } from '@/features/account/pages/AccountPage'
import { RequireAuth } from '@/features/auth/components/RequireAuth'
import { RequireGuest } from '@/features/auth/components/RequireGuest'
import { ForgotPasswordPage } from '@/features/auth/pages/ForgotPasswordPage'
import { LoginPage } from '@/features/auth/pages/LoginPage'
import { RegisterPage } from '@/features/auth/pages/RegisterPage'
import { ResetPasswordPage } from '@/features/auth/pages/ResetPasswordPage'
import { ExamReviewPage } from '@/features/exams/pages/ExamReviewPage'
import { LibraryPage } from '@/features/exams/pages/LibraryPage'
import { NewExamPage } from '@/features/exams/pages/NewExamPage'
import { HomePage } from '@/features/home/pages/HomePage'
import { ImportsPage } from '@/features/imports/pages/ImportsPage'
import { ImportUploadPage } from '@/features/imports/pages/ImportUploadPage'
import { AttemptHistoryPage } from '@/features/practice/pages/AttemptHistoryPage'
import { AttemptPage } from '@/features/practice/pages/AttemptPage'
import { StatsPage } from '@/features/profile/pages/StatsPage'
import { WritingHistoryPage } from '@/features/writing/pages/WritingHistoryPage'
import { WritingNewPage } from '@/features/writing/pages/WritingNewPage'
import { WritingResultPage } from '@/features/writing/pages/WritingResultPage'
import { AttemptResultPage } from '@/features/practice/pages/AttemptResultPage'

export const routes: RouteObject[] = [
	{
		errorElement: <RouteErrorPage />,
		children: [
			{
				element: <RequireGuest />,
				children: [
					{
						element: <AuthLayout />,
						children: [
							{ path: 'login', element: <LoginPage /> },
							{ path: 'register', element: <RegisterPage /> },
							{ path: 'forgot-password', element: <ForgotPasswordPage /> },
							{ path: 'reset-password', element: <ResetPasswordPage /> },
						],
					},
				],
			},
			{
				element: <RequireAuth />,
				children: [
					{
						element: <AppLayout />,
						children: [
							{ index: true, element: <HomePage /> },
							{ path: 'exams', element: <LibraryPage /> },
							{ path: 'exams/new', element: <NewExamPage /> },
							{ path: 'imports', element: <ImportsPage /> },
							{ path: 'imports/new', element: <ImportUploadPage /> },
							{ path: 'exam-versions/:examVersionId/review', element: <ExamReviewPage /> },
							{ path: 'attempts', element: <AttemptHistoryPage /> },
							{ path: 'attempts/:attemptId', element: <AttemptPage /> },
							{ path: 'attempts/:attemptId/result', element: <AttemptResultPage /> },
							{ path: 'writing', element: <WritingHistoryPage /> },
							{ path: 'writing/new', element: <WritingNewPage /> },
							{ path: 'writing/:submissionId', element: <WritingResultPage /> },
							{ path: 'stats', element: <StatsPage /> },
							{ path: 'account', element: <AccountPage /> },
						],
					},
				],
			},
			{ path: '*', element: <NotFoundPage /> },
		],
	},
]
