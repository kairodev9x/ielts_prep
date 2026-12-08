# IELTS Prep

An IELTS study app that turns the PDF tests you already own into exams you can sit on the web, then uses your answers to show what to practise next.

- **Import a Reading test from a PDF, or write one by hand.** Pick the question and answer pages on thumbnails and an AI reads them into a draft exam (passages, question groups, accepted answers); or start from three empty passages. Either way you review, add or remove groups and questions (numbering follows automatically) and publish.
- **Practise or sit a mock test.** One passage at a time with no clock, or the full 60-minute test with a server-side deadline. Answers save as you type; the attempt is scored and converted to a band.
- **Write a Task 2 essay.** An AI examiner grades the four public criteria and quotes the exact sentences to fix.
- **See your weak spots and what to practise.** Accuracy per question type over your latest answers, the passages in your own exams worth practising for each weak type, mean band per Writing criterion, and your bands over time.

It is a personal side project and a portfolio piece: the code quality matters as much as the features.

> **Status:** the MVP (Reading + Writing Task 2) is feature-complete. The two Claude adapters are covered by HTTP-faked tests and have not yet been run against the live API. Without an API key the app uses mock adapters, so everything runs locally for free.

## Screens

| Screen | What it does |
| --- | --- |
| Home | Unfinished attempts with **Continue**, recent imports, the three weaknesses most worth practising and the best passage to practise each on; a 3-step guide for a new learner. |
| Import (upload) | PDF and size checks before anything is uploaded, page thumbnails rendered with pdf.js, two-click range selection, a live 40-page limit. |
| Imports | Status polled while extraction runs, token usage, plain-language failure reasons, **Retry** and **Delete** (a failed import, with its PDF). |
| Library | Your exams with attempts and latest band; practise a passage, sit a mock test, **Continue**, open a published exam read-only, see its attempts; rename, archive and restore (archived exams keep their history). |
| New exam | Title and module; creates a draft with three empty passages to write by hand. |
| Draft review | Passage beside its question groups, tab per passage; edit types, instructions, options and accepted answers; add a group of blank questions, add or remove questions and groups (confirmed first, renumbered automatically, at most 40); publishing is blocked until all 40 questions have answers and no passage or group is empty. Published versions are read-only; editing creates a new version. |
| Taking a test | Split view with independent scrolling, an input per question type (radios, "choose two" checkboxes, dropdowns, word-limited text), question navigator, countdown to the server deadline, autosave with retry, leave-page warning; **Pause** a practice passage and continue later. |
| Result | Raw score, band (mock tests), every question with your answer next to the accepted ones, right answers per question type. |
| Attempt history | Every submitted attempt, latest first, filtered by exam and mode in the URL, 20 at a time, each opening its result. |
| Writing | Live word count, optional 40-minute timer, local draft, "Grading…" status, per-criterion band and feedback with quoted issues, history with a band trend. |
| Account | Name and email, password change, password reset by email, account deletion that erases every record and uploaded PDF. |
| Statistics | Mastery table per question type with the weakness threshold, weakness list, passages to practise per weak type (most questions of that type, not done lately) with a one-click start, Reading and Writing band charts, Writing criteria. |

<!-- Screenshots: add images under docs/screenshots/ and reference them in the table above. -->

## Architecture

A Laravel modular monolith in the "Beyond CRUD" style, with a React SPA in front.

```mermaid
flowchart LR
    SPA["React SPA<br/>(TanStack Query)"] -->|JSON / Sanctum cookie| App

    subgraph Laravel
        App["App<br/>controllers · requests · resources · policies"]
        subgraph Domains
            Import
            Exam
            Practice
            Assessment
            LearnerProfile
        end
        Support["Support<br/>Claude adapters · qpdf"]
        Shared["Shared<br/>enums · value objects · state machine"]
    end

    App --> Domains
    Import -->|CreatesExamDraft| Exam
    Practice -->|PublishedExamReader| Exam
    Practice -. AttemptScored .-> LearnerProfile
    Assessment -. EssayGraded .-> LearnerProfile
    Support -->|implements ExamExtractor / EssayGrader| Import
    Support --> Assessment
    Import & Exam & Practice & Assessment & LearnerProfile --> Shared
```

- **Five domains** (`backend/src/Domain`) own their models, actions, events and rules. A domain may use only another domain's `Contracts/` (interfaces and public DTOs) and `Events/`, plus `Shared`. No cross-domain Eloquent relationships or joins; other domains' records are referenced by id. **Deptrac enforces this in CI.**
- **Controllers are thin:** authorise via a policy on the route, validate with a form request, build a DTO, call one action, return a Data resource.
- **State machines** (import, exam version, attempt, essay) are explicit classes with allowed transitions.
- **LearnerProfile is never called directly.** It listens to `AttemptScored` and `EssayGraded` on the queue, idempotently per attempt or essay.
- **Published exam versions are immutable**, so every attempt keeps pointing at exactly what the learner saw.

### The two AI flows

```mermaid
sequenceDiagram
    participant L as Learner
    participant API
    participant Q as Queue (ai)
    participant C as Claude
    L->>API: POST /imports (PDF + page ranges)
    API->>API: qpdf counts pages, file stored privately
    API->>Q: ExtractExamJob(importJobId)
    Q->>C: selected pages as a PDF document, JSON schema output
    C-->>Q: exam JSON
    Q->>Q: validate into ExtractedExam → Exam draft
    L->>API: review, edit, publish
    L->>API: POST /writing-submissions
    API->>Q: GradeEssayJob(submissionId)
    Q->>C: question + essay, JSON schema output
    C-->>Q: four criterion scores
    Q->>Q: validate (quotes must appear in the essay) → bands
```

- **Behind interfaces.** AI is only reached through `ExamExtractor` and `EssayGrader`. Adapters live in `Support/Ai` and call the Messages API over Laravel's HTTP client.
- **Prompts are versioned files** in `backend/resources/prompts`, not strings in PHP.
- **Output is checked twice.** Structured output constrains the JSON, then the domain validates it again before anything is stored. For grading, any quoted "issue" that is not actually in the essay is dropped.
- **Failures:**
  - Temporary failures (rate limit, overload, network) are retried by the queue with backoff.
  - Bad output or a rejected request fails the job with a code the UI explains, and the learner can retry.
- **Logging and tests:**
  - Logs record the model, tokens and duration, never the PDF or the essay.
  - Tests never call the real API.

More detail: [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) (Vietnamese).

## Tech stack

| | |
| --- | --- |
| Backend | PHP 8.3, Laravel 13, MySQL 8, Laravel database queue, Sanctum (SPA cookie auth) + Fortify, spatie/laravel-data |
| Frontend | React 19, TypeScript (strict), Vite, Tailwind CSS v4, React Router, TanStack Query, pdf.js |
| AI | Claude Messages API (structured outputs), mock adapters for development and tests |
| Tooling | Larastan (level max), Deptrac, Pint, PHPUnit · ESLint (strict type-checked + jsx-a11y), Prettier, Vitest + Testing Library · GitHub Actions |

API response types for the SPA are **generated** from the backend's Data resources (`frontend/src/types/api/generated.ts`); CI fails if they are stale.

## Quality

- **Tests:** 760 backend tests (actions against a real MySQL database, HTTP tests per endpoint covering 401 / 404 for other learners' records / 409 / 422, value objects, scoring and band tables) and 291 frontend tests (pure logic, shared components, user flows through the real route tree, written against the acceptance criteria in [`SPEC.md`](SPEC.md)).
- **Mutation checks:** new tests are checked by deliberately breaking the code they cover and confirming they fail.
- **Gates:** `scripts/check.sh` and CI run every gate; nothing is baselined or suppressed:
  - Backend: Pint, Deptrac, Larastan, PHPUnit, generated-types freshness.
  - Frontend: Prettier, ESLint, `tsc`, Vitest, production build.
- **Frontend conventions:**
  - Components are small and single-purpose.
  - API payloads are checked at runtime before use.
  - Every screen has loading, empty and error states.
  - Forms are accessible (labels, `aria-invalid` and `aria-describedby`, focus on the first error).
  - Charts have table views and keyboard-reachable points.

## Getting started

Requirements: PHP 8.3+ with the usual Laravel extensions, Composer 2, Node 24 (see `frontend/.nvmrc`), Docker, and [`qpdf`](https://qpdf.readthedocs.io/) (`sudo apt install qpdf`).

```bash
# Database (MySQL 8 on 127.0.0.1:3307)
docker compose up -d

# Backend
cd backend
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate
PHP_INI_SCAN_DIR=":$(pwd)/php" php artisan serve  # http://localhost:8000; php/uploads.ini allows 50 MB PDFs
php artisan queue:work --queue=ai,default           # PDF extraction, essay grading, statistics
php artisan schedule:work                           # submits mock tests whose time is up

# Frontend
cd frontend
nvm use && npm install
npm run dev                                          # http://localhost:5173
```

PHP's default upload limit is 2 MB; `backend/php/uploads.ini` raises it for the 50 MB import limit. In production, set `upload_max_filesize` and `post_max_size` the same way in the PHP-FPM configuration.

Password reset emails are written to the log in development (`MAIL_MAILER=log`); their link points at `FRONTEND_URL`.

Set `ANTHROPIC_API_KEY` in `backend/.env` to use Claude. Without it the app uses mock adapters: imports always produce the same 40-question sample test, and essays get a fixed sample grading. Other settings (models, effort, daily AI limits per learner) are in `.env.example`, `config/ai.php` and `config/import.php`.

Run every check:

```bash
scripts/check.sh
```

## Key decisions

All decisions are recorded as ADRs in [`docs/adr`](docs/adr) (Vietnamese). The ones that shape the code most:

| ADR | Decision |
| --- | --- |
| [0001](docs/adr/0001-modular-monolith.md) | Modular monolith by domain, "Laravel Beyond CRUD" style |
| [0003](docs/adr/0003-immutable-published-versions.md) | Published exam versions are immutable; editing creates a new version |
| [0005](docs/adr/0005-answer-key-and-scoring-policy.md) | `AnswerKey` value object, scoring policies chosen per question type |
| [0007](docs/adr/0007-practice-and-test-modes.md) | Practice and Test modes; the server owns the deadline |
| [0008](docs/adr/0008-ai-behind-interfaces.md) | AI behind interfaces, output validated into DTOs, prompts as files |
| [0011](docs/adr/0011-mastery-calculation.md) | Mastery = accuracy over the latest 20 answers per question type |
| [0012](docs/adr/0012-import-limits.md) | Import limits and page-range selection |
| [0014](docs/adr/0014-cross-domain-references.md) | Cross-domain references by id only; public surface = Contracts + Events |
| [0015](docs/adr/0015-hand-written-state-machine.md) | Hand-written state machine |
| [0016](docs/adr/0016-api-responses-as-data-with-generated-types.md) | API responses as Data objects with generated TypeScript types |
| [0018](docs/adr/0018-practice-recommendations-in-learner-profile.md) | Practice recommendations live in LearnerProfile, reading passages through an Exam contract |
| [0019](docs/adr/0019-question-numbers-follow-position.md) | In a draft, question numbers follow position and are renumbered on every structure change |
| [0020](docs/adr/0020-account-deletion.md) | Deleting an account: the App runs each domain's own erase action in one transaction; files go after commit |
| [0021](docs/adr/0021-archive-exams-instead-of-deleting.md) | Exams are archived, never deleted one by one, so attempts and statistics keep pointing at them |

## How this was built

I build this project with Claude Code as a pair programmer, and the commit trailers say so. My part is the product and the engineering judgement: the spec and acceptance criteria, the architecture and every ADR, the conventions the code must follow, the quality gates (Deptrac, Larastan at max level, strict ESLint, CI), and reviewing each change before it lands. `CLAUDE.md` files and `.claude/hooks` are the guardrails that keep the AI inside those rules.

## Repository map

```
backend/    Laravel 13: src/Domain (business), src/App (HTTP), src/Support (adapters)
frontend/   React SPA: src/features/<feature>, src/shared, src/app
docs/       ARCHITECTURE, CONVENTIONS, GLOSSARY, adr/
SPEC.md     user stories and acceptance criteria
PLAN.md     milestones and tasks
scripts/    check.sh
```

Project documents other than this README are written in Vietnamese, the author's working language; code, names and commits are in English.
